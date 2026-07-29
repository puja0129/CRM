<?php
require '../../config.php';
require '../../functions.php';
requireLogin();

$role = getUserRole();
if ($role !== 'admin' && $role !== 'hr') {
    header("Location: ../../dashboard.php");
    exit;
}

$search = $_GET['search'] ?? '';

$query = "SELECT ps.*, u.username, up.email FROM payslips ps 
          JOIN users u ON ps.user_id = u.id 
          LEFT JOIN user_profiles up ON u.id = up.user_id
          WHERE u.username LIKE ? OR ps.pay_period LIKE ? 
          ORDER BY ps.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute(['%' . $search . '%', '%' . $search . '%']);
$payslips = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip History | VTL CRM</title>
    <link rel="stylesheet" type="text/css" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../../assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root { --sidebar-width: 260px; --crm-blue: #4361ee; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; }
        .nxl-container { margin-left: var(--sidebar-width); min-height: 100vh; }
        .glass-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); overflow: hidden; }
        .table thead th { background: #f8fafc; text-transform: uppercase; font-size: 11px; font-weight: 800; letter-spacing: 0.5px; color: #64748b; padding: 15px 20px; }
        .table tbody td { padding: 15px 20px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        .btn-download { background: #eff6ff; color: var(--crm-blue); border: none; border-radius: 10px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
        .btn-download:hover { background: var(--crm-blue); color: #fff; }
        @media (max-width: 991px) { .nxl-container { margin-left: 0; } }
    </style>
</head>
<body>
    <?php $path_prefix = "../../"; include '../../sidebar.php'; include '../../navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="fw-800 text-dark-blue mb-0">Payslip History</h3>
                    <p class="text-muted small mb-0">Browse and download previously generated salary slips</p>
                </div>
                <a href="index.php" class="btn btn-primary rounded-3 px-3">
                    <i class="bi bi-plus-lg me-1"></i> Generate New
                </a>
            </div>

            <div class="glass-card mb-4 p-3">
                <form action="" method="GET" class="row g-2">
                    <div class="col-md-10">
                        <input type="text" name="search" class="form-control border-0 bg-light rounded-3 p-2 px-3" placeholder="Search by Employee or Month (e.g. 2026-01)..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-3">Search</button>
                    </div>
                </form>
            </div>

            <div class="glass-card">
                <div class="table-responsive">
                    <table class="table table-borderless mb-0">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Period</th>
                                <th>Net Amount</th>
                                <th>Generated At</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payslips)): ?>
                                <tr><td colspan="5" class="text-center py-5 text-muted">No records found.</td></tr>
                            <?php else: ?>
                                <?php foreach($payslips as $ps): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($ps['username'] ?? '') ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($ps['email'] ?? '') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border rounded-pill px-3">
                                            <?= date('F Y', strtotime($ps['pay_period'] . '-01')) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-800 text-primary">₹ <?= number_format($ps['net_amount'], 2) ?></div>
                                    </td>
                                    <td class="small text-muted">
                                        <?= date('d M Y, H:i', strtotime($ps['created_at'])) ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="generate_modern.php?psid=<?= $ps['id'] ?>&preview=1" target="_blank" class="btn-download" title="Preview Payslip" style="background: #f0fdf4; color: #16a34a;">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="generate_modern.php?psid=<?= $ps['id'] ?>" target="_blank" class="btn-download" title="Download Modern PDF">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php include '../../footer.php'; ?>
    </main>

    <script src="../../assets/vendors/js/vendors.min.js"></script>
    <script src="../../assets/js/common-init.min.js"></script>
</body>
</html>
