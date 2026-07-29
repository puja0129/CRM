<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) {
    die("Access denied.");
}

$user_id = $_SESSION['id'];
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = " WHERE 1=1";
$params = [];

if ($role !== 'admin' && $role !== 'manager') {
    $where .= " AND created_by = ?";
    $params[] = $user_id;
}

if ($search) {
    $where .= " AND (company_name LIKE ? OR person_name LIKE ? OR p_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query = "SELECT * FROM quotadetail $where ORDER BY qid DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$quotations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotations List | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .search-card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03); }
        .table-hover tbody tr:hover { background-color: #f8f9fa; }
    </style>
</head>
<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Quotations Directory</h5>
                <a href="leads.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> New Quotation (via Leads)</a>
            </div>

            <div class="search-card shadow-sm mb-4">
                <div class="card-body p-3">
                    <form method="GET" action="quotation-list.php" class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted text-uppercase">Search Quotations</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control" placeholder="Company, Person, or Package..." value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <a href="quotation-list.php" class="btn btn-sm btn-light border w-100">RESET</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase" style="font-size: 11px;">
                            <tr>
                                <th class="ps-4">QID</th>
                                <th>Client Details</th>
                                <th>Package Details</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($quotations)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No quotations found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($quotations as $q): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary">#<?= $q['qid'] ?></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($q['company_name']) ?></div>
                                            <div class="text-muted small"><?= htmlspecialchars($q['person_name']) ?> | <?= $q['mobile'] ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold small text-dark"><?= htmlspecialchars($q['p_name']) ?></div>
                                            <div class="badge bg-soft-primary text-primary" style="font-size: 9px;"><?= htmlspecialchars($q['p_service']) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary">₹<?= number_format($q['grand_total'], 2) ?></div>
                                        </td>
                                        <td class="small text-muted">
                                            <?= date("d M, Y", strtotime($q['created_at'])) ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group btn-group-sm">
                                                <a href="quotation-view.php?qid=<?= $q['qid'] ?>" class="btn btn-light border text-info" title="View"><i class="bi bi-eye-fill"></i></a>
                                                <a href="quotation-pdf.php?qid=<?= $q['qid'] ?>&mode=preview" target="_blank" class="btn btn-light border text-danger" title="PDF"><i class="bi bi-file-pdf-fill"></i></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php include 'footer.php'; ?>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/common-init.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
