<?php
ob_start();
require 'config.php';
require 'functions.php';
requireLogin();

$role = strtolower(getUserRole());
if ($role !== 'admin' && $role !== 'tm' && $role !== 'manager') {
    header('Location: dashboard.php');
    exit;
}

$current_page = 'user-index.php'; // Used by sidebar

// Handle AJAX actions for approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');
    
    $uid = (int) $_POST['user_id'];
    $act = $_POST['action'];

    if ($act === 'approve') {
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$uid]);
        echo json_encode(['success' => true, 'msg' => 'User approved']);
    } elseif ($act === 'reject') {
        $pdo->prepare("UPDATE users SET status = 'deactive' WHERE id = ?")->execute([$uid]);
        echo json_encode(['success' => true, 'msg' => 'User deactivated']);
    } elseif ($act === 'set_pending') {
        $pdo->prepare("UPDATE users SET status = 'pending' WHERE id = ?")->execute([$uid]);
        echo json_encode(['success' => true, 'msg' => 'User set to pending']);
    }
    exit;
}

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_tab = isset($_GET['tab']) && in_array($_GET['tab'], ['pending', 'active', 'deactive']) ? $_GET['tab'] : 'active';
$role_filter = isset($_GET['role_filter']) ? sanitize($_GET['role_filter']) : '';

$where = " WHERE 1=1 ";
$params = [];

if ($status_tab === 'pending') {
    $where .= " AND u.status = 'pending' ";
} elseif ($status_tab === 'deactive') {
    $where .= " AND u.status = 'deactive' ";
} else {
    $where .= " AND u.status = 'active' ";
}

if ($role === 'tm') {
    $where .= " AND u.role = 'tech' ";
} elseif ($role_filter !== '' && $role === 'admin') {
    $where .= " AND u.role = ? ";
    $params[] = $role_filter;
}

if ($search !== '') {
    $where .= " AND (u.username LIKE ? OR up.full_name LIKE ? OR up.email LIKE ?) ";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Pagination
$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], [10, 25, 50, 100]) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$count_sql = "SELECT COUNT(*) FROM users u LEFT JOIN user_profiles up ON u.id = up.user_id $where";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query = "SELECT u.*, up.full_name, up.email, up.phone 
          FROM users u 
          LEFT JOIN user_profiles up ON u.id = up.user_id 
          $where 
          ORDER BY u.id DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Counts for tabs
$pendingCount = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$activeCount = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$deactiveCount = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'deactive'")->fetchColumn();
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
        .nav-tabs-custom { border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; }
        .nav-tabs-custom .nav-link { border: none; color: #64748b; font-weight: 600; padding: 12px 20px; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.3s ease; }
        .nav-tabs-custom .nav-link:hover { color: #0f172a; }
        .nav-tabs-custom .nav-link.active { color: #4361ee; border-bottom: 2px solid #4361ee; background: transparent; }
        .user-avatar { width: 45px; height: 45px; border-radius: 12px; object-fit: cover; background: #f1f5f9; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #64748b; }
        .action-btn { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; color: #64748b; transition: 0.2s; text-decoration: none; }
        .action-btn:hover { background: #f8fafc; color: #0f172a; }
        .action-approve { color: #10b981; border-color: #d1fae5; background: #ecfdf5; }
        .action-approve:hover { background: #d1fae5; color: #059669; }
        .action-reject { color: #ef4444; border-color: #fee2e2; background: #fef2f2; }
        .action-reject:hover { background: #fee2e2; color: #dc2626; }
        .status-dropdown {
            appearance: none;
            -webkit-appearance: none;
            text-align: center;
            padding: 4px 12px;
            border-radius: 50px;
            font-weight: 800;
            cursor: pointer;
            border: 1px solid transparent;
            font-size: 11px;
            min-width: 100px;
        }
        .bg-pending {
            background-color: #fffbeb !important;
            color: #f59e0b !important;
            border: 1px solid #f59e0b !important;
        }
        .bg-completed {
            background-color: #ecfdf5 !important;
            color: #10b981 !important;
            border: 1px solid #10b981 !important;
        }
        .bg-dead {
            background-color: #fef2f2 !important;
            color: #ef4444 !important;
            border: 1px solid #ef4444 !important;
        }
        .table-responsive {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch;
        }
        .table th, .table td {
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title">
                        <h5 class="m-b-10">User Management</h5>
                    </div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item">Users</li>
                    </ul>
                </div>
                <div class="page-header-right ms-auto">
                    <?php if ($role === 'admin'): ?>
                        <a href="user-edit.php?id=new" class="btn btn-primary d-flex align-items-center gap-2">
                            <i class="bi bi-plus-lg"></i> Add New User
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="main-content">
                <?php if (isset($_SESSION['flash'])): ?>
                    <div class="alert alert-<?= $_SESSION['flash']['type'] ?> alert-dismissible fade show" role="alert">
                        <strong><?= $_SESSION['flash']['title'] ?>:</strong> <?= $_SESSION['flash']['message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['flash']); ?>
                <?php endif; ?>

                <ul class="nav nav-tabs nav-tabs-custom" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link <?= $status_tab === 'active' ? 'active' : '' ?>" href="?tab=active">
                            Active Users 
                            <span class="badge bg-light text-dark ms-2 border" id="active-count-badge"><?= $activeCount ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $status_tab === 'pending' ? 'active' : '' ?>" href="?tab=pending">
                            Pending Approvals 
                            <span class="badge bg-warning text-dark ms-2 border" id="pending-count-badge" style="<?= ($pendingCount > 0) ? '' : 'display: none;' ?>"><?= $pendingCount ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $status_tab === 'deactive' ? 'active' : '' ?>" href="?tab=deactive">
                            Deactive Users 
                            <span class="badge bg-danger ms-2" id="deactive-count-badge" style="<?= ($deactiveCount > 0) ? '' : 'display: none;' ?>"><?= $deactiveCount ?></span>
                        </a>
                    </li>
                </ul>

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom-0 p-4 d-flex justify-content-between align-items-center">
                        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                            <input type="hidden" name="tab" value="<?= $status_tab ?>">
                            <div class="input-group" style="width: 250px; max-width: 100%;">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control bg-light border-0" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
                            </div>
                            <?php if ($role === 'admin'): ?>
                                <select name="role_filter" class="form-select bg-light border-0" style="width: 130px;" onchange="this.form.submit()">
                                    <option value="">All Roles</option>
                                    <option value="admin" <?= $role_filter == 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="manager" <?= $role_filter == 'manager' ? 'selected' : '' ?>>Manager</option>
                                    <option value="hr" <?= $role_filter == 'hr' ? 'selected' : '' ?>>HR</option>
                                    <option value="sales" <?= $role_filter == 'sales' ? 'selected' : '' ?>>Sales</option>
                                    <option value="tech" <?= $role_filter == 'tech' ? 'selected' : '' ?>>Tech</option>
                                </select>
                            <?php endif; ?>
                            <select name="limit" class="form-select bg-light border-0" style="width: 90px;" onchange="this.form.submit()" title="Show entries">
                                <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                                <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
                                <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
                            </select>
                        </form>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-muted" style="font-size: 12px; text-transform: uppercase;">
                                <tr>
                                    <th class="px-4 border-0">User</th>
                                    <th class="border-0">Role</th>
                                    <th class="border-0">Status</th>
                                    <th class="border-0 text-end px-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                                            No users found.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u): 
                                        $safeName = htmlspecialchars($u['username']);
                                        $fullName = !empty($u['full_name']) ? htmlspecialchars($u['full_name']) : $safeName;
                                    ?>
                                        <tr id="user-row-<?= $u['id'] ?>">
                                            <td class="px-4">
                                                <div class="d-flex align-items-center gap-3">
                                                    <?php if (!empty($u['avatar'])): ?>
                                                        <div class="user-avatar" style="background-image: url('<?= htmlspecialchars($u['avatar']) ?>');"></div>
                                                    <?php else: ?>
                                                        <div class="user-avatar text-uppercase"><?= substr($fullName, 0, 1) ?></div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <a href="user-view.php?id=<?= $u['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                            <?= $fullName ?>
                                                        </a>
                                                        <?php if(!empty($u['full_name'])): ?>
                                                            <div class="text-muted" style="font-size:12px;">@<?= $safeName ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-secondary border">
                                                    <?= strtoupper($u['role']) ?>
                                                </span>
                                            </td>
                                            <td class="status-cell">
                                                <select class="status-dropdown change-user-status <?= ($u['status'] === 'active' ? 'bg-completed' : ($u['status'] === 'pending' ? 'bg-pending' : 'bg-dead')) ?>" data-id="<?= $u['id'] ?>">
                                                    <option value="pending" <?= $u['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                    <option value="deactive" <?= $u['status'] === 'deactive' ? 'selected' : '' ?>>Deactive</option>
                                                </select>
                                            </td>
                                            <td class="text-end px-4 actions-cell">
                                                <a href="user-view.php?id=<?= $u['id'] ?>" class="action-btn text-primary" title="View Profile">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="user-edit.php?id=<?= $u['id'] ?>" class="action-btn text-success ms-1" title="Edit User">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($u['id'] !== $_SESSION['id']): ?>
                                                    <a href="#" class="action-btn text-danger ms-1" title="Delete User" onclick="confirmDelete(<?= $u['id'] ?>, '<?= addslashes($fullName) ?>')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
        <?php include 'footer.php'; ?>
    </main>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.min.js"></script>
    <script>
    function confirmDelete(userId, userName) {
        if (!confirm('Are you sure you want to delete user "' + userName + '"?')) return;
        window.location.href = 'user-delete.php?id=' + userId;
    }
    document.querySelectorAll('.change-user-status').forEach(select => {
        // Track the current value so we can revert on error
        select.dataset.previous = select.value;
        
        select.addEventListener('change', function() {
            const selectEl = this;
            const userId = selectEl.getAttribute('data-id');
            const newStatus = selectEl.value;
            const previousStatus = selectEl.dataset.previous;
            
            let action = 'set_pending';
            if (newStatus === 'active') action = 'approve';
            if (newStatus === 'deactive') action = 'reject';
            
            // Fire the status change request instantly!
            fetch('user-index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=${action}&user_id=${userId}`
            })
            .then(r => r.text())
            .then(text => {
                try {
                    let cleanedText = text.trim();
                    const firstBrace = cleanedText.indexOf('{');
                    const lastBrace = cleanedText.lastIndexOf('}');
                    if (firstBrace !== -1 && lastBrace !== -1) {
                        cleanedText = cleanedText.substring(firstBrace, lastBrace + 1);
                    }
                    const data = JSON.parse(cleanedText);
                    if (data.success) {
                        // Display beautiful toast notification instantly
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Updated',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500
                        });

                        // Update tracked previous state
                        selectEl.dataset.previous = newStatus;
                        
                        // Dynamically update dropdown background classes
                        selectEl.classList.remove('bg-completed', 'bg-pending', 'bg-dead');
                        if (newStatus === 'active') selectEl.classList.add('bg-completed');
                        else if (newStatus === 'pending') selectEl.classList.add('bg-pending');
                        else selectEl.classList.add('bg-dead');

                        // AJAX Real-time UI Update: slide row out if it no longer belongs in the current tab category
                        const currentTab = new URLSearchParams(window.location.search).get('tab') || 'active';
                        if ((currentTab === 'pending' && newStatus !== 'pending') || 
                            (currentTab === 'active' && newStatus !== 'active') ||
                            (currentTab === 'deactive' && newStatus !== 'deactive')) {
                            const row = document.getElementById(`user-row-${userId}`);
                            if (row) {
                                row.style.transition = 'all 0.5s ease';
                                row.style.opacity = '0';
                                row.style.transform = 'translateX(50px)';
                                setTimeout(() => {
                                    row.remove();
                                    
                                    // Refresh count badges using lightweight fetch
                                    fetch(window.location.href)
                                    .then(r => r.text())
                                    .then(html => {
                                        const parser = new DOMParser();
                                        const doc = parser.parseFromString(html, 'text/html');
                                        
                                        const newPending = doc.getElementById('pending-count-badge');
                                        const pendingBadge = document.getElementById('pending-count-badge');
                                        if (newPending && pendingBadge) {
                                            pendingBadge.innerText = newPending.innerText;
                                            pendingBadge.style.display = newPending.style.display;
                                        }
                                        
                                        const newActive = doc.getElementById('active-count-badge');
                                        const activeBadge = document.getElementById('active-count-badge');
                                        if (newActive && activeBadge) {
                                            activeBadge.innerText = newActive.innerText;
                                            activeBadge.style.display = newActive.style.display;
                                        }
                                        
                                        const newDeactive = doc.getElementById('deactive-count-badge');
                                        const deactiveBadge = document.getElementById('deactive-count-badge');
                                        if (newDeactive && deactiveBadge) {
                                            deactiveBadge.innerText = newDeactive.innerText;
                                            deactiveBadge.style.display = newDeactive.style.display;
                                        }
                                    });

                                    // If table is empty, show empty state placeholder
                                    const tbody = document.querySelector('table tbody');
                                    if (tbody && tbody.querySelectorAll('tr').length === 0) {
                                        tbody.innerHTML = `
                                            <tr>
                                                <td colspan="4" class="text-center py-5 text-muted">
                                                    <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                                                    No users found.
                                                </td>
                                            </tr>
                                                `;
                                    }
                                }, 500);
                            }
                        }
                    } else {
                        Swal.fire('Error', data.msg || 'Failed to update status', 'error');
                        selectEl.value = previousStatus;
                    }
                } catch(e) {
                    console.error('AJAX Parse Error:', e, text);
                    Swal.fire('Error', 'Invalid response from server.', 'error');
                    selectEl.value = previousStatus;
                }
            })
            .catch(err => {
                console.error('Fetch Error:', err);
                Swal.fire('Error', 'Network error or server unavailable.', 'error');
                selectEl.value = previousStatus;
            });
        });
    });
    </script>
</body>
</html>
