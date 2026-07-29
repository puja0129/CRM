<?php
require 'config.php';
require 'functions.php';
requireLogin();

$qid = (int)($_GET['qid'] ?? 0);
if ($qid === 0) {
    header("Location: quotation-list.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM quotadetail WHERE qid = ?");
$stmt->execute([$qid]);
$q = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$q) {
    die("Quotation not found");
}

$features = array_filter(array_map('trim', explode(',', $q['p_feature'] ?? '')));
$terms    = array_filter(array_map('trim', explode(',', $q['p_terms'] ?? '')));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Quotation Detail | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root {
            --sidebar-width: 260px;
            --footer-height: 60px;
            --crm-bg: #f4f7fe;
            --crm-primary: #4361ee;
        }

        body {
            background-color: var(--crm-bg);
            font-family: 'Inter', sans-serif;
            margin: 0;
        }

        .nxl-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-bottom: var(--footer-height) !important;
        }

        @media (max-width: 991px) {
            .nxl-container {
                margin-left: 0 !important;
            }
        }

        .section-title { font-weight: 700; color: #4361ee; margin-bottom: 15px; text-transform: uppercase; font-size: 12px; letter-spacing: 1px; }
        .detail-table th { width: 30%; background: #f8f9fa; color: #64748b; font-weight: 600; font-size: 13px; }
        .info-row { font-size: 14px; }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; include 'navbar.php'; ?>
    
    <main class="nxl-container p-4">
        <div class="nxl-content">
            <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-receipt me-2"></i> Quotation Detail</h5>
                </div>
                <div class="card-body p-4">
                    <!-- CLIENT DETAILS -->
                    <div class="mb-5">
                        <div class="section-title">Client Details</div>
                        <div class="row info-row g-3">
                            <div class="col-md-4"><strong>Company:</strong> <span class="text-dark"><?= htmlspecialchars($q['company_name']) ?></span></div>
                            <div class="col-md-4"><strong>Person:</strong> <span class="text-dark"><?= htmlspecialchars($q['person_name']) ?></span></div>
                            <div class="col-md-4"><strong>Mobile:</strong> <span class="text-dark"><?= htmlspecialchars($q['mobile']) ?></span></div>
                            <div class="col-md-6"><strong>Email:</strong> <span class="text-dark"><?= htmlspecialchars($q['email']) ?></span></div>
                            <div class="col-md-6"><strong>Address:</strong> <span class="text-dark"><?= htmlspecialchars($q['meeting_address']) ?></span></div>
                        </div>
                    </div>

                    <hr class="my-4 opacity-50">

                    <!-- PACKAGE DETAILS -->
                    <div class="mb-5">
                        <div class="section-title">Package Details</div>
                        <div class="table-responsive">
                            <table class="table table-bordered detail-table">
                                <tr><th>Package Name</th><td><?= htmlspecialchars($q['p_name']) ?></td></tr>
                                <tr><th>Description</th><td><?= nl2br(htmlspecialchars($q['p_description'])) ?></td></tr>
                                <tr><th>Service</th><td><?= htmlspecialchars($q['p_service']) ?></td></tr>
                                <tr><th>Website Type</th><td><?= htmlspecialchars($q['p_websitetype']) ?></td></tr>
                                <tr><th>Base Price</th><td><strong>₹<?= number_format($q['p_price'], 2) ?></strong></td></tr>
                                <?php if ($q['discount_amount'] > 0): ?>
                                <tr><th>Discount</th><td class="text-danger">- ₹<?= number_format($q['discount_amount'], 2) ?></td></tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-5">
                            <div class="section-title">Features</div>
                            <?php if ($features): ?>
                                <ul class="list-group list-group-flush border rounded-3">
                                    <?php foreach ($features as $f): ?>
                                        <li class="list-group-item small"><?= htmlspecialchars($f) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted small">No features added</p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-5">
                            <div class="section-title">Terms & Conditions</div>
                            <?php if ($terms): ?>
                                <ul class="list-group list-group-flush border rounded-3">
                                    <?php foreach ($terms as $t): ?>
                                        <li class="list-group-item small"><?= htmlspecialchars($t) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-muted small">No terms added</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ADDONS -->
                    <div class="mb-5">
                        <div class="section-title">Add-on Services</div>
                        <table class="table table-bordered detail-table">
                            <tr><th>Hosting</th><td>₹<?= number_format($q['addon_hosting'], 2) ?></td></tr>
                            <tr><th>Server</th><td>₹<?= number_format($q['addon_server'], 2) ?></td></tr>
                            <tr><th>Domain</th><td>₹<?= number_format($q['addon_domain'], 2) ?></td></tr>
                            <tr><th>Maintenance</th><td>₹<?= number_format($q['addon_maintenance'], 2) ?></td></tr>
                        </table>
                    </div>

                    <!-- TOTAL -->
                    <div class="mb-5">
                        <div class="section-title">Final Amount</div>
                        <table class="table table-bordered detail-table">
                            <tr><th>Add-on Total</th><td>₹<?= number_format($q['addon_total'], 2) ?></td></tr>
                            <tr><th>GST (<?= $q['gst_percent'] ?>%)</th><td>₹<?= number_format($q['gst_amount'], 2) ?></td></tr>
                            <tr class="table-primary">
                                <th class="bg-primary text-white">Grand Total</th>
                                <th class="text-primary fs-5">₹<?= number_format($q['grand_total'], 2) ?></th>
                            </tr>
                        </table>
                    </div>

                    <!-- ACTIONS -->
                    <div class="d-flex justify-content-end gap-2 pt-3">
                        <a href="quotation-pdf.php?qid=<?= $qid ?>&mode=preview" target="_blank" class="btn btn-outline-info">
                            <i class="bi bi-eye me-1"></i> Preview PDF
                        </a>
                        <a href="quotation-pdf.php?qid=<?= $qid ?>&mode=download" class="btn btn-success">
                            <i class="bi bi-download me-1"></i> Download PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php include 'footer.php'; ?>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/common-init.min.js"></script>
</body>
</html>
