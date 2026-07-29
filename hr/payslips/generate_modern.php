<?php
require '../../config.php';
require '../../functions.php';
requireLogin();

$role = getUserRole();
if ($role !== 'admin' && $role !== 'hr') {
    die("Unauthorized access.");
}

// Get data (Either from POST or from Database if psid is provided)
$psid = (int) ($_GET['psid'] ?? 0);
$is_preview = isset($_REQUEST['preview']) && $_REQUEST['preview'] == '1';

if ($psid > 0) {
    // Load from DB
    $stmt = $pdo->prepare("SELECT * FROM payslips WHERE id = ?");
    $stmt->execute([$psid]);
    $ps_data = $stmt->fetch();
    if (!$ps_data)
        die("Payslip not found.");

    $user_id = $ps_data['user_id'];
    $pay_period = $ps_data['pay_period'];
    $pay_date = $ps_data['pay_date'];
    $paid_days = $ps_data['paid_days'];
    $lop_days = $ps_data['lop_days'];
    $earnings = json_decode($ps_data['earnings_json'], true);
    $deductions_list = json_decode($ps_data['deductions_json'], true);
    $gross = $ps_data['gross_amount'];
    $total_deductions = $ps_data['deductions_total'];
    $net = $ps_data['net_amount'];
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle POST data (for instant generation)
    $user_id = (int) ($_POST['user_id'] ?? 0);
    $pay_period = $_POST['pay_period'] ?? date('Y-m');
    $pay_date = $_POST['pay_date'] ?? date('Y-m-d');
    $paid_days = (int) ($_POST['paid_days'] ?? 30);
    $manual_lop = (float) ($_POST['lop_days'] ?? 0);
    $half_day_val = isset($_POST['lop_half_day']) ? 0.5 : 0;
    $lop_days = $manual_lop + $half_day_val;

    $earning_labels = $_POST['earning_labels'] ?? [];
    $earning_amounts = $_POST['earning_amounts'] ?? [];
    $deduction_labels = $_POST['deduction_labels'] ?? [];
    $deduction_amounts = $_POST['deduction_amounts'] ?? [];

    $earnings = [];
    $gross = 0;
    foreach ($earning_labels as $i => $label) {
        if (!empty(trim($label))) {
            $amt = (float) ($earning_amounts[$i] ?? 0);
            $earnings[] = ['label' => $label, 'amount' => $amt];
            $gross += $amt;
        }
    }

    $deductions_list = [];
    $total_deductions = 0;
    foreach ($deduction_labels as $i => $label) {
        if (!empty(trim($label))) {
            $amt = (float) ($deduction_amounts[$i] ?? 0);
            $deductions_list[] = ['label' => $label, 'amount' => $amt];
            $total_deductions += $amt;
        }
    }

    // New: Calculate LOP Deduction if present
    $lop_deduction = 0;
    if ($lop_days > 0) {
        $base_salary_val = 0;
        foreach($earnings as $e) {
            if (stripos($e['label'], 'Basic') !== false) {
                $base_salary_val = $e['amount'];
                break;
            }
        }
        if ($base_salary_val > 0) {
            $lop_deduction = round(($base_salary_val / 30) * $lop_days, 2);
            $total_deductions += $lop_deduction;
            // Add as a row to the table list
            $deductions_list[] = [
                'label' => 'LOP (' . $lop_days . ' Days)',
                'amount' => $lop_deduction
            ];
        }
    }

    $net = round($gross - $total_deductions, 2);

    // Save to Database if NOT a preview
    if (!$is_preview) {
        $insertStmt = $pdo->prepare("INSERT INTO payslips (user_id, pay_period, pay_date, paid_days, lop_days, earnings_json, deductions_json, gross_amount, deductions_total, net_amount) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $insertStmt->execute([
            $user_id,
            $pay_period,
            $pay_date,
            $paid_days,
            $lop_days,
            json_encode($earnings),
            json_encode($deductions_list),
            $gross,
            $total_deductions,
            $net
        ]);
    }
} else {
    die("Invalid request.");
}

// Fetch user info
$stmt = $pdo->prepare("SELECT u.*, up.email FROM users u LEFT JOIN user_profiles up ON u.id = up.user_id WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user)
    die("User not found.");

$emp_name = $_POST['employee_name'] ?? ($ps_data['username'] ?? $user['username']);
$emp_id = $_POST['display_emp_id'] ?? ($ps_data['user_id'] ?? $user['id']);

// Format dates
$dateObj = DateTime::createFromFormat('!Y-m', $pay_period);
$pay_period_str = $dateObj ? $dateObj->format('F Y') : date('F Y');
$pay_date_formatted = date('d/m/Y', strtotime($pay_date));

// New: Extract specific values for the breakdown box
$base_salary_val = 0;
$petrol_val = 0;
foreach ($earnings as $e) {
    if (stripos($e['label'], 'Basic') !== false) {
        $base_salary_val = $e['amount'];
    }
    if (stripos($e['label'], 'Petrol') !== false) {
        $petrol_val = $e['amount'];
    }
}

$tax_val = 0;
$pf_val = 0;
foreach ($deductions_list as $d) {
    if (stripos($d['label'], 'Tax') !== false) {
        $tax_val += $d['amount'];
    }
    if (stripos($d['label'], 'PF') !== false || stripos($d['label'], 'Provident') !== false) {
        $pf_val += $d['amount'];
    }
}
// LOP deduction is already in $lop_deduction variable if it exists
$current_lop_ded = $lop_deduction ?? 0;

function numberToWords($number)
{
    $hyphen = '-';
    $conjunction = ' and ';
    $separator = ', ';
    $negative = 'negative ';
    $decimal = ' point ';
    $dictionary = array(
        0 => 'zero',
        1 => 'one',
        2 => 'two',
        3 => 'three',
        4 => 'four',
        5 => 'five',
        6 => 'six',
        7 => 'seven',
        8 => 'eight',
        9 => 'nine',
        10 => 'ten',
        11 => 'eleven',
        12 => 'twelve',
        13 => 'thirteen',
        14 => 'fourteen',
        15 => 'fifteen',
        16 => 'sixteen',
        17 => 'seventeen',
        18 => 'eighteen',
        19 => 'nineteen',
        20 => 'twenty',
        30 => 'thirty',
        40 => 'forty',
        50 => 'fifty',
        60 => 'sixty',
        70 => 'seventy',
        80 => 'eighty',
        90 => 'ninety',
        100 => 'hundred',
        1000 => 'thousand',
        100000 => 'lakh',
        10000000 => 'crore'
    );
    if (!is_numeric($number))
        return false;
    if ($number < 0)
        return $negative . numberToWords(abs($number));
    $string = $fraction = null;
    if (strpos($number, '.') !== false)
        list($number, $fraction) = explode('.', $number);
    switch (true) {
        case $number < 21:
            $string = $dictionary[$number];
            break;
        case $number < 100:
            $tens = ((int) ($number / 10)) * 10;
            $units = $number % 10;
            $string = $dictionary[$tens];
            if ($units)
                $string .= $hyphen . $dictionary[$units];
            break;
        case $number < 1000:
            $hundreds = (int) ($number / 100);
            $remainder = $number % 100;
            $string = $dictionary[$hundreds] . ' ' . $dictionary[100];
            if ($remainder)
                $string .= $conjunction . numberToWords($remainder);
            break;
        default:
            $baseUnit = pow(10, 7);
            if ($number >= $baseUnit) {
                $numBaseUnits = (int) ($number / $baseUnit);
                $remainder = $number % $baseUnit;
                $string = numberToWords($numBaseUnits) . ' ' . $dictionary[$baseUnit];
                if ($remainder) {
                    $string .= $remainder < 100 ? $conjunction : $separator;
                    $string .= numberToWords($remainder);
                }
            } else {
                $baseUnit = 100000;
                if ($number >= $baseUnit) {
                    $numBaseUnits = (int) ($number / $baseUnit);
                    $remainder = $number % $baseUnit;
                    $string = numberToWords($numBaseUnits) . ' ' . $dictionary[$baseUnit];
                    if ($remainder) {
                        $string .= $remainder < 100 ? $conjunction : $separator;
                        $string .= numberToWords($remainder);
                    }
                } else {
                    $baseUnit = 1000;
                    $numBaseUnits = (int) ($number / $baseUnit);
                    $remainder = $number % $baseUnit;
                    $string = numberToWords($numBaseUnits) . ' ' . $dictionary[$baseUnit];
                    if ($remainder) {
                        $string .= $remainder < 100 ? $conjunction : $separator;
                        $string .= numberToWords($remainder);
                    }
                }
            }
            break;
    }
    if (null !== $fraction && is_numeric($fraction)) {
        $string .= $decimal;
        $words = array();
        foreach (str_split((string) $fraction) as $number) {
            $words[] = $dictionary[$number];
        }
        $string .= implode(' ', $words);
    }
    return ucwords($string);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - <?= htmlspecialchars($emp_name) ?> - <?= $pay_period_str ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        @media print {
            @page {
                margin: 0;
                size: A4;
            }

            body {
                margin: 0;
                padding: 0;
                background-color: white !important;
            }

            .no-print {
                display: none !important;
            }

            .payslip-container {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 40px !important;
                width: 100% !important;
                max-width: none !important;
                border-radius: 0 !important;
            }
        }

        .dotted-border {
            border-bottom: 1px dotted #e2e8f0;
        }

        .dashed-border {
            border-top: 1px dashed #cbd5e1;
        }
    </style>
</head>

<body class="bg-slate-50 min-h-screen py-12 px-4">

    <div class="payslip-container max-w-[800px] mx-auto bg-white p-10 font-sans text-slate-800 relative">
        <!-- Header -->
        <div class="flex justify-between items-center pb-4 border-b border-slate-300 mb-6">
            <div>
                <?php if (file_exists("../../img/logo.png")): ?>
                    <img src="../../img/logo.png" class="h-16" alt="Logo">
                <?php else: ?>
                    <h1 class="text-3xl font-bold text-slate-800">Vibe Tech Labs</h1>
                    <p class="text-xs text-slate-600">"A Digital Idea To Grow You Up!"</p>
                <?php endif; ?>
            </div>
            <div class="text-right">
                <div class="text-sm text-slate-500">Payslip For the Month</div>
                <div class="text-xl font-bold text-slate-900"><?= $pay_period_str ?></div>
            </div>
        </div>

        <!-- Top Section (Employee & Net Pay Box) -->
        <div class="flex justify-between gap-8 mb-8">
            <!-- Employee Summary -->
            <div class="flex-1">
                <h3 class="font-bold text-sm text-slate-600 mb-4 uppercase tracking-wide">EMPLOYEE SUMMARY</h3>
                <table class="w-full text-sm">
                    <tr><td class="py-1 text-slate-500 w-32">Employee Name</td><td class="py-1 font-medium"><span class="mr-2">:</span><?= htmlspecialchars($emp_name) ?></td></tr>
                    <tr><td class="py-1 text-slate-500 w-32">Employee ID</td><td class="py-1 font-medium"><span class="mr-2">:</span><?= htmlspecialchars($emp_id) ?></td></tr>
                    <tr><td class="py-1 text-slate-500 w-32">Pay Period</td><td class="py-1 font-medium"><span class="mr-2">:</span><?= $pay_period_str ?></td></tr>
                    <tr><td class="py-1 text-slate-500 w-32">Pay Date</td><td class="py-1 font-medium"><span class="mr-2">:</span><?= $pay_date_formatted ?></td></tr>
                </table>
            </div>

            <!-- Net Pay Box -->
            <div class="w-72 bg-[#f0fdf4] border border-[#dcfce3] rounded-xl p-5">
                <div class="flex gap-3 mb-4 items-start">
                    <div class="w-1.5 h-10 bg-[#22c55e] rounded-full mt-1"></div>
                    <div>
                        <div class="text-3xl font-normal text-slate-800 tracking-tight">₹<?= number_format($net, 2) ?></div>
                        <div class="text-sm text-[#16a34a] mt-1">Total Net Pay</div>
                    </div>
                </div>
                <div class="border-t border-dashed border-[#bbf7d0] pt-4 mt-2">
                    <table class="w-full text-sm text-slate-600">
                        <tr><td class="py-1">Paid Days</td><td class="py-1 text-right font-medium"><span class="mr-2">:</span><?= $paid_days ?></td></tr>
                        <tr><td class="py-1">LOP Days</td><td class="py-1 text-right font-medium"><span class="mr-2">:</span><?= $lop_days ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Earnings & Deductions Table -->
        <div class="border border-slate-300 rounded-xl overflow-hidden mb-6">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="font-bold text-slate-800 border-b border-slate-300">
                        <th class="py-3 px-4 w-1/4">EARNINGS</th>
                        <th class="py-3 px-4 text-right w-1/4">AMOUNT</th>
                        <th class="py-3 px-4 w-1/4">DEDUCTIONS</th>
                        <th class="py-3 px-4 text-right w-1/4">AMOUNT</th>
                    </tr>
                </thead>
                <tbody class="text-slate-700">
                    <?php
                    // Use deductions list directly (LOP already included during generation)
                    $display_deductions = $deductions_list;
                    $max = max(count($earnings), count($display_deductions));
                    for ($i = 0; $i < $max; $i++):
                        $e = $earnings[$i] ?? null;
                        $d = $display_deductions[$i] ?? null;
                    ?>
                    <tr>
                        <td class="py-2 px-4 border-b border-slate-200"><?= $e ? htmlspecialchars($e['label']) : '' ?></td>
                        <td class="py-2 px-4 border-b border-slate-200 text-right font-bold"><?= $e ? '₹' . number_format($e['amount'], 2) : '' ?></td>
                        <td class="py-2 px-4 border-b border-slate-200"><?= $d ? htmlspecialchars($d['label']) : '' ?></td>
                        <td class="py-2 px-4 border-b border-slate-200 text-right font-bold"><?= $d ? '₹' . number_format($d['amount'], 2) : '' ?></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
                <tfoot>
                    <tr class="bg-slate-50 font-bold text-slate-800 border-t border-slate-300">
                        <td class="py-3 px-4">Gross Earnings</td>
                        <td class="py-3 px-4 text-right">₹<?= number_format($gross, 2) ?></td>
                        <td class="py-3 px-4">Total Deductions</td>
                        <td class="py-3 px-4 text-right">₹<?= number_format($total_deductions, 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Total Net Payable Bar -->
        <div class="border border-slate-300 rounded-lg flex items-stretch overflow-hidden mb-8">
            <div class="flex-grow p-4">
                <div class="font-bold text-sm text-slate-800">TOTAL NET PAYABLE</div>
                <div class="text-xs text-slate-500">Gross Earnings - Total Deductions</div>
            </div>
            <div class="bg-[#f0fdf4] w-48 flex items-center justify-end px-6 border-l border-slate-300">
                <div class="font-bold text-lg text-slate-800">₹<?= number_format($net, 2) ?></div>
            </div>
        </div>

        <!-- Amount In Words -->
        <div class="text-right mb-12 text-sm text-slate-600">
            Amount In Words : <span class="font-bold text-slate-800"><?= numberToWords($net) ?> Only</span>
        </div>
        
        <div class="border-t border-slate-300 pt-6 text-center text-xs text-slate-500">
            -- This is a system-generated document. --
        </div>
    </div>

    <button onclick="downloadPDF()"
        class="no-print fixed bottom-10 right-10 bg-slate-900 hover:bg-slate-800 text-white px-8 py-4 rounded-full font-black shadow-2xl transition-all active:scale-95 flex items-center gap-3">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
        </svg>
        Download PDF
    </button>

    <!-- Loading Overlay -->
    <div id="pdf-loading" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.75); z-index:9999; align-items:center; justify-content:center; flex-direction:column; gap:16px;">
        <div style="width:52px; height:52px; border:4px solid rgba(255,255,255,0.2); border-top-color:#fff; border-radius:50%; animation:spin 0.8s linear infinite;"></div>
        <p style="color:#fff; font-family:Inter,sans-serif; font-weight:800; font-size:13px; letter-spacing:2px; text-transform:uppercase;">Generating PDF&hellip;</p>
        <p style="color:rgba(255,255,255,0.5); font-family:Inter,sans-serif; font-size:11px;">Please wait, do not close this window</p>
    </div>
    <style>
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>

    <script>
        function downloadPDF(autoClose = false) {
            const element = document.querySelector('.payslip-container');
            const loader  = document.getElementById('pdf-loading');
            loader.style.display = 'flex';

            // A4 dimensions in mm
            const A4_W_MM = 210;
            const A4_H_MM = 297;
            const MARGIN_MM = 8; // 8mm on each side

            setTimeout(() => {
                const opt = {
                    margin:     [MARGIN_MM, MARGIN_MM, MARGIN_MM, MARGIN_MM],
                    filename:   'Payslip <?= addslashes($emp_name) ?> <?= addslashes($pay_period_str) ?>.pdf',
                    image:      { type: 'jpeg', quality: 0.99 },
                    html2canvas: {
                        scale:       2,
                        useCORS:     true,
                        scrollX:     0,
                        scrollY:     -window.scrollY,   // capture from actual top
                        logging:     false,
                        onclone: function(clonedDoc) {
                            const c = clonedDoc.querySelector('.payslip-container');
                            if (c) {
                                c.style.overflow      = 'visible';
                                c.style.borderRadius  = '0';
                                c.style.boxShadow     = 'none';
                                c.style.margin        = '0';
                            }
                            // Remove body padding so capture starts from element top
                            clonedDoc.body.style.padding    = '0';
                            clonedDoc.body.style.margin     = '0';
                            clonedDoc.body.style.background = '#fff';
                        }
                    },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                    // Let content flow to multiple pages if needed
                    pagebreak: { mode: ['css', 'legacy'], avoid: ['tr', 'td', '.no-break'] }
                };

                html2pdf()
                    .set(opt)
                    .from(element)
                    .save()
                    .then(() => {
                        loader.style.display = 'none';
                        if (autoClose) {
                            setTimeout(() => { window.close(); }, 800);
                        }
                    })
                    .catch(err => {
                        console.error('PDF Error:', err);
                        loader.style.display = 'none';
                        alert('PDF generation failed. Please try using the Print / Save as PDF option instead.');
                    });
            }, 400);
        }

        <?php if (isset($_REQUEST['download']) && $_REQUEST['download'] == '1'): ?>
        window.onload = function() {
            // Small extra delay for auto-download to let Tailwind + fonts fully render
            setTimeout(() => downloadPDF(true), 800);
        };
        <?php endif; ?>
    </script>
</body>

</html>