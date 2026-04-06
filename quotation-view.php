<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales'])) {
    die("Access denied");
}

if (!isset($_GET['qid']) || !is_numeric($_GET['qid'])) {
    die("Quotation ID missing");
}

$qid = (int)$_GET['qid'];
$stmt = $pdo->prepare("SELECT * FROM quotadetail WHERE qid = ?");
$stmt->execute([$qid]);
$q = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$q) {
    die("Quotation not found");
}
?>
<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quotation View</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">
    <style>
       




        .full-description {
            white-space: normal;
            word-wrap: break-word;
            line-height: 1.6;
            display: block;
        }
        .feature-item {
            background: #fff;
            transition: all 0.3s ease;
        }
        .feature-item:hover {
            border-color: #485bff !important;
          
            transform: translateY(-2px);
        }

    </style>
</head>

<body>
    <?php include 'sidebar.php'; include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title">
                        <h5 class="m-b-10">Quotation View</h5>
                    </div>
                    <ul class="breadcrumb">
                       
                        <li class="breadcrumb-item">View #<?= $qid ?></li>
                    </ul>
                </div>
                <div class="page-header-right ms-auto">
                    <div class="d-flex align-items-center gap-2">
                        <a href="quotation-pdf.php?qid=<?= $qid; ?>&mode=preview" target="_blank" class="btn btn-light-brand">
                            <i class="feather-eye me-2"></i>
                            <span>Preview PDF</span>
                        </a>
                        <a href="quotation-pdf.php?qid=<?= $qid; ?>&mode=download" class="btn btn-primary">
                            <i class="feather-download me-2"></i>
                            <span>Download PDF</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="main-content">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="card stretch stretch-full">
                            <div class="card-body">
                                <div class="d-sm-flex justify-content-between">
                                    <div class="proposal-from">
                                        <h4 class="fw-bold mb-4 text-primary">From:</h4>
                                        <div class="fs-13 text-muted lh-lg">
                                            <div class="fw-bold text-dark fs-16 mb-1">VibeTechLabs</div>
                                            <address>
                                                <span class="fw-semibold text-dark">Address:</span> 123 Business Hub, Ahmedabad<br>
                                                <span class="fw-semibold text-dark">Email:</span> contact@vibetechlabs.com
                                            </address>
                                        </div>
                                    </div>
                                    <div class="proposal-to mt-4 mt-sm-0 text-sm-end">
                                        <h4 class="fw-bold mb-4 text-primary">To:</h4>
                                        <div class="fs-13 lh-lg">
                                            <div class="fw-bold text-dark fs-16 mb-1"><?= htmlspecialchars($q['company_name']) ?></div>
                                            <div><span class="fw-semibold text-dark">Contact:</span> <?= htmlspecialchars($q['person_name']) ?></div>
                                            <div><span class="fw-semibold text-dark">Phone:</span> <?= htmlspecialchars($q['mobile']) ?></div>
                                            <div><span class="fw-semibold text-dark">Email:</span> <?= htmlspecialchars($q['email']) ?></div>
                                            <div class="mt-2"><span class="fw-semibold text-dark d-block">Client Address:</span></div>
                                            <div class="text-muted"><?= nl2br(htmlspecialchars($q['meeting_address'])) ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card stretch stretch-full">
                            <div class="card-header">
                                <h5 class="card-title">Package Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-4 pb-3 border-bottom">
                                   <h4 class="fw-bold text-dark mb-1 text-break"><?= htmlspecialchars($q['p_name']) ?></h4>
                                    <div class="mt-2 mb-3">
                                        <span class="badge bg-soft-primary text-primary me-2"><?= htmlspecialchars($q['p_service']) ?></span>
                                        <span class="badge bg-soft-info text-info"><?= htmlspecialchars($q['p_websitetype']) ?></span>
                                    </div>
                                    <div class="full-description text-muted fs-14">
                                        <?= nl2br(htmlspecialchars($q['p_description'])) ?>
                                    </div>
                                    <div class="mt-3 p-2 bg-light rounded d-inline-block">
                                        <span class="text-dark fw-semibold">Base Price: </span>
                                        <span class="text-primary fw-bold">₹<?= number_format($q['p_price'], 2) ?></span>
                                    </div>
                                </div>

                                <h6 class="fw-bold text-dark mb-3">Included Features:</h6>
                                <div class="row g-2">
                                    <?php 
                                    $features = explode("\n", $q['p_feature']);
                                    foreach ($features as $f): 
                                        if(trim($f) == "") continue;
                                    ?>
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-start p-2 border rounded feature-item h-100 shadow-sm">
                                                <i class="feather-check-circle text-success mt-1 me-2"></i>
                                                <span class="fs-13 text-dark"><?= htmlspecialchars(trim($f)) ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty(trim($q['p_terms']))): ?>
                        <div class="card stretch stretch-full border-top border-5 border-danger">
                            <div class="card-header">
                                <h5 class="card-title text-danger">Terms & Conditions</h5>
                            </div>
                            <div class="card-body">
                                <div class="text-muted fs-13 lh-base">
                                    <?php 
                                    $terms = explode("\n", $q['p_terms']);
                                    foreach ($terms as $t): 
                                        if(trim($t) == "") continue;
                                    ?>
                                        <div class="d-flex align-items-start mb-2">
                                            <i class="feather-alert-circle me-2 text-danger mt-1"></i>
                                            <span><?= htmlspecialchars(trim($t)) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-lg-4">
                        <div class="card stretch stretch-full shadow-lg">
                            <div class="card-header bg-primary rounded-top">
                                <h5 class="card-title text-white">Quotation Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Package Price:</span>
                                    <span class="fw-bold">₹<?= number_format($q['p_price'], 2) ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span class="text-muted">Discount Allowed:</span>
                                    <span class="text-danger fw-bold">- ₹<?= number_format($q['discount_amount'], 2) ?></span>
                                </div>

                                <h6 class="fw-bold mt-4 mb-3 border-top pt-3 text-primary">Add-on Services</h6>
                                <div class="fs-13">
                                    <?php
                                    $addons = [
                                        'Hosting Services' => $q['addon_hosting'],
                                        'Server Setup' => $q['addon_server'],
                                        'Domain Registration' => $q['addon_domain'],
                                        'Annual Maintenance' => $q['addon_maintenance'],
                                        'WhatsApp API' => $q['api'],
                                        'Instagram Ads' => $q['ads']
                                    ];
                                    foreach($addons as $label => $val): if($val > 0):
                                    ?>
                                    <div class="d-flex justify-content-between mb-2 border-bottom border-dashed pb-1">
                                        <span class="text-muted"><?= $label ?>:</span>
                                        <span class="text-dark">₹<?= number_format($val, 2) ?></span>
                                    </div>
                                    <?php endif; endforeach; ?>

                                    <div class="d-flex justify-content-between mt-3">
                                        <span class="fw-semibold text-dark">Add-on Total:</span>
                                        <span class="fw-bold text-dark">₹<?= number_format($q['addon_total'], 2) ?></span>
                                    </div>
                                </div>

                                <div class="bg-soft-primary p-4 rounded-3 mt-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span class="text-muted">Tax (<?= $q['gst_percent'] ?>%):</span>
                                        <span class="text-dark">₹<?= number_format($q['gst_amount'], 2) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between border-top border-primary pt-3 mt-3">
                                        <h4 class="fw-bolder text-dark mb-0">Total:</h4>
                                        <h4 class="fw-bolder text-primary mb-0">₹<?= number_format($q['grand_total'], 2) ?></h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <footer class="footer">
            <p class="fs-11 text-muted fw-medium text-uppercase mb-0 copyright">
                <span>Copyright © <script>document.write(new Date().getFullYear());</script> VibeTechLabs</span>
            </p>
        </footer>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/common-init.min.js"></script>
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