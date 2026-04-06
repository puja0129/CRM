<?php
require 'config.php';
require 'functions.php';
requireLogin();

if (strtolower(getUserRole()) !== 'admin') {
    header('Location: dashboard');
    exit;
}

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role_filter = isset($_GET['role_filter']) ? sanitize($_GET['role_filter']) : '';

$where = " WHERE 1=1";
$params = [];
if ($search !== '') {
    $where .= " AND username LIKE ?";
    $params[] = "%$search%";
}
if ($role_filter !== '') {
    $where .= " AND role = ?";
    $params[] = $role_filter;
}

$limit = 15;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query = "SELECT * FROM users $where ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

$stats = $pdo->query("SELECT role, COUNT(*) as cnt FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalUsers = array_sum($stats);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

        .stat-card {
            border: none;
            border-radius: 15px;
            background: #fff;
            padding: 1.25rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: 0.2s;
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .role-admin {
            background: #eef2ff;
            color: #4361ee;
            border: 1px solid #c7d3ff;
        }

        .role-sales {
            background: #ecfdf5;
            color: #10b981;
            border: 1px solid #a7f3d0;
        }

        .role-hr {
            background: #fdf4ff;
            color: #a21caf;
            border: 1px solid #e9d5ff;
        }

        .role-tech {
            background: #fff7ed;
            color: #ea580c;
            border: 1px solid #fed7aa;
        }

        .avatar-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #fff;
            transition: 0.2s;
        }

        .action-btn:hover {
            transform: scale(1.1);
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php';
    include 'navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold mb-0"><i class="bi bi-people-fill me-2 text-primary"></i>User Management</h5>
                    <p class="text-muted small mb-0 mt-1">Manage system users and access roles</p>
                </div>
                <a href="user-add.php" class="btn btn-sm btn-primary"><i class="bi bi-person-plus-fill me-1"></i> Add User</a>
            </div>

            <!-- Stats Row -->
            <div class="row g-3 mb-4">
                <?php
                $statItems = [
                    ['Total', $totalUsers, 'bi-people-fill', '#eef2ff', '#4361ee'],
                    ['Admins', $stats['admin'] ?? 0, 'bi-shield-fill-check', '#fdf4ff', '#a21caf'],
                    ['Sales', $stats['sales'] ?? 0, 'bi-graph-up-arrow', '#ecfdf5', '#10b981'],
                    ['HR', $stats['hr'] ?? 0, 'bi-person-badge-fill', '#fff7ed', '#ea580c'],
                    ['Tech', $stats['tech'] ?? 0, 'bi-cpu-fill', '#eff6ff', '#3b82f6'],
                ];
                foreach ($statItems as $s): 
                    $roleKey = strtolower($s[0]) === 'total' ? '' : strtolower($s[0]);
                ?>
                    <div class="col-6 col-md-4 col-lg">
                        <div class="stat-card" onclick="setRoleFilter('<?= $roleKey ?>')" style="cursor:pointer;">
                            <div class="stat-icon" style="background:<?= $s[3]; ?>; color:<?= $s[4]; ?>;"><i
                                     class="bi <?= $s[2]; ?>"></i></div>
                            <div>
                                <div class="fw-bold fs-5"><?= number_format($s[1]); ?></div>
                                <div class="text-muted small fw-bold text-uppercase"><?= $s[0]; ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Search and Filter Bar -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" action="users.php" id="filterForm" class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-muted text-uppercase">Search User</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control border-start-0" placeholder="Username..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted text-uppercase">Role</label>
                            <select name="role_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All Roles</option>
                                <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Admin</option>
                                <option value="sales" <?= $role_filter == 'sales' ? 'selected' : '' ?>>Sales</option>
                                <option value="hr" <?= $role_filter == 'hr' ? 'selected' : '' ?>>HR</option>
                                <option value="tech" <?= $role_filter == 'tech' ? 'selected' : '' ?>>Tech</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Apply Filter</button>
                            <a href="users.php" class="btn btn-sm btn-light border">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <?php
            $flash = getFlash();
            if ($flash): ?>
                <script>
                    Swal.fire({
                        icon: '<?= $flash['type'] ?>',
                        title: <?= json_encode($flash['msg']) ?>,
                        text: <?= json_encode($flash['detail']) ?>,
                        timer: 3500,
                        showConfirmButton: true,
                        timerProgressBar: true
                    });
                </script>
            <?php endif; ?>

            <!-- Users Table -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">User</th>
                                <th>Role</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $colors = ['#4361ee', '#10b981', '#a21caf', '#ea580c', '#3b82f6'];
                            foreach ($users as $u):
                                $color = $colors[$u['id'] % count($colors)];
                                $initial = strtoupper(substr($u['username'] ?? 'U', 0, 1));
                                $roleClass = 'role-' . strtolower($u['role'] ?? 'sales');
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar-circle"
                                                style="background:<?= $color ?>20; color:<?= $color ?>;"><?= $initial ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($u['username']) ?></div>
                                                <div class="text-muted" style="font-size:11px;"><?= $u['id'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span
                                            class="role-badge <?= $roleClass ?>"><?= ucfirst(htmlspecialchars($u['role'])) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <a href="user-edit.php?id=<?= $u['id'] ?>" class="action-btn text-success"
                                                title="Edit"><i class="bi bi-pencil-fill"></i></a>
                                            <?php if ($u['id'] != (int) $_SESSION['id']): ?>
                                                <button
                                                    onclick="confirmDelete(<?= $u['id'] ?>, '<?= addslashes(htmlspecialchars($u['username'])) ?>')"
                                                    class="action-btn text-danger" title="Delete"><i
                                                        class="bi bi-trash-fill"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Delete ' + name + '?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, Delete'
            }).then((result) => {
                if (result.isConfirmed) window.location.href = 'user-delete.php?id=' + id;
            });
        }

        function setRoleFilter(role) {
            const select = document.querySelector('select[name="role_filter"]');
            select.value = role;
            document.getElementById('filterForm').submit();
        }
    </script>
</body>

</html>