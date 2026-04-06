<?php
require 'config.php';
require 'functions.php';
requireLogin();

$qid = (int)($_GET['qid'] ?? 0);
if ($qid === 0) {
    die("Quotation ID missing");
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
    <title>Quotation Detail</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />

      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f6f9;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(135deg, #cacaca, #ffffffff);
            padding-top: 60px;
            z-index: 1000;
        }

        .sidebar-header {
            background: linear-gradient(135deg, #ffffffff, #cacaca);
            padding: 12.5px;
            font-size: 1.1rem;
            font-weight: bold;
        }

        .sidebar .nav-link {
            padding: 12px 20px;
            color: #000;
        }

        .sidebar .nav-link.active {
            background: #fff;
            color: #000;
        }

        .sidebar .nav-link:hover {
            background: #fff;
            color: #000;
        }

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
        /* Topbar */
        .topbar {
            height: 60px;
            position: fixed;
            top: 0;
            left: 250px;
            right: 0;
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            z-index: 999;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .content {
            margin-left: 250px;
            padding: 20px;
            padding-top: 80px;
        }

        @media(max-width:768px) {
            .sidebar {
                left: -250px;
            }

            .sidebar.active {
                left: 0;
            }

            .topbar {
                left: 0;
            }

            .content {
                margin-left: 0;
                padding-top: 80px;
            }
        }

        /* ================= NOTIFICATION POPUP ================= */

        /* Blur Background */
        #blurOverlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, .35);
            backdrop-filter: blur(8px);
            z-index: 1045;
            display: none;
        }

        /* Center Popup */
        .ai-drop {
            position: fixed !important;
            top: 58%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80vw;
            max-width: 900px;
            max-height: 80vh;
            overflow-y: auto;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 35px 80px rgba(0, 0, 0, .35);
            z-index: 1050 !important;
            opacity: 0;
            transition: all .3s ease-in-out;
        }

        .show.ai-drop {
            opacity: 1;
        }

        /* Notification Card */
        .notif-item {
            border-left: 5px solid transparent;
            transition: .25s ease;
        }

        .notif-item:hover {
            background: #fff;
            border-left: 5px solid #0d6efd;
        }

        /* Mobile */
        @media(max-width:768px) {
            .ai-drop {
                top: 60%;
                width: 95vw;
                max-height: 85vh;
            }
        }
    </style>
</head>

<body>

 <?php
    $notifyCount = 0;
    include 'sidebar.php';
    include 'navbar_2.php';
    ?>

<<div class="content">

        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-receipt"></i> Quotation Detail
                </h5>
            </div>


        <div class="card-body">

            <!-- CLIENT DETAILS -->
            <div class="mb-4">
                <div class="section-title">Client Details</div>

                <div class="row info-row mb-1">
                    <div class="col-md-4"><strong>Company:</strong> <?= htmlspecialchars($q['company_name']) ?></div>
                    <div class="col-md-4"><strong>Person:</strong> <?= htmlspecialchars($q['person_name']) ?></div>
                    <div class="col-md-4"><strong>Mobile:</strong> <?= htmlspecialchars($q['mobile']) ?></div>
                </div>

                <div class="row info-row">
                    <div class="col-md-6"><strong>Email:</strong> <?= htmlspecialchars($q['email']) ?></div>
                    <div class="col-md-6"><strong>Address:</strong> <?= htmlspecialchars($q['meeting_address']) ?></div>
                </div>
            </div>

            <hr>

            <!-- PACKAGE DETAILS -->
            <div class="mb-4">
                <div class="section-title">Package Details</div>

                <table class="table table-bordered detail-table">
                    <tr><th>Package Name</th><td><?= htmlspecialchars($q['p_name']) ?></td></tr>
                    <tr><th>Description</th><td><?= nl2br(htmlspecialchars($q['p_description'])) ?></td></tr>
                    <tr><th>Service</th><td><?= htmlspecialchars($q['p_service']) ?></td></tr>
                    <tr><th>Website Type</th><td><?= htmlspecialchars($q['p_websitetype']) ?></td></tr>
                    <tr><th>Base Price</th><td><strong>₹<?= number_format($q['p_price'], 2) ?></strong></td></tr>

                    <?php if ($q['discount_amount'] > 0): ?>
                    <tr>
                        <th>Discount</th>
                        <td class="text-danger">- ₹<?= number_format($q['discount_amount'], 2) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>

            <!-- FEATURES -->
            <div class="mb-4">
                <div class="section-title">Features</div>

                <?php if ($features): ?>
                    <ul class="list-group">
                        <?php foreach ($features as $f): ?>
                            <li class="list-group-item"><?= htmlspecialchars($f) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-muted">No features added</div>
                <?php endif; ?>
            </div>

            <!-- TERMS -->
            <div class="mb-4">
                <div class="section-title">Terms & Conditions</div>

                <?php if ($terms): ?>
                    <ul class="list-group">
                        <?php foreach ($terms as $t): ?>
                            <li class="list-group-item"><?= htmlspecialchars($t) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-muted">No terms added</div>
                <?php endif; ?>
            </div>

            <!-- ADDONS -->
            <div class="mb-4">
                <div class="section-title">Add-on Services</div>

                <table class="table table-bordered detail-table">
                    <tr><th>Hosting</th><td>₹<?= number_format($q['addon_hosting'], 2) ?></td></tr>
                    <tr><th>Server</th><td>₹<?= number_format($q['addon_server'], 2) ?></td></tr>
                    <tr><th>Domain</th><td>₹<?= number_format($q['addon_domain'], 2) ?></td></tr>
                    <tr><th>Maintenance</th><td>₹<?= number_format($q['addon_maintenance'], 2) ?></td></tr>
                </table>
            </div>

            <!-- TOTAL -->
            <div class="mb-4">
                <div class="section-title">Final Amount</div>

                <table class="table table-bordered detail-table">
                    <tr><th>Add-on Total</th><td>₹<?= number_format($q['addon_total'], 2) ?></td></tr>
                    <tr><th>GST (<?= $q['gst_percent'] ?>%)</th><td>₹<?= number_format($q['gst_amount'], 2) ?></td></tr>
                    <tr class="table-success">
                        <th>Grand Total</th>
                        <th>₹<?= number_format($q['grand_total'], 2) ?></th>
                    </tr>
                </table>
            </div>

            <!-- ACTIONS -->
            <div class="text-end">
                <a href="quotation-pdf.php?qid=<?= $qid ?>&mode=preview" target="_blank" class="btn btn-info btn-sm">
                    Preview PDF
                </a>
                <a href="quotation-pdf.php?qid=<?= $qid ?>&mode=download" class="btn btn-success btn-sm">
                    Download PDF
                </a>
            </div>

        </div>
    </div>
</div>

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
