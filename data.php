<?php
require 'config.php';
require 'functions.php';
require_once 'lead_duplicate_helper.php';
requireLogin();

require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$role = getUserRole();

// Fetch Users for Assignment
$stmtUsers = $pdo->query("SELECT id, username FROM users WHERE role IN ('sales', 'admin') ORDER BY username ASC");
$allUsers = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
$userMap = [];
foreach ($allUsers as $u) {
    $userMap[$u['id']] = $u['username'];
}
$userMapJson = json_encode($userMap);

$msg = "";
$excelJson = "[]";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] == UPLOAD_ERR_NO_FILE) {
        $msg = "<span style='color:red;'>❌ Please choose a file first!</span>";
    } else {
        try {
            $file = $_FILES['excel_file']['tmp_name'];
            $spreadsheet = IOFactory::load($file);
            $sheet = $spreadsheet->getActiveSheet();
            $sheetData = $sheet->toArray(null, true, true, true);

            if (count($sheetData) > 0) {
                $headers = array_shift($sheetData);

                function findColumn($possibleNames, $headers)
                {
                    foreach ($headers as $colKey => $colName) {
                        foreach ($possibleNames as $search) {
                            if (strcasecmp(trim($colName ?? ''), $search) == 0) return $colKey;
                        }
                    }
                    return null;
                }

                $colMap = [
                    'company' => findColumn(['Company Name', 'Company'], $headers),
                    'person'  => findColumn(['Person Name', 'Name', 'Contact Person'], $headers),
                    'mobile'  => findColumn(['Mobile Number', 'Mobile', 'Phone', 'Contact'], $headers),
                    'email'   => findColumn(['Email', 'Email ID'], $headers),
                    'website' => findColumn(['Website', 'Web'], $headers),
                    'followup' => findColumn(['Followup Date and Time', 'Followup Date'], $headers),
                    'meet_dt' => findColumn(['Meeting Date and Time', 'Meeting Date'], $headers),
                    'meet_adr' => findColumn(['Meeting Address', 'Address'], $headers),
                    'remark'  => findColumn(['Meeting Note Remark', 'Remark', 'Notes'], $headers)
                ];

                if (!$colMap['company'] || !$colMap['person'] || !$colMap['mobile']) {
                    throw new Exception("<span style='color:red;'>❌ Header Mismatch Error: Essential columns (Company, Person, Mobile) not found.</span>");
                }

                $totalLeads = count($sheetData);

                if ($role === 'sales') {
                    if ($totalLeads > 50) {
                        throw new Exception("<span style='color:red;'>❌ Limit: Max 50 leads for Sales role.</span>");
                    }
                }
                // Admins proceed without a count check.

                $tempData = [];
                $totalInFile = 0;
                $skippedDuplicates = 0;

                $batch_company = [];
                $batch_mobile  = [];
                $batch_person  = [];

                foreach ($sheetData as $row) {
                    $company_name = trim($row[$colMap['company']] ?? '');
                    $person_name  = trim($row[$colMap['person']] ?? '');
                    $mobile       = trim($row[$colMap['mobile']] ?? '');

                    // Skip empty rows
                    if (empty($company_name) && empty($person_name) && empty($mobile)) {
                        continue;
                    }

                    $totalInFile++;

                    // 1. Check database for existing duplicates (Company Name, Mobile Number, or Person Name)
                    $dbCheck = checkLeadDuplicate($pdo, $company_name, $mobile, $person_name);
                    if ($dbCheck['is_duplicate']) {
                        $skippedDuplicates++;
                        continue;
                    }

                    // 2. Check in-file batch tracking
                    $comp_clean = trim(mb_strtolower($company_name));
                    $pers_clean = trim(mb_strtolower($person_name));
                    $mob_norm   = normalizeMobile($mobile);

                    if (($comp_clean !== '' && isset($batch_company[$comp_clean])) ||
                        ($mob_norm !== '' && isset($batch_mobile[$mob_norm])) ||
                        ($pers_clean !== '' && isset($batch_person[$pers_clean]))) {
                        $skippedDuplicates++;
                        continue;
                    }

                    // Lead is unique -> add to preview
                    $tempData[] = [
                        "company"     => $company_name,
                        "person"      => $person_name,
                        "mobile"      => $mobile,
                        "email"       => trim($row[$colMap['email']] ?? ''),
                        "website"     => trim($row[$colMap['website']] ?? ''),
                        "followup"    => trim($row[$colMap['followup']] ?? ''),
                        "meet_dt"     => trim($row[$colMap['meet_dt']] ?? ''),
                        "meet_adr"    => trim($row[$colMap['meet_adr']] ?? ''),
                        "remark"      => trim($row[$colMap['remark']] ?? ''),
                        "assigned_to" => ""
                    ];

                    if ($comp_clean !== '') $batch_company[$comp_clean] = true;
                    if ($mob_norm !== '')   $batch_mobile[$mob_norm]   = true;
                    if ($pers_clean !== '') $batch_person[$pers_clean] = true;
                }

                $excelJson = json_encode($tempData);
                $msg = "<span style='color:green;'>✅ Found $totalInFile records in Excel. " . count($tempData) . " unique leads ready for preview & upload.</span>";
                if ($skippedDuplicates > 0) {
                    $msg .= " <span style='color:#dc3545;'>($skippedDuplicates duplicate records automatically skipped).</span>";
                }
            }
        } catch (Exception $e) {
            $msg = $e->getMessage();
            $excelJson = "[]";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Import Leads | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://unpkg.com/tabulator-tables@5.5.0/dist/css/tabulator_bootstrap5.min.css" rel="stylesheet">
    <style>
        .crm-section-card {
            background: white;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 25px;
            margin-bottom: 25px;
        }

        .logic-row {
            background: #f8fafc;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            margin-bottom: 10px;
        }

        .stat-badge {
            background: #f1f5f9;
            padding: 5px 12px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 14px;
        }

        /* Pagination Styling */
        .tabulator-footer {
            padding: 10px !important;
            background-color: #f8fafc !important;
        }

        .tabulator-page {
            border: 1px solid #cbd5e1 !important;
            margin: 0 2px !important;
            padding: 4px 10px !important;
            border-radius: 4px !important;
            background: #ffffff !important;
            color: #4361ee !important;
        }

        .tabulator-page.active {
            background-color: #4361ee !important;
            color: #fff !important;
        }

        .tabulator-page:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php';
    include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold mb-0">Smart Lead Distribution</h4>
                <div class="d-flex gap-2">
                    <div class="stat-badge text-primary">Total: <span id="total-count">0</span></div>
                    <div class="stat-badge text-success">Assigned: <span id="assigned-count">0</span></div>
                </div>
            </div>

            <div class="crm-section-card shadow-sm">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="row align-items-end g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-bold small text-muted">1. SELECT EXCEL FILE</label>
                            <input type="file" name="excel_file" id="excel_file" class="form-control" accept=".xlsx, .xls">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">Upload & Preview</button>
                        </div>
                    </div>
                    <div id="js-msg" class="mt-3 small fw-bold"></div>
                    <?php if ($msg): ?> <div class="mt-2 small fw-bold"><?= $msg ?></div> <?php endif; ?>
                </form>
            </div>

            <?php if ($role === 'admin'): ?>
                <div class="crm-section-card shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-uppercase small text-muted">2. Assignment Rules</h6>
                        <button type="button" id="add-config-row" class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="bi bi-plus-lg me-1"></i> Add Rule
                        </button>
                    </div>

                    <div id="distribution-config-container">
                        <div class="row g-2 align-items-center logic-row config-row">
                            <div class="col-md-6">
                                <select class="form-select dist-user">
                                    <option value="">-- Select Sales Executive --</option>
                                    <?php foreach ($allUsers as $u): ?>
                                        <option value="<?= $u['id'] ?>"><?= $u['username'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="number" class="form-control dist-count" placeholder="Number of leads">
                            </div>
                            <div class="col-md-2 text-center">
                                <button type="button" class="btn btn-link text-danger remove-config-row p-0">
                                    <i class="bi bi-trash3-fill fs-5"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button id="run-dynamic-dist" class="btn btn-primary btn-sm fw-bold">
                            <i class="bi bi-magic me-2"></i>Apply Distribution
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="crm-section-card p-0 shadow-sm overflow-hidden">
                <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Data Preview</h6>
                    <button id="save-data" class="btn btn-primary btn-sm px-4 fw-bold">Save Leads</button>
                </div>
                <div id="excel-table"></div>
            </div>
        </div>
        <?php include 'footer.php'; ?>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="https://unpkg.com/tabulator-tables@5.5.0/dist/js/tabulator.min.js"></script>

    <script>
        var userRole = "<?= $role ?>";
        var userMap = <?= $userMapJson ?>;
        var tableData = <?= $excelJson ?>;

        var table = new Tabulator("#excel-table", {
            data: tableData,
            layout: "fitColumns",
            height: "450px", // Increased height for footer visibility
            pagination: "local",
            paginationSize: 50,
            paginationSizeSelector: [10, 25, 50, 100], // Page size dropdown
            paginationCounter: "rows", // Show row count in footer
            placeholder: "Upload a file to see preview",
            columns: [{
                    title: "Company",
                    field: "company",
                    editor: "input"
                },
                {
                    title: "Person",
                    field: "person",
                    editor: "input"
                },
                {
                    title: "Mobile",
                    field: "mobile",
                    editor: "input"
                },
                {
                    title: "Assigned To",
                    field: "assigned_to",
                    editor: userRole === 'admin' ? "list" : false,
                    editorParams: {
                        values: userMap
                    },
                    formatter: (cell) => {
                        let val = cell.getValue();
                        return userMap[val] ? `<span class="text-primary fw-bold">${userMap[val]}</span>` : `<span class="text-muted small">Unassigned</span>`;
                    }
                },
                {
                    title: "Action",
                    formatter: () => '<i class="bi bi-trash text-danger"></i>',
                    width: 80,
                    hozAlign: "center",
                    cellClick: (e, cell) => {
                        cell.getRow().delete();
                        updateSummary();
                    }
                },
            ],
        });

        function updateSummary() {
            let data = table.getData();
            let assigned = data.filter(i => i.assigned_to && i.assigned_to !== "").length;
            document.getElementById('total-count').innerText = data.length;
            document.getElementById('assigned-count').innerText = assigned;
        }

        table.on("tableBuilt", updateSummary);
        table.on("cellEdited", updateSummary);

        $(document).on("click", "#add-config-row", function() {
            let row = $(".config-row:first").clone();
            row.find("input").val("");
            row.find("select").val("");
            $("#distribution-config-container").append(row);
        });

        $(document).on("click", ".remove-config-row", function() {
            if ($(".config-row").length > 1) {
                $(this).closest(".config-row").remove();
            }
        });

        $(document).on("click", "#run-dynamic-dist", function() {
            let configRows = document.querySelectorAll(".config-row");
            let allRows = table.getRows();
            let currentIndex = 0;

            allRows.forEach(row => row.update({
                "assigned_to": ""
            }));

            configRows.forEach(config => {
                let user = config.querySelector(".dist-user").value;
                let count = parseInt(config.querySelector(".dist-count").value);

                if (user && count > 0) {
                    for (let i = 0; i < count && currentIndex < allRows.length; i++) {
                        allRows[currentIndex].update({
                            "assigned_to": user
                        });
                        currentIndex++;
                    }
                }
            });
            updateSummary();
            alert("Rules applied to the table!");
        });

        $("#save-data").on("click", function() {
            let data = table.getData();
            if (data.length === 0) {
                alert("No data to save.");
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true).text("Processing...");
            fetch('save_leads_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        alert(res.message || "Successfully saved!");
                        window.location.href = "leads.php";
                    } else {
                        alert(res.message || "Failed to save leads.");
                        $btn.prop('disabled', false).text("Save Leads");
                    }
                })
                .catch(err => {
                    alert("Error: " + err.message);
                    $btn.prop('disabled', false).text("Save Leads");
                });
        });
    </script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>

    <!-- Sidebar Toggle Script -->
    <script>
    document.querySelectorAll(".toggle-menu").forEach(btn=>{
        btn.addEventListener("click",()=>{
            btn.parentElement.classList.toggle("active");
        });
    });
    </script>
</body>

</html>