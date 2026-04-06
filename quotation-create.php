<?php
require 'config.php';
require 'functions.php';
requireLogin();

/* ---------- VALIDATE LEAD ID ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lead_id = $_POST['lead_id'] ?? 0;
} else {
    $lead_id = $_GET['id'] ?? 0;
}
$lead_id = (int)$lead_id;

if ($lead_id === 0) { die("Lead ID missing"); }

/* ---------- FETCH LEAD ---------- */
$leadStmt = $pdo->prepare("SELECT id, company_name, person_name, mobile, email, meeting_address FROM leads WHERE id = ?");
$leadStmt->execute([$lead_id]);
$lead = $leadStmt->fetch(PDO::FETCH_ASSOC);
if (!$lead) { die("Invalid lead"); }

/* ---------- FORM SUBMIT ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quotation'])) {
    
    $p_name        = sanitize($_POST['p_name'] ?? '');
    $p_price       = (float)($_POST['p_price'] ?? 0);
    $p_service     = sanitize($_POST['p_service'] ?? '');
    $p_websitetype = sanitize($_POST['p_websitetype'] ?? '');
    $meeting_addr  = $lead['meeting_address']; 
    
    $p_description = implode("\n", array_filter(array_map('trim', $_POST['p_description'] ?? [])));
    $p_feature     = implode("\n", array_filter(array_map('trim', $_POST['p_feature'] ?? [])));
    $p_terms       = implode("\n", array_filter(array_map('trim', $_POST['p_terms'] ?? [])));

    $ads = isset($_POST['ads']) ? 3000 : 0; 
    $api = isset($_POST['api']) ? 3000 : 0; 
    
    $addon_hosting     = (float)($_POST['addon_hosting'] ?? 0);
    $addon_domain      = (float)($_POST['addon_domain'] ?? 0);
    $addon_maintenance = (float)($_POST['addon_maintenance'] ?? 0);
    $addon_server      = 0; 

    $addon_total = $addon_hosting + $addon_server + $addon_domain + $addon_maintenance + $api + $ads;
    $discount_amount = (float)($_POST['discount_amount'] ?? 0);
    $apply_gst = isset($_POST['apply_gst']);

    $base_price = max(0, $p_price - $discount_amount);
    $gst_percent = $apply_gst ? 18 : 0;
    $gst_amount  = (($base_price + $addon_total) * $gst_percent) / 100;
    $grand_total = $base_price + $addon_total + $gst_amount;

    $stmt = $pdo->prepare("INSERT INTO quotadetail (company_name, person_name, mobile, email, meeting_address, p_name, p_description, p_price, discount_amount, p_service, p_websitetype, p_feature, p_terms, addon_hosting, addon_server, addon_domain, addon_maintenance, api, ads, gst_percent, gst_amount, addon_total, grand_total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

    $stmt->execute([
        $lead['company_name'], $lead['person_name'], $lead['mobile'], $lead['email'], $meeting_addr,
        $p_name, $p_description, $p_price, $discount_amount, $p_service, $p_websitetype,
        $p_feature, $p_terms, $addon_hosting, $addon_server, $addon_domain, $addon_maintenance, $api, $ads,
        $gst_percent, $gst_amount, $addon_total, $grand_total
    ]);
    
    header("Location: quotation-view.php?qid=" . $pdo->lastInsertId());
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manual Quotation | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { 
            --sidebar-width: 260px;
            --footer-height: 60px;
            --crm-bg: #f8f9fa; 
        }

        body {
            background-color: var(--crm-bg);
            margin: 0;
        }

        .nxl-container { 
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
            /* Footer ni jagya mate padding */
            padding-bottom: var(--footer-height) !important;
        }

        .nxl-content { 
            flex: 1 0 auto; 
        }

        footer {
            position: fixed;
            bottom: 0;
            right: 0;
            width: calc(100% - var(--sidebar-width));
            height: var(--footer-height);
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            transition: all 0.3s ease-in-out;
        }




        @media (max-width: 991px) {
            .nxl-container { margin-left: 0 !important; }
            footer { width: 100% !important; }
        }
        /* FIXED FOOTER LOGIC END */
        .dynamic-row { display: flex; gap: 8px; margin-bottom: 10px; }
        .remove-btn { color: #ea5455; cursor: pointer; border: 1px solid #ea5455; background: #feeaea; border-radius: 4px; padding: 5px 10px; }
        .remove-btn:hover { background: #ea5455; color: #fff !important; }
        .card-title-label { border-left: 4px solid #4361ee; padding-left: 10px; }
        .readonly-field { background-color: #f8f9fa !important; color: #6c757d; cursor: not-allowed; }
        .is-invalid { border: 2px solid #ea5455 !important; background-color: #fff5f5 !important; }
        .is-invalid:focus { box-shadow: 0 0 0 0.2rem rgba(234,84,85,.25) !important; }
        .error-msg { color: #ea5455; font-size: 12px; margin-top: 4px; display: none; }
        .error-msg.show { display: block; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header"><h5>Create Custom Quotation</h5></div>

            <div class="main-content">
                <form method="POST" id="quotationForm" onsubmit="return validateForm()">
                    <input type="hidden" name="lead_id" value="<?= $lead_id ?>">
                    
                    <div class="row">
                        <div class="col-xl-12 mb-4">
                            <div class="card shadow-sm border-0">
                                <div class="card-body">
                                    <h5 class="card-title-label mb-3">Client Details (Auto-filled)</h5>
                                    <div class="row g-3">
                                        <div class="col-md-2"><label class="small fw-bold">Company</label><input class="form-control readonly-field" value="<?= htmlspecialchars($lead['company_name']) ?>" readonly></div>
                                        <div class="col-md-2"><label class="small fw-bold">Client</label><input class="form-control readonly-field" value="<?= htmlspecialchars($lead['person_name']) ?>" readonly></div>
                                        <div class="col-md-2"><label class="small fw-bold">Mobile</label><input class="form-control readonly-field" value="<?= htmlspecialchars($lead['mobile']) ?>" readonly></div>
                                        <div class="col-md-2"><label class="small fw-bold">Email</label><input class="form-control readonly-field" value="<?= htmlspecialchars($lead['email']) ?>" readonly></div>
                                        <div class="col-md-4"><label class="small fw-bold">Address</label><textarea class="form-control readonly-field" rows="1" readonly><?= htmlspecialchars($lead['meeting_address']) ?></textarea></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-7">
                            <div class="card shadow-sm border-0">
                                <div class="card-body">
                                    <h5 class="card-title-label mb-4">Package Configuration</h5>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="fw-bold">Package Name <span class="text-danger">*</span></label>
                                            <input type="text" name="p_name" class="form-control" placeholder="e.g. Basic Website" >
                                            <div class="error-msg" id="err_p_name">Please enter Package Name</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="fw-bold">Base Price (₹) <span class="text-danger">*</span></label>
                                            <input type="number" name="p_price" class="form-control" placeholder="0" >
                                            <div class="error-msg" id="err_p_price">Please enter Base Price</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="fw-bold">Service Category <span class="text-danger">*</span></label>
                                            <input type="text" name="p_service" class="form-control" placeholder="Web Design" >
                                            <div class="error-msg" id="err_p_service">Please enter Service Category</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="fw-bold">Website Type <span class="text-danger">*</span></label>
                                            <select name="p_websitetype" class="form-control">
                                                <option value="Static Website">Static Website</option>
                                        <option value="Semi Dynamic Website">Semi Dynamic Website</option>
                                        <option value="Fully Dynamic Website">Fully Dynamic Website</option>
                                        <option value="E-Commerce Website">E-Commerce Website</option>
                                        <option value="Basic Social media Package">Basic Social media Package</option>
                                          <option value="Medium Social media Package">Medium Social media Package</option>
                                            <option value="Premium Social media Package">Premium Social media Package</option>
                                        <option value="Custome Website">Custom Website</option>
                                            </select>
                                        </div>

                                        <div class="col-12 mt-4">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="fw-bold">Descriptions <span class="text-danger">*</span></label>
                                                <button type="button" class="btn btn-xs btn-outline-primary" onclick="addRow('descCont', 'p_description[]')">+ Add</button>
                                            </div>
                                            <div id="descCont"><input type="text" name="p_description[]" class="form-control mb-2" placeholder="Detail..."></div>
                                            <div class="error-msg" id="err_p_description">Please enter Description</div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="fw-bold text-success">Features</label>
                                                <button type="button" class="btn btn-xs btn-outline-success" onclick="addRow('featCont', 'p_feature[]')">+ Add</button>
                                            </div>
                                            <div id="featCont"><input type="text" name="p_feature[]" class="form-control mb-2" placeholder="Feature..."></div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="fw-bold text-warning">Terms</label>
                                                <button type="button" class="btn btn-xs btn-outline-warning" onclick="addRow('termCont', 'p_terms[]')">+ Add</button>
                                            </div>
                                            <div id="termCont"><input type="text" name="p_terms[]" class="form-control mb-2" placeholder="Condition..."></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-5">
                            <div class="card shadow-sm border-0">
                                <div class="card-body">
                                    <h5 class="card-title-label mb-4">Pricing & Addons</h5>
                                    
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-4">
                                            <label class="small fw-bold">Hosting</label>
                                            <select name="addon_hosting" class="form-select form-select-sm">
                                                <option value="0">No</option>
                                                <option value="2000">Basic-2k</option>
                                                <option value="5000">Prem-5k</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="small fw-bold">Domain</label>
                                            <select name="addon_domain" class="form-select form-select-sm">
                                                <option value="0">No</option>
                                                <option value="1000">.com-1k</option>
                                                <option value="1500">.in-1.5k</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="small fw-bold">Maintenance</label>
                                            <select name="addon_maintenance" class="form-select form-select-sm">
                                                <option value="0">No</option>
                                                <option value="3000">Basic-3k</option>
                                                <option value="6000">Ann-6k</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="small fw-bold text-danger">Discount (₹)</label>
                                        <input type="number" name="discount_amount" class="form-control" placeholder="0">
                                    </div>

                                    <hr>

                                    <div class="row mb-4">
                                        <div class="col-12 d-flex gap-4">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="api" value="3000" id="api">
                                                <label class="form-check-label fw-bold text-success small" for="api">WhatsApp(+3k)</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="ads" value="3000" id="ads">
                                                <label class="form-check-label fw-bold small" for="ads" style="color:#E1306C;">Instagram(+3k)</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-3 bg-light rounded mb-4 border text-center">
                                        <div class="form-check form-switch d-inline-block">
                                            <input class="form-check-input" type="checkbox" name="apply_gst" id="gstCheck">
                                            <label class="form-check-label fw-bold" for="gstCheck">Apply GST (18%)</label>
                                        </div>
                                    </div>

                                    <button type="submit" name="submit_quotation" class="btn btn-primary w-100 btn-lg shadow">
                                        <i class="bi bi-file-pdf me-2"></i> Save & Generate
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
      <?php include 'footer.php' ?>
    <script>
        function addRow(id, name) {
            let container = document.getElementById(id);
            let div = document.createElement("div");
            div.className = "dynamic-row";
            div.innerHTML = `<input type="text" name="${name}" class="form-control"><button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>`;
            container.appendChild(div);
        }

        function validateForm() {
            // Clear previous errors
            document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            document.querySelectorAll('.error-msg').forEach(el => el.classList.remove('show'));

            let hasError = false;
            let firstError = null;

            // Required fields config: [name, errorId]
            const requiredFields = [
                ['p_name', 'err_p_name'],
                ['p_price', 'err_p_price'],
                ['p_service', 'err_p_service'],
                ['p_websitetype', 'err_p_websitetype']
            ];

            requiredFields.forEach(([name, errId]) => {
                const field = document.querySelector(`[name="${name}"]`);
                if (field && !field.value.trim()) {
                    field.classList.add('is-invalid');
                    document.getElementById(errId).classList.add('show');
                    hasError = true;
                    if (!firstError) firstError = field;
                }
            });

            // Description - at least one non-empty description required
            const descInputs = document.querySelectorAll('[name="p_description[]"]');
            let hasDesc = false;
            descInputs.forEach(input => {
                if (input.value.trim()) hasDesc = true;
            });
            if (!hasDesc) {
                descInputs.forEach(input => input.classList.add('is-invalid'));
                document.getElementById('err_p_description').classList.add('show');
                hasError = true;
                if (!firstError && descInputs.length) firstError = descInputs[0];
            }

            if (hasError) {
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
                return false;
            }

            return true;
        }

        // Remove error highlight and message on input
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('is-invalid')) {
                e.target.classList.remove('is-invalid');
                // Hide the error message next to the field
                const errMsg = e.target.parentElement.querySelector('.error-msg');
                if (errMsg) errMsg.classList.remove('show');
            }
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