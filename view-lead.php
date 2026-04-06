<?php
require 'config.php';
require 'functions.php';
requireLogin();

$lead_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($lead_id <= 0) {
    header("Location: leads.php");
    exit;
}

$stmt = $pdo->prepare("SELECT l.*, u.username as staff_name 
                       FROM leads l 
                       LEFT JOIN users u ON l.assigned_to = u.id 
                       WHERE l.id = ?");
$stmt->execute([$lead_id]);
$lead = $stmt->fetch();

if (!$lead) {
    die("<div class='container mt-5 alert alert-danger shadow-sm'>Lead ID #$lead_id not found in the system.</div>");
}

$status = strtolower($lead['status']);
$badgeClass = 'bg-soft-secondary text-secondary';
if($status == 'pending') $badgeClass = 'bg-soft-warning text-warning';
elseif($status == 'running') $badgeClass = 'bg-soft-info text-info';
elseif($status == 'confirm' || $status == 'completed') $badgeClass = 'bg-soft-success text-success';
elseif($status == 'dead') $badgeClass = 'bg-soft-danger text-danger';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>View Lead | <?= htmlspecialchars($lead['company_name']) ?></title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root { --crm-bg: #f4f7fe; }
        body { background-color: var(--crm-bg); color: #2b3674; font-family: 'Inter', sans-serif; }
        .view-card { background: #fff; border-radius: 20px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.03); }
        .info-label { font-size: 11px; color: #a3aed0; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
        .info-value { font-size: 15px; font-weight: 700; color: #1b2559; margin-bottom: 0; }
        .icon-square { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        
        .bg-soft-warning { background-color: #fff3cd; }
        .bg-soft-info { background-color: #e1f5fe; }
        .bg-soft-success { background-color: #d1e7dd; }
        .bg-soft-danger { background-color: #f8d7da; }
        .bg-soft-primary { background-color: #e9ecef; }
        
        .avatar-text { background-color: #4361ee; color: white !important; }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h4 class="fw-bolder mb-0">Lead Detailed View</h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="leads.php">Leads</a></li>
                            <li class="breadcrumb-item active">#<?= $lead_id ?></li>
                        </ol>
                    </nav>
                </div>
                <div class="d-flex gap-2">
                    <a href="leads.php" class="btn btn-light border rounded-pill px-3 shadow-sm btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back
                    </a>
                    <a href="lead-edit.php?id=<?= $lead['id'] ?>" class="btn btn-primary rounded-pill px-3 shadow-sm btn-sm">
                        <i class="bi bi-pencil-square me-1"></i> Edit
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card view-card p-4 mb-4">
                        <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 mb-4 pb-4 border-bottom">
                            <div class="avatar-text rounded-4 fw-bold fs-2" style="width:70px; height:70px; display:flex; align-items:center; justify-content:center;">
                                <?= strtoupper(substr($lead['company_name'], 0, 1)) ?>
                            </div>
                            <div class="flex-grow-1">
                                <h3 class="fw-bold mb-2"><?= htmlspecialchars($lead['company_name']) ?></h3>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge <?= $badgeClass ?> rounded-pill px-3 py-1"><?= ucfirst($lead['status']) ?></span>
                                    <span class="text-muted small fw-bold"><i class="bi bi-calendar-event me-1"></i> Created: <?= date('d M Y', strtotime($lead['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-sm-6 col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="icon-square bg-soft-primary text-primary me-3"><i class="bi bi-person"></i></div>
                                    <div>
                                        <div class="info-label">Contact Person</div>
                                        <div class="info-value"><?= htmlspecialchars($lead['person_name']) ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-sm-6 col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="icon-square bg-soft-success text-success me-3"><i class="bi bi-phone"></i></div>
                                    <div>
                                        <div class="info-label">Mobile Number</div>
                                        <div class="info-value"><?= htmlspecialchars($lead['mobile']) ?></div>
                                    </div>
                                </div>
                            </div>

                            <?php if(!empty($lead['email'])): ?>
                            <div class="col-sm-6 col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="icon-square bg-soft-info text-info me-3"><i class="bi bi-envelope"></i></div>
                                    <div>
                                        <div class="info-label">Email Address</div>
                                        <div class="info-value text-lowercase"><?= htmlspecialchars($lead['email']) ?></div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if(!empty($lead['followup']) && $lead['followup'] != '0000-00-00 00:00:00'): ?>
                            <div class="col-sm-6 col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="icon-square bg-soft-danger text-danger me-3"><i class="bi bi-calendar-check"></i></div>
                                    <div>
                                        <div class="info-label">Follow-up Date</div>
                                        <div class="info-value"><?= date('d M, Y', strtotime($lead['followup'])) ?></div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if(!empty($lead['meeting_datetime']) && $lead['meeting_datetime'] != '0000-00-00 00:00:00'): ?>
                            <div class="col-sm-6 col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="icon-square bg-soft-warning text-warning me-3"><i class="bi bi-clock"></i></div>
                                    <div>
                                        <div class="info-label">Meeting Scheduled</div>
                                        <div class="info-value"><?= date('d M, Y h:i A', strtotime($lead['meeting_datetime'])) ?></div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="col-sm-6 col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="icon-square bg-soft-primary text-primary me-3"><i class="bi bi-person-vcard"></i></div>
                                    <div>
                                        <div class="info-label">Assigned Staff</div>
                                        <div class="info-value"><?= htmlspecialchars($lead['staff_name'] ?? 'Not Assigned') ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if(!empty($lead['note'])): ?>
                        <div class="mt-5 pt-4 border-top">
                            <div class="info-label"><i class="bi bi-journal-text me-1"></i> Lead Notes</div>
                            <p class="text-dark mt-2 fw-semibold lh-base"><?= nl2br(htmlspecialchars($lead['note'])) ?></p>
                        </div>
                        <?php endif; ?>

                        <?php if(!empty($lead['remarks'])): ?>
                        <div class="mt-4">
                            <div class="info-label"><i class="bi bi-chat-left-dots me-1"></i> Remarks</div>
                            <p class="text-dark mt-2 fw-semibold lh-base"><?= nl2br(htmlspecialchars($lead['remarks'])) ?></p>
                        </div>
                        <?php endif; ?>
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