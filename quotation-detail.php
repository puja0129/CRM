<?php
require 'config.php';
require 'functions.php';
requireLogin();

//* ---------- VALIDATE LEAD ID ---------- */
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

/* ---------- FETCH PACKAGES ---------- */
$packages = $pdo->query("SELECT pid, name, price FROM packages ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

/* ---------- FORM SUBMIT ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quotation'])) {
    if (empty($_POST['pid'])) { die("Package not selected"); }

    $pid = (int)$_POST['pid'];
    $pkgStmt = $pdo->prepare("SELECT * FROM packages WHERE pid = ?");
    $pkgStmt->execute([$pid]);
    $pkg = $pkgStmt->fetch(PDO::FETCH_ASSOC);
    if (!$pkg) { die("Invalid package"); }

    // Features Logic
    $final_features = trim($pkg['feature'] ?? '');
    $addon_features = $_POST['addon_features'] ?? [];
    $addon_features = array_filter(array_map('trim', $addon_features));
    if (!empty($addon_features)) {
        $final_features .= (!empty($final_features) ? "\n" : "") . implode("\n", $addon_features);
    }

    // Terms Logic
    $final_terms = trim($pkg['termscondition'] ?? '');
    $terms = $_POST['termscondition'] ?? [];
    $terms = array_filter(array_map('trim', $terms));
    if (!empty($terms)) {
        $final_terms .= (!empty($final_terms) ? "\n" : "") . implode("\n", $terms);
    }

    $ads = isset($_POST['ads']) ? 3000 : 0;
    $api = isset($_POST['api']) ? 3000 : 0;
    $addon_hosting     = (float)($_POST['addon_hosting'] ?? 0);
    $addon_server      = (float)($_POST['addon_server'] ?? 0);
    $addon_domain      = (float)($_POST['addon_domain'] ?? 0);
    $addon_maintenance = (float)($_POST['addon_maintenance'] ?? 0);

    $addon_total = $addon_hosting + $addon_server + $addon_domain + $addon_maintenance + $api + $ads;
    $discount_amount = (float)($_POST['discount_amount'] ?? 0);
    $apply_gst = isset($_POST['apply_gst']);

    $base_price = max(0, $pkg['price'] - $discount_amount);
    $gst_percent = $apply_gst ? 18 : 0;
    $gst_amount  = (($base_price + $addon_total) * $gst_percent) / 100;
    $grand_total = $base_price + $addon_total + $gst_amount;

    $stmt = $pdo->prepare("INSERT INTO quotadetail (company_name, person_name, mobile, email, meeting_address, p_name, p_description, p_price, discount_amount, p_service, p_websitetype, p_feature, p_terms, addon_hosting, addon_server, addon_domain, addon_maintenance, api, ads, gst_percent, gst_amount, addon_total, grand_total) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

    $stmt->execute([
        $lead['company_name'], $lead['person_name'], $lead['mobile'], $lead['email'], $lead['meeting_address'],
        $pkg['name'], $pkg['description'], $pkg['price'], $discount_amount, $pkg['service'], $pkg['websitetype'],
        $final_features, $final_terms, $addon_hosting, $addon_server, $addon_domain, $addon_maintenance, $api, $ads,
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
    <title>Create Quotation | VTL CRM</title>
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
        .remove-btn { color: #ea5455; cursor: pointer; border: 1px solid #ea5455; background: #feeaea; border-radius: 4px; padding: 5px 10px; transition: 0.3s; }
        .remove-btn:hover { background: #ea5455; color: #fff !important; }
        .card-title-label { border-left: 4px solid #4361ee; padding-left: 10px; }
        .btn-soft-primary { background-color: rgba(67, 97, 238, 0.1); color: #4361ee !important; border: 1px solid #4361ee; font-weight: 600; transition: all 0.3s ease; }
        .btn-soft-primary:hover { background-color: #4361ee !important; color: #ffffff !important; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title"><h5 class="m-b-10">Quotation</h5></div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item">Create Quotation (Auto)</li>
                    </ul>
                </div>
            </div>

            <div class="main-content">
                <form method="POST">
                    <input type="hidden" name="lead_id" value="<?= $lead_id ?>">
                    
                    <div class="row">
                        <div class="col-xl-6">
                            <div class="card stretch stretch-full shadow-sm">
                                <div class="card-body">
                                    <h5 class="fw-bold mb-4 border-bottom pb-2 card-title-label">Lead Details</h5>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Company Name</label>
                                        <input class="form-control bg-light" value="<?= htmlspecialchars($lead['company_name']); ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Person Name</label>
                                        <input class="form-control bg-light" value="<?= htmlspecialchars($lead['person_name']); ?>" readonly>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-semibold">Mobile</label>
                                            <input class="form-control bg-light" value="<?= htmlspecialchars($lead['mobile']); ?>" readonly>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-semibold">Email</label>
                                            <input class="form-control bg-light" value="<?= htmlspecialchars($lead['email']); ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label fw-semibold">Meeting Address</label>
                                        <textarea class="form-control bg-light" rows="2" readonly><?= htmlspecialchars($lead['meeting_address']); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-6">
                            <div class="card stretch stretch-full shadow-sm">
                                <div class="card-body">
                                    <h5 class="fw-bold mb-4 border-bottom pb-2 card-title-label">Package & Services</h5>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Select Base Package <span class="text-danger">*</span></label>
                                        <select class="form-control" name="pid" required>
                                            <option value="">-- Select Package --</option>
                                            <?php foreach ($packages as $p): ?>
                                                <option value="<?= $p['pid']; ?>"><?= htmlspecialchars($p['name']); ?> (₹<?= $p['price']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold small">Hosting</label>
                                            <select name="addon_hosting" class="form-select form-select-sm mb-2">
                                                <option value="0">No Hosting</option>
                                                <option value="2000">Basic - ₹2000</option>
                                                <option value="5000">Premium - ₹5000</option>
                                            </select>
                                            
                                            <label class="form-label fw-semibold small">Domain</label>
                                            <select name="addon_domain" class="form-select form-select-sm mb-2">
                                                <option value="0">No Domain</option>
                                                <option value="1000">.com - ₹1000</option>
                                                <option value="1500">.in - ₹1500</option>
                                            </select>

                                            <label class="form-label fw-semibold small">Maintenance</label>
                                            <select name="addon_maintenance" class="form-select form-select-sm">
                                                <option value="0">No Maintenance</option>
                                                <option value="3000">Basic - ₹3000</option>
                                                <option value="6000">Annual - ₹6000</option>
                                            </select>
                                        </div>
                                        
                                        <div class="col-md-6 d-flex flex-column border-start ps-4">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold small">Discount Amount (₹)</label>
                                                <input type="number" name="discount_amount" class="form-control" placeholder="0">
                                            </div>

                                            <label class="form-label fw-semibold small mb-2 text-muted">Extra Options</label>
                                            
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" name="api" value="3000" id="api">
                                                <label class="form-check-label fw-bold" for="api" style="color: #25D366;">
                                                    <i class="bi bi-whatsapp me-1"></i> WP API (+3k)
                                                </label>
                                            </div>
                                            
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" name="ads" value="3000" id="ads">
                                                <label class="form-check-label fw-bold" for="ads" style="color: #E1306C;">
                                                    <i class="bi bi-instagram me-1"></i> Insta Ads (+3k)
                                                </label>
                                            </div>

                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="apply_gst" id="gstCheck" value="1">
                                                <label class="form-check-label fw-bold text-dark" for="gstCheck">
                                                    <i class="bi bi-percent me-1"></i> Apply GST (18%)
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-6">
                            <div class="card stretch stretch-full shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="fw-bold mb-0">Additional Features</h5>
                                        <button type="button" class="btn btn-xs btn-soft-primary px-3" onclick="addFeature()">+ Add Field</button>
                                    </div>
                                    <div id="featuresContainer">
                                        <div class="dynamic-row">
                                            <input type="text" name="addon_features[]" class="form-control" placeholder="Extra feature...">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-6">
                            <div class="card stretch stretch-full shadow-sm">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="fw-bold mb-0">Custom Terms</h5>
                                        <button type="button" class="btn btn-xs btn-soft-primary px-3" onclick="addTerm()">+ Add Field</button>
                                    </div>
                                    <div id="termsContainer">
                                        <div class="dynamic-row">
                                            <input type="text" name="termscondition[]" class="form-control" placeholder="Extra condition...">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 text-end mb-5">
                            <button type="submit" name="submit_quotation" class="btn btn-primary btn-lg px-5 shadow">
                                <i class="bi bi-file-earmark-check me-2"></i> Create & View Quotation
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <?php include 'footer.php' ?>
    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/common-init.min.js"></script>
    <script>
        function addFeature() {
            let container = document.getElementById("featuresContainer");
            let div = document.createElement("div");
            div.className = "dynamic-row";
            div.innerHTML = `<input type="text" name="addon_features[]" class="form-control" placeholder="Extra feature..."><button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>`;
            container.appendChild(div);
        }
        function addTerm() {
            let container = document.getElementById("termsContainer");
            let div = document.createElement("div");
            div.className = "dynamic-row";
            div.innerHTML = `<input type="text" name="termscondition[]" class="form-control" placeholder="Extra condition..."><button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>`;
            container.appendChild(div);
        }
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