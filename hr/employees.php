<?php
require '../config.php';
require '../functions.php';
require 'db_check.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['hr', 'admin'])) {
    header("Location: ../dashboard.php");
    exit();
}

// Fetch all employees (users)
$stmt = $pdo->query("SELECT id, username, role, status, created_at FROM users ORDER BY username ASC");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalEmployees = count($employees);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Employee Management | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .nxl-container {
            margin-left: 260px;
            transition: all 0.3s ease;
            min-height: 100vh;
            background: #f4f7fe;
        }

        @media (max-width: 991px) {
            .nxl-container {
                margin-left: 0 !important;
            }
        }

        .employee-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .avatar-circle {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
        }
    </style>
    <title>Employees | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
</head>

<body>
    <?php include '../sidebar.php';
    include '../navbar.php'; ?>

    <main class="nxl-container p-4">
        <div class="nxl-content">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h4 class="fw-bold text-dark mb-0">Employee Directory</h4>
                    <p class="text-muted fs-12 mb-0">Manage and view all registered employees</p>
                </div>
                <div class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill">
                    <i class="bi bi-people me-1"></i> <?= $totalEmployees ?> Total
                </div>
            </div>

            <div class="card employee-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Employee</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined Date</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($employees as $emp):
                                    $colors = ['#4361ee', '#10b981', '#a21caf', '#ea580c', '#3b82f6'];
                                    $color = $colors[$emp['id'] % count($colors)];
                                    $initial = strtoupper(substr($emp['username'], 0, 1));
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="avatar-circle" style="background: <?= $color ?>;">
                                                    <?= $initial ?></div>
                                                <div>
                                                    <div class="fw-bold text-dark fs-13">
                                                        <?= htmlspecialchars($emp['username']) ?></div>
                                                    <div class="text-muted fs-11">Emp ID: <?= $emp['id'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span
                                                class="badge bg-light text-primary border border-primary-subtle px-2 py-1 fs-10 text-uppercase">
                                                <?= str_replace('_', ' ', $emp['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($emp['status'] === 'active'): ?>
                                                <span class="badge"
                                                    style="font-size:10px; background:#e0f2fe; color:#0369a1; border:none; padding: 4px 10px; border-radius: 4px; font-weight:600; display:inline-flex; align-items:center; gap:4px;">
                                                    <i class="bi bi-check-circle-fill" style="font-size:11px;"></i> Approved
                                                </span>
                                            <?php elseif ($emp['status'] === 'deactive' || $emp['status'] === 'inactive'): ?>
                                                <span class="badge"
                                                    style="font-size:10px; background:#fef2f2; color:#dc2626; border:none; padding: 4px 10px; border-radius: 4px; font-weight:600; display:inline-flex; align-items:center; gap:4px;">
                                                    <i class="bi bi-x-circle-fill" style="font-size:11px;"></i> Deactivated
                                                </span>
                                            <?php else: ?>
                                                <span class="badge"
                                                    style="font-size:10px; background:#fff7ed; color:#c2410c; border:none; padding: 4px 10px; border-radius: 4px; font-weight:600; display:inline-flex; align-items:center; gap:4px;">
                                                    <i class="bi bi-hourglass-split" style="font-size:11px;"></i> Pending
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted fs-12">
                                            <?= date('M d, Y', strtotime($emp['created_at'])) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="../user-edit.php?id=<?= $emp['id'] ?>"
                                                class="btn btn-sm btn-light border text-primary" title="Edit Employee">
                                                <i class="bi bi-pencil fs-12"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php include '../footer.php'; ?>

    <script src="../assets/vendors/js/vendors.min.js"></script>
</body>

</html>