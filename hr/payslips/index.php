<?php
require '../../config.php';
require '../../functions.php';
requireLogin();

$role = getUserRole();
if ($role !== 'admin' && $role !== 'hr') {
    header("Location: ../../dashboard.php");
    exit;
}

$stmt = $pdo->query("SELECT u.id, u.username, up.email FROM users u 
                    LEFT JOIN user_profiles up ON u.id = up.user_id 
                    ORDER BY u.username ASC");
$employees = $stmt->fetchAll();

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Slips | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="../../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="../../assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 260px;
            --crm-blue: #4361ee;
            --crm-light: #f8fafc;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--crm-light);
            color: #1e293b;
        }

        .nxl-container {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            padding-bottom: 50px;
            transition: 0.3s;
        }

        .glass-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.03);
            padding: 25px;
            margin-bottom: 25px;
        }

        .btn-primary-3d {
            background: var(--crm-blue);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 700;
            box-shadow: 0 8px 15px rgba(67, 97, 238, 0.2);
            transition: 0.3s;
        }

        .btn-primary-3d:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 20px rgba(67, 97, 238, 0.3);
            color: #fff;
        }

        .employee-table thead th {
            background: #f8fafc;
            text-transform: uppercase;
            font-size: 11px;
            font-weight: 800;
            color: #64748b;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #f1f5f9;
            padding: 15px 20px;
        }

        .employee-table td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .fw-800 {
            font-weight: 800;
        }

        .text-dark-blue {
            color: #0f172a;
        }

        @media (max-width: 991px) {
            .nxl-container {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>
    <?php $path_prefix = "../../";
    include '../../sidebar.php';
    include '../../navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="fw-800 text-dark-blue mb-0">Employee Pay Slips</h3>
                    <p class="text-muted small mb-0">Generate or browse monthly salary slips for staff</p>
                </div>
                <a href="view.php" class="btn btn-primary-3d">
                    <i class="bi bi-clock-history me-2"></i> View History
                </a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
                    <i class="bi bi-check-circle-fill me-2"></i> Pay slip generated successfully.
                </div>
            <?php endif; ?>

            <div class="glass-card">
                <div class="table-responsive">
                    <table class="table employee-table mb-0">
                        <thead>
                            <tr>
                                <th>Employee Details</th>

                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar me-3 bg-soft-primary text-primary rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                                style="width: 40px; height: 40px;">
                                                <?= strtoupper(substr($emp['username'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-800 text-dark-blue">
                                                    <?= htmlspecialchars($emp['username'] ?? '') ?>
                                                </div>
                                                <div class="small text-muted">ID: <?= $emp['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="text-end">
                                        <div class="d-flex gap-2 justify-content-end">
                                            <a href="create.php?id=<?= $emp['id'] ?>"
                                                class="btn btn-sm btn-outline-primary rounded-3 px-3">
                                                Generate
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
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