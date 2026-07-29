<?php
require '../../config.php';
require '../../functions.php';
requireLogin();

$role = getUserRole();
if ($role !== 'admin' && $role !== 'hr') {
    header("Location: ../../dashboard.php");
    exit;
}

$user_id = (int) ($_GET['id'] ?? 0);
if ($user_id === 0) {
    header("Location: index.php");
    exit;
}

// Fetch employee info
$stmt = $pdo->prepare("SELECT u.id, u.username, up.email FROM users u 
                       LEFT JOIN user_profiles up ON u.id = up.user_id 
                       WHERE u.id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    die("Employee not found.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Pay Slip | VTL CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="shortcut icon" type="image/x-icon" href="../../img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="../../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="../../assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.2s ease-out;
        }

        .nxl-container {
            margin-left: 260px;
            min-height: 100vh;
            padding-bottom: 50px;
            transition: 0.3s;
        }

        @media (max-width: 991px) {
            .nxl-container {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>
    <?php $path_prefix = "../../";
    include '../../sidebar.php';
    include '../../navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">

            <form action="generate_modern.php" method="POST" id="payslipForm" target="_blank">
                <!-- hidden inputs for backend -->
                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                <input type="hidden" name="download" value="1">
                <input type="hidden" name="preview" value="0">
                <input type="hidden" name="paid_days" id="hidden_paid_days" value="30">
    
    <div class="page-header d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1 text-dark">Create Payslip</h4>
            <p class="text-muted small mb-0">Design professional salary slip with custom fields</p>
        </div>
        <a href="index.php" class="btn btn-light border shadow-sm d-flex align-items-center gap-2 px-4 rounded-pill">
            <i class="bi bi-arrow-left"></i> Back to List
        </a>
    </div>

    <div class="max-w-7xl mx-auto px-6 py-8">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                        <!-- Main Form - Left Side -->
                        <div class="lg:col-span-2 space-y-6">

                            <!-- Employee Summary Card -->
                            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                                <div class="flex items-center gap-2 mb-4">
                                    <div class="w-1 h-6 bg-indigo-600 rounded-full"></div>
                                    <h2 class="text-lg font-semibold text-slate-800">Employee Summary</h2>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-2">Employee
                                            Name</label>
                                        <input type="text" name="employee_name" id="inp_employeeName"
                                            value="<?= htmlspecialchars($user['username']) ?>" readonly
                                            class="w-full px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-lg focus:outline-none cursor-not-allowed trigger-update">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-2">Employee ID</label>
                                        <input type="text" name="display_emp_id" id="inp_employeeId"
                                            value="<?= $user['id'] ?>"
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent trigger-update">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-2">Pay Period</label>
                                        <input type="month" name="pay_period" id="inp_payPeriod"
                                            value="<?= date('Y-m') ?>"
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent trigger-update">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-2">Pay Date</label>
                                        <input type="date" name="pay_date" id="inp_payDate" value="<?= date('Y-m-d') ?>"
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent trigger-update">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-slate-700 mb-2">Days in
                                            Month</label>
                                        <input type="number" id="inp_daysInMonth" value="31"
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent trigger-update">
                                    </div>
                                    <div>
                                        <div class="flex justify-between items-center mb-2">
                                            <label class="block text-sm font-medium text-slate-700">LOP Days</label>
                                            <div class="flex items-center gap-2">
                                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Half Day</span>
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="checkbox" id="lop_halfDayToggle" class="sr-only peer">
                                                    <div class="w-8 h-4 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-indigo-600"></div>
                                                </label>
                                            </div>
                                        </div>
                                        <input type="number" step="0.5" name="lop_days" id="inp_lopDays" value="0"
                                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent trigger-update">
                                    </div>
                                </div>
                            </div>

                            <!-- Earnings Card -->
                            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-1 h-6 bg-emerald-600 rounded-full"></div>
                                        <h2 class="text-lg font-semibold text-slate-800">Earnings</h2>
                                    </div>
                                    <button type="button" onclick="addEarning()"
                                        class="flex items-center gap-2 px-4 py-2 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors text-sm font-medium">
                                        <i data-lucide="plus" class="w-4 h-4"></i> Add Field
                                    </button>
                                </div>

                                <div id="earnings_container" class="space-y-3">
                                    <div class="flex gap-3 earning-row animate-fade-in">
                                        <input type="text" name="earning_labels[]" value="Basic" readonly
                                            class="flex-1 px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-lg focus:outline-none cursor-not-allowed trigger-update">
                                        <input type="number" step="any" name="earning_amounts[]" value=""
                                            placeholder="Amount"
                                            class="w-32 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 trigger-update earning-amount">
                                        <div class="w-[42px]"></div> <!-- Spacer to match trash icon width -->
                                    </div>
                                    <div class="flex gap-3 earning-row animate-fade-in">
                                        <input type="text" name="earning_labels[]" value="Petrol Allowance" readonly
                                            class="flex-1 px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-lg focus:outline-none cursor-not-allowed trigger-update">
                                        <input type="number" step="any" name="earning_amounts[]" value=""
                                            placeholder="Amount"
                                            class="w-32 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 trigger-update earning-amount">
                                        <div class="w-[42px]"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Deductions Card -->
                            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-1 h-6 bg-rose-600 rounded-full"></div>
                                        <h2 class="text-lg font-semibold text-slate-800">Deductions</h2>
                                    </div>
                                    <button type="button" onclick="addDeduction()"
                                        class="flex items-center gap-2 px-4 py-2 bg-rose-50 text-rose-700 rounded-lg hover:bg-rose-100 transition-colors text-sm font-medium">
                                        <i data-lucide="plus" class="w-4 h-4"></i> Add Field
                                    </button>
                                </div>

                                <div id="deductions_container" class="space-y-3">
                                    <div class="flex gap-3 deduction-row animate-fade-in">
                                        <input type="text" name="deduction_labels[]" value="Income Tax" readonly
                                            class="flex-1 px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-lg focus:outline-none cursor-not-allowed trigger-update">
                                        <input type="number" step="any" name="deduction_amounts[]" value=""
                                            placeholder="Amount"
                                            class="w-32 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500 trigger-update deduction-amount">
                                        <div class="w-[42px]"></div> <!-- Spacer -->
                                    </div>
                                    <div class="flex gap-3 deduction-row animate-fade-in">
                                        <input type="text" name="deduction_labels[]" value="Provident Fund" readonly
                                            class="flex-1 px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-lg focus:outline-none cursor-not-allowed trigger-update">
                                        <input type="number" step="any" name="deduction_amounts[]" value=""
                                            placeholder="Amount"
                                            class="w-32 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500 trigger-update deduction-amount">
                                        <div class="w-[42px]"></div>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Summary Sidebar - Right Side -->
                        <div class="lg:col-span-1">
                            <div class="sticky top-28 space-y-4">

                                <!-- Net Payable Card -->
                                <div
                                    class="bg-gradient-to-br from-indigo-600 to-indigo-700 rounded-xl shadow-lg p-6 text-white">
                                    <div class="flex items-center gap-2 mb-3">
                                        <i data-lucide="calculator" class="w-5 h-5 text-indigo-200"></i>
                                        <p class="text-sm font-medium text-indigo-100">Net Payable Amount</p>
                                    </div>
                                    <h2 class="text-4xl font-bold mb-6 tracking-tight text-white" id="sidebar_netPayable">₹0.00
                                    </h2>

                                    <div class="space-y-3 pt-4 border-t border-indigo-500/50">
                                        <div class="flex justify-between items-center">
                                            <span class="text-sm text-indigo-100">Gross Earnings</span>
                                            <span class="font-semibold text-white" id="sidebar_grossEarnings">₹0.00</span>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span class="text-sm text-indigo-100">LOP Deduction</span>
                                            <span class="font-semibold text-rose-200"
                                                id="sidebar_lopDeduction">-₹0.00</span>
                                        </div>
                                        <div class="flex justify-between items-center">
                                            <span class="text-sm text-indigo-100">Other Deductions</span>
                                            <span class="font-semibold text-rose-200"
                                                id="sidebar_otherDeductions">-₹0.00</span>
                                        </div>
                                    </div>

                                    <div class="mt-4 pt-4 border-t border-indigo-500/50">
                                        <div class="flex justify-between items-center">
                                            <span class="text-sm font-medium">Total Deductions</span>
                                            <span class="text-lg font-bold text-rose-100"
                                                id="sidebar_totalDeductions">₹0.00</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="space-y-3">
                                    <button type="button" onclick="openPreviewModal()"
                                        class="w-full flex items-center justify-center gap-2 px-6 py-3 bg-white border-2 border-indigo-600 text-indigo-600 rounded-lg hover:bg-indigo-50 transition-colors font-medium">
                                        <i data-lucide="eye" class="w-5 h-5"></i>
                                        Preview Payslip
                                    </button>

                                    <!-- Submit button directly generates PDF -->
                                    <button type="submit"
                                        onclick="setTimeout(()=>window.location.href='index.php', 1000);"
                                        class="w-full flex items-center justify-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors font-medium shadow-md">
                                        <i data-lucide="download" class="w-5 h-5"></i>
                                        Generate PDF
                                    </button>
                                </div>

                                <!-- Calculation Info -->
                                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                                    <p class="text-xs text-amber-800 leading-relaxed">
                                        <strong>Calculation:</strong> (₹<span id="calc_gross">0.00</span> / <span
                                            id="calc_days">30</span>) × <span id="calc_lopDays">0</span> days = ₹<span
                                            id="calc_lopDed">0.00</span> LOP deduction
                                    </p>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>

                <!-- Preview Modal -->
                <div id="previewModal"
                    class="fixed inset-0 bg-black/60 flex items-center justify-center p-4 z-50 opacity-0 pointer-events-none transition-opacity duration-200 hidden">
                    <div
                        class="bg-slate-50 rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] flex flex-col overflow-hidden relative">

                        <!-- Modal Header -->
                        <div
                            class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center z-10">
                            <h3 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                                <i data-lucide="file-text" class="w-5 h-5 text-indigo-600"></i> Payslip Preview
                            </h3>
                            <button type="button" onclick="closePreviewModal()"
                                class="text-slate-400 hover:text-slate-700 transition-colors">
                                <i data-lucide="x" class="w-6 h-6"></i>
                            </button>
                        </div>

                        <!-- Modal Body (The Exactly Matching Document Layout) -->
                        <div class="p-6 md:p-10 overflow-y-auto bg-slate-100/50 relative">
                            <div
                                class="absolute inset-0 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:16px_16px] opacity-50 z-0">
                            </div>

                            <div class="bg-white p-10 font-sans text-slate-800 relative z-10 mx-auto border border-slate-200/60 shadow-md"
                                style="max-width: 800px;">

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
                                        <div class="text-xl font-bold text-slate-900" id="preview_payPeriod">January
                                            2026</div>
                                    </div>
                                </div>

                                <!-- Top Section (Employee & Net Pay Box) -->
                                <div class="flex justify-between gap-8 mb-8">
                                    <!-- Employee Summary -->
                                    <div class="flex-1">
                                        <h3 class="font-bold text-sm text-slate-600 mb-4 uppercase tracking-wide">
                                            EMPLOYEE SUMMARY</h3>
                                        <table class="w-full text-sm">
                                            <tr>
                                                <td class="py-1 text-slate-500 w-32">Employee Name</td>
                                                <td class="py-1 font-medium"><span class="mr-2">:</span><span
                                                        id="preview_employeeName"></span></td>
                                            </tr>
                                            <tr>
                                                <td class="py-1 text-slate-500 w-32">Employee ID</td>
                                                <td class="py-1 font-medium"><span class="mr-2">:</span><span
                                                        id="preview_employeeId"></span></td>
                                            </tr>
                                            <tr>
                                                <td class="py-1 text-slate-500 w-32">Pay Period</td>
                                                <td class="py-1 font-medium"><span class="mr-2">:</span><span
                                                        id="preview_payPeriod2"></span></td>
                                            </tr>
                                            <tr>
                                                <td class="py-1 text-slate-500 w-32">Pay Date</td>
                                                <td class="py-1 font-medium"><span class="mr-2">:</span><span
                                                        id="preview_payDate"></span></td>
                                            </tr>
                                        </table>
                                    </div>

                                    <!-- Net Pay Box -->
                                    <div class="w-72 bg-[#f0fdf4] border border-[#dcfce3] rounded-xl p-5">
                                        <div class="flex gap-3 mb-4 items-start">
                                            <div class="w-1.5 h-10 bg-[#22c55e] rounded-full mt-1"></div>
                                            <div>
                                                <div class="text-3xl font-normal text-slate-800 tracking-tight"
                                                    id="preview_netPayable">₹00,000.00</div>
                                                <div class="text-sm text-[#16a34a] mt-1">Total Net Pay</div>
                                            </div>
                                        </div>
                                        <div class="border-t border-dashed border-[#bbf7d0] pt-4 mt-2">
                                            <table class="w-full text-sm text-slate-600">
                                                <tr>
                                                    <td class="py-1">Paid Days</td>
                                                    <td class="py-1 text-right font-medium"><span
                                                            class="mr-2">:</span><span id="preview_paidDays"></span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="py-1">LOP Days</td>
                                                    <td class="py-1 text-right font-medium"><span
                                                            class="mr-2">:</span><span id="preview_lopDays"></span></td>
                                                </tr>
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
                                        <tbody class="text-slate-700" id="preview_tableBody">
                                            <!-- Dynamic Rows -->
                                        </tbody>
                                        <tfoot>
                                            <tr class="bg-slate-50 font-bold text-slate-800 border-t border-slate-300">
                                                <td class="py-3 px-4">Gross Earnings</td>
                                                <td class="py-3 px-4 text-right" id="preview_grossEarnings">₹00,000.00
                                                </td>
                                                <td class="py-3 px-4">Total Deductions</td>
                                                <td class="py-3 px-4 text-right" id="preview_totalDeductions">₹0.00</td>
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
                                    <div
                                        class="bg-[#f0fdf4] w-48 flex items-center justify-end px-6 border-l border-slate-300">
                                        <div class="font-bold text-lg text-slate-800" id="preview_netPayable_bottom">
                                            ₹00,000.00</div>
                                    </div>
                                </div>

                                <!-- Amount In Words -->
                                <div class="text-right mb-12 text-sm text-slate-600">
                                    Amount In Words : <span class="font-bold text-slate-800"
                                        id="preview_amountInWords">Indian Rupee</span>
                                </div>

                                <div class="border-t border-slate-300 pt-6 text-center text-xs text-slate-500">
                                    -- This is a system-generated document. --
                                </div>
                            </div>
                        </div>

                        <!-- Modal Footer Buttons -->
                        <div class="bg-white border-t border-slate-200 px-6 py-4 flex gap-3 z-10 mt-auto">
                            <button type="button" onclick="closePreviewModal()"
                                class="flex-1 px-6 py-3 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors font-medium">
                                Close Preview
                            </button>
                            <button type="submit"
                                onclick="setTimeout(()=>{closePreviewModal(); window.location.href='index.php';}, 1000);"
                                class="flex-1 flex items-center justify-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors font-medium shadow-md">
                                <i data-lucide="download" class="w-5 h-5"></i>
                                Download PDF Now
                            </button>
                        </div>

                    </div>
                </div>
            </form>
        </div>
        <?php include '../../footer.php'; ?>
    </main>
    <script src="../../assets/vendors/js/vendors.min.js"></script>
    <script src="../../assets/js/common-init.min.js"></script>

    <script>
        // Initialize icons
        lucide.createIcons();

        function numberToWords(num) {
            if (num === 0) return "Zero";
            const a = ['', 'One ', 'Two ', 'Three ', 'Four ', 'Five ', 'Six ', 'Seven ', 'Eight ', 'Nine ', 'Ten ', 'Eleven ', 'Twelve ', 'Thirteen ', 'Fourteen ', 'Fifteen ', 'Sixteen ', 'Seventeen ', 'Eighteen ', 'Nineteen '];
            const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

            if ((num = num.toString()).length > 9) return 'overflow';
            let n = ('000000000' + num).substr(-9).match(/^(\d{2})(\d{2})(\d{2})(\d{1})(\d{2})$/);
            if (!n) return;
            let str = '';
            str += (n[1] != 0) ? (a[Number(n[1])] || b[n[1][0]] + ' ' + a[n[1][1]]) + 'Crore ' : '';
            str += (n[2] != 0) ? (a[Number(n[2])] || b[n[2][0]] + ' ' + a[n[2][1]]) + 'Lakh ' : '';
            str += (n[3] != 0) ? (a[Number(n[3])] || b[n[3][0]] + ' ' + a[n[3][1]]) + 'Thousand ' : '';
            str += (n[4] != 0) ? (a[Number(n[4])] || b[n[4][0]] + ' ' + a[n[4][1]]) + 'Hundred ' : '';
            str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[n[5][1]]) : '';
            return str.trim() + ' Rupee' + (num > 1 ? 's' : '') + ' Only';
        }

        // The core live update logic
        function updateTotalsAndPreview() {
            // 1. Gather all inputs
            const empName = document.getElementById('inp_employeeName').value;
            const empId = document.getElementById('inp_employeeId').value;
            const payPeriod = document.getElementById('inp_payPeriod').value; // YYYY-MM
            const payDate = document.getElementById('inp_payDate').value;
            const daysInMonth = parseFloat(document.getElementById('inp_daysInMonth').value) || 30;
            const lopDays = parseFloat(document.getElementById('inp_lopDays').value) || 0;

            // format payPeriod to 'January 2026'
            let displayPayPeriod = payPeriod;
            if (payPeriod) {
                const d = new Date(payPeriod + '-01');
                displayPayPeriod = d.toLocaleString('en-US', { month: 'long', year: 'numeric' });
            }

            // format payDate from YYYY-MM-DD to DD/MM/YYYY
            let displayPayDate = payDate;
            if (payDate) {
                const parts = payDate.split('-');
                if (parts.length === 3) displayPayDate = `${parts[2]}/${parts[1]}/${parts[0]}`;
            }

            // 2. Gather Earnings
            let grossEarnings = 0;
            const earningsData = [];
            document.querySelectorAll('.earning-row').forEach(row => {
                const name = row.querySelector('input[name="earning_labels[]"]').value;
                const amount = parseFloat(row.querySelector('input[name="earning_amounts[]"]').value) || 0;
                if (name.trim() !== '' || amount > 0) {
                    earningsData.push({ name: name || 'Unnamed Earning', amount });
                    grossEarnings += amount;
                }
            });

            // 3. Gather Deductions
            let otherDeductions = 0;
            const deductionsData = [];
            document.querySelectorAll('.deduction-row').forEach(row => {
                const name = row.querySelector('input[name="deduction_labels[]"]').value;
                const amount = parseFloat(row.querySelector('input[name="deduction_amounts[]"]').value) || 0;
                if (name.trim() !== '' || amount > 0) {
                    deductionsData.push({ name: name || 'Unnamed Deduction', amount });
                    otherDeductions += amount;
                }
            });

            // 4. Calculations
            const lopDeduction = daysInMonth > 0 ? Math.round((grossEarnings / daysInMonth) * lopDays * 100) / 100 : 0;
            if (lopDays > 0) {
                deductionsData.push({ name: `LOP (${lopDays} Days)`, amount: lopDeduction });
            }

            const totalDeductions = Math.round((otherDeductions + lopDeduction) * 100) / 100;
            const netPayable = Math.round((grossEarnings - totalDeductions) * 100) / 100;
            const paidDays = Math.max(0, daysInMonth - lopDays);

            // 5. Update Hidden form fields
            document.getElementById('hidden_paid_days').value = paidDays;

            // 6. Update Sidebar Totals
            document.getElementById('sidebar_netPayable').innerText = '₹' + netPayable.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('sidebar_grossEarnings').innerText = '₹' + grossEarnings.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('sidebar_lopDeduction').innerText = '-₹' + lopDeduction.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('sidebar_otherDeductions').innerText = '-₹' + otherDeductions.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('sidebar_totalDeductions').innerText = '₹' + totalDeductions.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            // Update calculation explainer
            document.getElementById('calc_gross').innerText = grossEarnings.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('calc_days').innerText = daysInMonth;
            document.getElementById('calc_lopDays').innerText = lopDays;
            document.getElementById('calc_lopDed').innerText = lopDeduction.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            // 7. Update Modal Preview Display
            document.getElementById('preview_employeeName').innerText = empName;
            document.getElementById('preview_employeeId').innerText = empId;
            document.getElementById('preview_payPeriod').innerText = displayPayPeriod;
            document.getElementById('preview_payPeriod2').innerText = displayPayPeriod;
            document.getElementById('preview_payDate').innerText = displayPayDate;
            document.getElementById('preview_paidDays').innerText = paidDays;
            document.getElementById('preview_lopDays').innerText = lopDays;

            document.getElementById('preview_netPayable').innerText = '₹' + netPayable.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('preview_netPayable_bottom').innerText = '₹' + netPayable.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            document.getElementById('preview_grossEarnings').innerText = '₹' + grossEarnings.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('preview_totalDeductions').innerText = '₹' + totalDeductions.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            document.getElementById('preview_amountInWords').innerText = numberToWords(Math.round(netPayable));

            // Build Combined Table
            const maxRows = Math.max(earningsData.length, deductionsData.length);
            let tableHtml = '';
            for (let i = 0; i < maxRows; i++) {
                const e = earningsData[i];
                const d = deductionsData[i];

                const eName = e ? e.name : '';
                const eAmt = e ? '₹' + e.amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '';

                const dName = d ? d.name : '';
                const dAmt = d ? '₹' + d.amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '';

                tableHtml += `
                <tr>
                    <td class="py-2 px-4 border-b border-slate-200">${eName}</td>
                    <td class="py-2 px-4 border-b border-slate-200 text-right font-bold">${eAmt}</td>
                    <td class="py-2 px-4 border-b border-slate-200">${dName}</td>
                    <td class="py-2 px-4 border-b border-slate-200 text-right font-bold">${dAmt}</td>
                </tr>
            `;
            }
            document.getElementById('preview_tableBody').innerHTML = tableHtml;
        }

        // Event Delegation: listen to inputs to trigger live updates
        document.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('trigger-update')) {
                updateTotalsAndPreview();
            }
        });

        // Half Day Toggle Logic
        document.getElementById('lop_halfDayToggle')?.addEventListener('change', function() {
            const lopInput = document.getElementById('inp_lopDays');
            let val = parseFloat(lopInput.value) || 0;
            if (this.checked) {
                lopInput.value = Math.floor(val) + 0.5;
            } else {
                lopInput.value = Math.floor(val);
            }
            updateTotalsAndPreview();
        });

        // Dynamic Row Functions
        function addEarning() {
            const container = document.getElementById('earnings_container');
            const div = document.createElement('div');
            div.className = 'flex gap-3 earning-row animate-fade-in';
            div.innerHTML = `
            <input type="text" name="earning_labels[]" value="" placeholder="Earning name" class="flex-1 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 trigger-update">
            <input type="number" step="any" name="earning_amounts[]" value="" placeholder="Amount" class="w-32 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 trigger-update earning-amount">
            <button type="button" onclick="this.closest('.earning-row').remove(); updateTotalsAndPreview();" class="p-2.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                <i data-lucide="trash-2" class="w-5 h-5"></i>
            </button>
        `;
            container.appendChild(div);
            lucide.createIcons({ root: div });
            updateTotalsAndPreview();
        }

        function addDeduction() {
            const container = document.getElementById('deductions_container');
            const div = document.createElement('div');
            div.className = 'flex gap-3 deduction-row animate-fade-in';
            div.innerHTML = `
            <input type="text" name="deduction_labels[]" value="" placeholder="Deduction name" class="flex-1 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500 trigger-update">
            <input type="number" step="any" name="deduction_amounts[]" value="" placeholder="Amount" class="w-32 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500 trigger-update deduction-amount">
            <button type="button" onclick="this.closest('.deduction-row').remove(); updateTotalsAndPreview();" class="p-2.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors">
                <i data-lucide="trash-2" class="w-5 h-5"></i>
            </button>
        `;
            container.appendChild(div);
            lucide.createIcons({ root: div });
            updateTotalsAndPreview();
        }

        // Modal Control Functions
        const modal = document.getElementById('previewModal');

        function openPreviewModal() {
            updateTotalsAndPreview(); // Ensure latest data
            modal.classList.remove('hidden');
            // Small delay to allow display block to apply before changing opacity for transition
            setTimeout(() => {
                modal.classList.remove('opacity-0', 'pointer-events-none');
            }, 10);
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
        }

        function closePreviewModal() {
            modal.classList.add('opacity-0', 'pointer-events-none');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }, 200); // Matches duration-200
        }

        // Close modal on clicking outside the content
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closePreviewModal();
            }
        });

        // Initial populate
        document.addEventListener('DOMContentLoaded', () => {
            updateTotalsAndPreview();
        });

    </script>
</body>

</html>