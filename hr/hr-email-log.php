<?php
require '../config.php';
require '../functions.php';
requireLogin();

$role = getUserRole();
if ($role !== 'admin' && $role !== 'hr') {
    header('Location: ../dashboard.php');
    exit;
}

// Fetch all logs from email_logs table
$stmt = $pdo->query("
    SELECT el.*, u.username as sender_name 
    FROM email_logs el
    LEFT JOIN users u ON el.sent_by = u.id
    ORDER BY el.sent_at DESC
");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Quick stats
$totalSent = count($logs);
$sentCount = 0;
$failCount = 0;
foreach($logs as $l) {
    if ($l['status'] === 'Sent') $sentCount++;
    else $failCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Email Logs | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png"/>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { --crm-primary: #4361ee; --sidebar-width: 260px; }
        body { background-color: #f4f7fe; font-family: 'Inter', sans-serif; color: #2b3674; }
        .nxl-container { margin-left: 260px; transition: all 0.3s ease; }
        @media (max-width: 991px) { .nxl-container { margin-left: 0 !important; } }
        .page-header-card { background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%); border-radius: 16px; padding: 28px 32px; color: #fff; margin-bottom: 28px; }
        .stat-card { background: #fff; border-radius: 12px; padding: 20px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .log-table-card { background: #fff; border-radius: 16px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.06); overflow: hidden; }
        .status-badge { font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 4px 10px; border-radius: 6px; }
        .status-sent { background: #dcfce7; color: #16a34a; }
        .status-failed { background: #fee2e2; color: #dc2626; }
    </style>
</head>
<body>
<?php include '../sidebar.php'; include '../navbar.php'; ?>
<main class="nxl-container">
    <div class="nxl-content container-fluid py-4">

        <div class="page-header-card">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div style="background:rgba(255,255,255,.15);border-radius:12px;width:52px;height:52px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1">Email Sent Log</h4>
                        <p class="mb-0 opacity-75 small">History of all official HR communications</p>
                    </div>
                </div>
                <a href="hr-email.php" class="btn btn-light fw-bold" style="border-radius:10px;color:#4361ee;">
                    <i class="bi bi-plus-lg me-1"></i> Compose New
                </a>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-soft-primary p-3 rounded-3"><i class="bi bi-envelope-fill text-primary fs-4"></i></div>
                    <div><h4 class="fw-bold mb-0"><?= $totalSent ?></h4><small class="text-muted">Total Communications</h44></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-soft-success p-3 rounded-3"><i class="bi bi-check-circle-fill text-success fs-4"></i></div>
                    <div><h4 class="fw-bold mb-0"><?= $sentCount ?></h4><small class="text-muted">Successfully Sent</h44></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="bg-soft-danger p-3 rounded-3"><i class="bi bi-exclamation-triangle-fill text-danger fs-4"></i></div>
                    <div><h4 class="fw-bold mb-0"><?= $failCount ?></h4><small class="text-muted">Delivery Failures</h44></div>
                </div>
            </div>
        </div>

        <div class="log-table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Recipient</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Date & Time</th>
                            <th class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">No email logs found.</td></tr>
                        <?php else: ?>
                            <?php foreach($logs as $log): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($log['to_name']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($log['to_email']) ?></div>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width:250px;"><?= htmlspecialchars($log['subject']) ?></div>
                                        <small class="text-muted">By: <?= htmlspecialchars($log['sender_name'] ?? 'System') ?></small>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($log['status']) ?>">
                                            <?= $log['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?= date('d M Y', strtotime($log['sent_at'])) ?></div>
                                        <small class="text-muted"><?= date('h:i A', strtotime($log['sent_at'])) ?></small>
                                    </td>
                                    <td class="text-end pe-4">
                                        <button class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#viewModal<?= $log['id'] ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        
                                        <!-- View Modal -->
                                        <div class="modal fade" id="viewModal<?= $log['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg text-start">
                                                <div class="modal-content border-0 shadow-lg">
                                                    <div class="modal-header border-0 bg-light">
                                                        <h6 class="modal-title fw-bold">Email Details</h6>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <label class="small fw-bold text-muted text-uppercase">Subject</label>
                                                            <div class="h5 fw-bold"><?= htmlspecialchars($log['subject']) ?></div>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="small fw-bold text-muted text-uppercase">To</label>
                                                            <div><?= htmlspecialchars($log['to_name']) ?> &lt;<?= htmlspecialchars($log['to_email']) ?>&gt;</div>
                                                        </div>
                                                        <hr>
                                                        <div class="p-3 bg-light rounded-3" style="white-space:pre-line;line-height:1.6;font-size:14px;"><?= htmlspecialchars($log['body']) ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php include '../footer.php'; ?>
<script src="../assets/vendors/js/vendors.min.js"></script>
</body>
</html>
