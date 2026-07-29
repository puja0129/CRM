<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
$userId = $_SESSION['id'];

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// --- DEFAULT TO TODAY FIX ---
$today_date = date('Y-m-d');
$date_from = isset($_GET['date_from']) && !empty($_GET['date_from']) ? $_GET['date_from'] : $today_date;
$date_to = isset($_GET['date_to']) && !empty($_GET['date_to']) ? $_GET['date_to'] : $today_date;
// ----------------------------

$type_filter = isset($_GET['task_type']) ? $_GET['task_type'] : '';
$assigned_filter = isset($_GET['assigned_user']) ? $_GET['assigned_user'] : '';

// Fetch users for assigned user filter dropdown
if ($role === 'admin' || $role === 'manager') {
    $usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username ASC");
} elseif ($role === 'tm') {
    $usersStmt = $pdo->query("SELECT id, username FROM users WHERE role = 'tech' OR id = " . (int) $userId . " ORDER BY username ASC");
} else {
    $usersStmt = $pdo->query("SELECT id, username FROM users WHERE id = " . (int) $userId);
}
$usersList = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * 1. Pagination Setup
 */
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $limit;

/**
 * 2. Regular Tasks Query
 */
$sql1 = "SELECT t.id, t.task_title, t.task_date, t.status, 
                a.username AS assigned_to_name, 
                t.file_name, 
                CAST('regular' AS CHAR) COLLATE utf8mb4_unicode_ci as task_type, 
                t.created_at,
                t.description as task_description,
                CAST('' AS CHAR) COLLATE utf8mb4_unicode_ci as completed_subtasks
         FROM tasks t
         LEFT JOIN users a ON t.assigned_to = a.id";

$where1 = [];
$params1 = [];

if ($role !== 'admin' && $role !== 'tm' && $role !== 'manager') {
    $where1[] = "(t.created_by = ? OR t.assigned_to = ?)";
    $params1[] = $userId;
    $params1[] = $userId;
} elseif ($role === 'tm') {
    if (!empty($assigned_filter)) {
        $where1[] = "t.assigned_to = ?";
        $params1[] = $assigned_filter;
    } else {
        $where1[] = "(t.created_by = ? OR t.assigned_to = ? OR t.assigned_to IN (SELECT id FROM users WHERE role = 'tech'))";
        $params1[] = $userId;
        $params1[] = $userId;
    }
} elseif (!empty($assigned_filter)) {
    $where1[] = "t.assigned_to = ?";
    $params1[] = $assigned_filter;
}

if ($status_filter) {
    $where1[] = "LOWER(t.status) = LOWER(?)";
    $params1[] = $status_filter;
}
if ($search_query !== '') {
    $where1[] = "(t.task_title LIKE ? OR t.description LIKE ?)";
    $params1[] = "%$search_query%";
    $params1[] = "%$search_query%";
}
if ($date_from) {
    $where1[] = "DATE(t.task_date) >= ?";
    $params1[] = $date_from;
}
if ($date_to) {
    $where1[] = "DATE(t.task_date) <= ?";
    $params1[] = $date_to;
}
if ($type_filter === 'automation') {
    $where1[] = "1=0";
}

if (!empty($where1)) {
    $sql1 .= " WHERE " . implode(" AND ", $where1);
    $sql1 .= " AND (t.file_name IS NULL OR t.file_name NOT LIKE 'AUTO\\_TID\\_%')";
} else {
    $sql1 .= " WHERE (t.file_name IS NULL OR t.file_name NOT LIKE 'AUTO\\_TID\\_%')";
}

/**
 * 3. Automation Tasks Query 
 */
$sql2 = "SELECT tm.tid as id, tm.name as task_title, ? as task_date, 
                IFNULL(td.status, CAST('Not started' AS CHAR) COLLATE utf8mb4_unicode_ci) as status,
                u.username AS assigned_to_name, 
                CAST('' AS CHAR) COLLATE utf8mb4_unicode_ci as file_name, 
                CAST('automation' AS CHAR) COLLATE utf8mb4_unicode_ci as task_type, 
                ? as created_at,
                tm.description as task_description,
                CAST(td.completed_subtasks AS CHAR) COLLATE utf8mb4_unicode_ci as completed_subtasks
         FROM task_master tm
         LEFT JOIN users u ON tm.sid = u.id
         LEFT JOIN (
             SELECT tid, sid, status, completed_subtasks
             FROM task_daily
             WHERE completed_date = ?
         ) td ON tm.tid = td.tid AND td.sid = tm.sid";

$where2 = ["tm.active = 1"];
$params2 = [$date_from, $date_from, $date_from];

if ($role !== 'admin' && $role !== 'tm' && $role !== 'manager') {
    $where2[] = "tm.sid = ?";
    $params2[] = $userId;
} elseif ($role === 'tm') {
    if (!empty($assigned_filter)) {
        $where2[] = "tm.sid = ?";
        $params2[] = $assigned_filter;
    } else {
        $where2[] = "(tm.sid = ? OR tm.sid IN (SELECT id FROM users WHERE role = 'tech'))";
        $params2[] = $userId;
    }
} elseif (!empty($assigned_filter)) {
    $where2[] = "tm.sid = ?";
    $params2[] = $assigned_filter;
}

if ($status_filter) {
    if (strtolower($status_filter) == 'done')
        $where2[] = "td.status = 'Done'";
    else if (strtolower($status_filter) == 'not started')
        $where2[] = "td.tid IS NULL";
    else
        $where2[] = "1=0";
}
if ($search_query !== '') {
    $where2[] = "(tm.name LIKE ? OR tm.description LIKE ?)";
    $params2[] = "%$search_query%";
    $params2[] = "%$search_query%";
}

if ($date_from !== $date_to) {
    $where2[] = "1=0";
}
if ($type_filter === 'regular') {
    $where2[] = "1=0";
}

if (!empty($where2)) {
    $sql2 .= " WHERE " . implode(" AND ", $where2);
}

/**
 * 4. Fetch Regular Tasks
 */
$countSql = "SELECT COUNT(*) FROM tasks t LEFT JOIN users a ON t.assigned_to = a.id";
if (!empty($where1)) {
    $countSql .= " WHERE " . implode(" AND ", $where1) . " AND (t.file_name IS NULL OR t.file_name NOT LIKE 'AUTO\\_TID\\_%')";
} else {
    $countSql .= " WHERE (t.file_name IS NULL OR t.file_name NOT LIKE 'AUTO\\_TID\\_%')";
}
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params1);
$totalRegularTasks = (int) $countStmt->fetchColumn();
$totalPages = ceil($totalRegularTasks / $limit);

$stmt1 = $pdo->prepare($sql1 . " ORDER BY t.created_at DESC LIMIT $limit OFFSET $offset");
$stmt1->execute($params1);
$regularTasks = $stmt1->fetchAll(PDO::FETCH_ASSOC);

$regularTaskIds = array_column($regularTasks, 'id');
$allSubtasks = [];
if (!empty($regularTaskIds)) {
    $placeholders = implode(',', array_fill(0, count($regularTaskIds), '?'));
    $subStmt = $pdo->prepare("SELECT id, task_id, title, is_done FROM subtasks WHERE task_id IN ($placeholders)");
    $subStmt->execute($regularTaskIds);
    while ($row = $subStmt->fetch(PDO::FETCH_ASSOC)) {
        $allSubtasks[$row['task_id']][] = $row;
    }
}

/**
 * 5. Fetch Automation Tasks
 */
$stmt2 = $pdo->prepare($sql2 . " ORDER BY tm.name ASC");
$stmt2->execute($params2);
$autoTasks = $stmt2->fetchAll(PDO::FETCH_ASSOC);

function parseAutoSubtaskStates($completed_subtasks)
{
    if (empty($completed_subtasks))
        return [];
    $decoded = json_decode($completed_subtasks, true);
    if (is_array($decoded))
        return $decoded;
    $states = [];
    foreach (explode(',', $completed_subtasks) as $v) {
        $v = trim($v);
        if ($v !== '' && ctype_digit($v))
            $states[$v] = 'done';
    }
    return $states;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tasks Detail View | CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .nxl-content { padding-bottom: 20px; }
        @media (max-width: 991px) {
            .nxl-container {
                margin-left: 0 !important;
            }
        }

        body.sidebar-collapsed .nxl-container {
            margin-left: 0 !important;
        }

        .filter-card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            background: #fff;
        }

        .filter-label {
            font-size: 11px;
            font-weight: 800;
            color: #334155;
            margin-bottom: 4px;
            display: block;
            text-transform: uppercase;
        }

        .crm-search-box {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
            height: 35px;
        }

        .crm-input-sm,
        .crm-select-sm {
            height: 35px;
            font-size: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            width: 100%;
            padding: 0 8px;
        }

        .badge-auto {
            background-color: #fff7ed;
            color: #c2410c;
            border: 1px solid #ffedd5;
            font-size: 9px;
            padding: 2px 6px;
        }

        .task-title-main {
            font-size: 14px;
            font-weight: 700;
            color: #4361ee;
        }

        .subtask-container {
            margin-top: 8px;
            padding: 8px;
            background: #f8fafc;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }

        .status-badge {
            cursor: pointer;
            padding: 5px 12px;
            font-weight: 600;
            font-size: 11px;
        }

        .badge-not-started {
            background: #f2f4f7;
            color: #64748b;
        }

        .badge-in-progress {
            background: #e0f2fe;
            color: #0369a1;
        }

        .badge-done {
            background: #f0fdf4;
            color: #15803d;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php';
    include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark m-0">Task Management Center</h5>
                <a href="tasks-add.php" class="btn btn-primary btn-sm rounded-pill"><i class="bi bi-plus-lg"></i> Add
                    Task</a>
            </div>

            <div class="card filter-card mb-4">
                <div class="card-body p-3">
                    <form method="GET" action="tasks.php" id="taskFilterForm" class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="filter-label">SEARCH</label>
                            <div class="input-group crm-search-box">
                                <input type="text" name="search" class="form-control" placeholder="Task title..."
                                    value="<?= htmlspecialchars($search_query) ?>">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                            </div>
                        </div>

                        <div class="col-md-1">
                            <label class="filter-label">TYPE</label>
                            <select name="task_type" class="crm-select-sm" onchange="this.form.submit()">
                                <option value="">All</option>
                                <option value="regular" <?= $type_filter === 'regular' ? 'selected' : '' ?>>Regular
                                </option>
                                <option value="automation" <?= $type_filter === 'automation' ? 'selected' : '' ?>>Daily
                                    Auto</option>
                            </select>
                        </div>

                        <div class="col-md-1">
                            <label class="filter-label">STATUS</label>
                            <select name="status" class="crm-select-sm" onchange="this.form.submit()">
                                <option value="">All</option>
                                <option value="Not started" <?= strtolower($status_filter) == 'not started' ? 'selected' : '' ?>>Not Started</option>
                                <option value="In progress" <?= strtolower($status_filter) == 'in progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="Done" <?= strtolower($status_filter) == 'done' ? 'selected' : '' ?>>Done
                                </option>
                            </select>
                        </div>

                        <div class="col-md-1">
                            <label class="filter-label">DATE FROM</label>
                            <input type="date" name="date_from" id="date_from" class="crm-input-sm"
                                value="<?= htmlspecialchars($date_from) ?>" onchange="this.form.submit()">
                        </div>

                        <div class="col-md-1">
                            <label class="filter-label">DATE TO</label>
                            <input type="date" name="date_to" id="date_to" class="crm-input-sm"
                                value="<?= htmlspecialchars($date_to) ?>" onchange="this.form.submit()">
                        </div>

                        <div class="col-md-1">
                            <label class="filter-label">ASSIGNED TO</label>
                            <select name="assigned_user" class="crm-select-sm" onchange="this.form.submit()">
                                <option value="">All Users</option>
                                <?php foreach ($usersList as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $assigned_filter == $u['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-auto d-flex gap-1">
                            <button type="button" onclick="setToday()" class="btn btn-sm btn-info text-white"
                                title="Today's Tasks">
                                <i class="bi bi-calendar-event"></i> Today
                            </button>
                            <button type="submit" class="btn btn-sm btn-primary" title="Apply Filters"><i
                                    class="bi bi-funnel"></i> Filter</button>
                            <button type="button" onclick="exportExcel()" class="btn btn-sm btn-success px-2"
                                title="Export Today's/Filtered Tasks">
                                <i class="bi bi-file-earmark-excel"></i> Export
                            </button>
                            <a href="tasks.php" class="btn btn-sm btn-light border px-2" title="Reset">Reset All</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-list-task me-2 text-primary"></i>Regular Tasks <span
                        class="badge bg-primary ms-1"><?= $totalRegularTasks ?></span></h6>
            </div>
            <div class="card shadow-sm border-0 mb-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3">No.</th>
                                <th>Date</th>
                                <th style="width: 45%;">Task Details</th>
                                <th>Status</th>
                                <th>Assignee</th>
                                <?php if ($role === 'admin' || $role === 'tm' || $role === 'manager'): ?>
                                    <th class="text-end pe-3">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($regularTasks)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No tasks found for this period</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($regularTasks as $i => $task):
                                $taskId = $task['id'];
                                $st = $task['status'];
                                $bClass = ($st == 'Done') ? 'badge-done' : (($st == 'In progress') ? 'badge-in-progress' : 'badge-not-started');
                                ?>
                                <tr>
                                    <td class="ps-3 fw-bold text-muted"><?= $offset + $i + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= date('d M, Y', strtotime($task['task_date'])) ?>
                                        </div>
                                        <div class="text-muted small"><?= date('h:i A', strtotime($task['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="task-title-main"><?= htmlspecialchars($task['task_title']) ?></span>
                                        <?php if (isset($allSubtasks[(int) $taskId]) && count($allSubtasks[(int) $taskId]) > 0): ?>
                                            <div class="subtask-container">
                                                <?php foreach ($allSubtasks[(int) $taskId] as $sub): ?>
                                                    <div class="small d-flex align-items-center gap-1 py-1">
                                                        <i
                                                            class="bi <?= $sub['is_done'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' ?>"></i>
                                                        <span
                                                            class="<?= $sub['is_done'] ? 'text-muted text-decoration-line-through' : '' ?>"><?= htmlspecialchars($sub['title']) ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge status-badge <?= $bClass ?> rounded-pill"
                                            data-task-id="<?= $taskId ?>" data-type="regular"
                                            data-status="<?= $st ?>"><?= $st ?></span></td>
                                    <td><span
                                            class="text-primary fw-bold"><?= htmlspecialchars($task['assigned_to_name'] ?: 'N/A') ?></span>
                                    </td>
                                    <?php if ($role === 'admin' || $role === 'tm' || $role === 'manager'): ?>
                                        <td class="text-end pe-3">
                                            <a href="tasks-edit.php?id=<?= $taskId ?>" class="btn btn-sm text-success"><i
                                                    class="bi bi-pencil-square"></i></a>
                                            <a href="javascript:void(0)" onclick="confirmTaskDelete(<?= $taskId ?>, 'regular')" class="btn btn-sm text-danger"><i class="bi bi-trash"></i></a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-arrow-repeat me-2 text-warning"></i>Daily Automation
                    Tasks <span class="badge bg-warning text-dark ms-1"><?= count($autoTasks) ?></span></h6>
            </div>
            <div class="card shadow-sm border-0 mb-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3">No.</th>
                                <th>Task Date</th>
                                <th style="width: 45%;">Task Details</th>
                                <th>Status</th>
                                <th>Assignee</th>
                                <?php if ($role === 'admin' || $role === 'tm' || $role === 'manager'): ?>
                                    <th class="text-end pe-3">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($autoTasks)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No automation tasks for this date
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($autoTasks as $i => $task):
                                $st = $task['status'];
                                $bClass = ($st == 'Done') ? 'badge-done' : (($st == 'In progress') ? 'badge-in-progress' : 'badge-not-started');
                                $autoLines = preg_split('/\r\n|\r|\n/', $task['task_description'] ?? '');
                                $autoStates = parseAutoSubtaskStates($task['completed_subtasks'] ?? '');
                                ?>
                                <tr>
                                    <td class="ps-3 fw-bold text-muted"><?= $i + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= date('d M, Y', strtotime($task['task_date'])) ?>
                                        </div>
                                        <div class="text-muted small">Daily Snapshot</div>
                                    </td>
                                    <td>
                                        <span class="task-title-main"><?= htmlspecialchars($task['task_title']) ?> <span
                                                class="badge badge-auto rounded-pill ms-1">AUTO</span></span>
                                        <div class="subtask-container">
                                            <?php foreach ($autoLines as $aIdx => $aName):
                                                if (trim($aName) == '')
                                                    continue;
                                                $ast = $autoStates[(string) $aIdx] ?? 'not_started'; ?>
                                                <div class="small d-flex align-items-center gap-1 py-1">
                                                    <i
                                                        class="bi <?= ($ast === 'done') ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' ?>"></i>
                                                    <span
                                                        class="<?= ($ast === 'done') ? 'text-muted text-decoration-line-through' : '' ?>"><?= htmlspecialchars($aName) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td><span class="badge status-badge <?= $bClass ?> rounded-pill"
                                            data-task-id="<?= $task['id'] ?>" data-type="automation"
                                            data-status="<?= $st ?>" data-date="<?= $task['task_date'] ?>"><?= $st ?></span>
                                    </td>
                                    <td><span
                                            class="text-primary fw-bold"><?= htmlspecialchars($task['assigned_to_name'] ?: 'N/A') ?></span>
                                    </td>
                                    <?php if ($role === 'admin' || $role === 'tm' || $role === 'manager'): ?>
                                        <td class="text-end pe-3">
                                            <a href="task_edit.php?id=<?= $task['id'] ?>" class="btn btn-sm text-success"><i
                                                    class="bi bi-pencil-square"></i></a>
                                            <a href="javascript:void(0)" onclick="confirmTaskDelete(<?= $task['id'] ?>, 'automation')" class="btn btn-sm text-danger"><i class="bi bi-trash"></i></a>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php include './footer.php'; ?>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        function setToday() {
            const now = new Date();
            const offset = now.getTimezoneOffset();
            const today = new Date(now.getTime() - (offset * 60 * 1000)).toISOString().split('T')[0];
            document.getElementById('date_from').value = today;
            document.getElementById('date_to').value = today;
            document.getElementById('taskFilterForm').submit();
        }

        function exportExcel() {
            const form = document.getElementById('taskFilterForm');
            const params = new URLSearchParams(new FormData(form)).toString();
            window.location.href = 'tasks-export.php?' + params;
        }

        $(document).ready(function () {
            $('.status-badge').click(function () {
                var badge = $(this);
                var taskId = badge.data('task-id');
                var type = badge.data('type');
                var currentStatus = badge.data('status');
                var taskDate = badge.data('date');

                if (type === 'automation') {
                    if (currentStatus !== 'Done') {
                        confirmAction(null, {
                            type: 'link',
                            target: 'task-daily.php?complete_tid=' + taskId + '&date=' + taskDate + '&from=tasks',
                            title: 'Mark as Done?',
                            text: 'This will record the automation task as completed for today.',
                            icon: 'question',
                            confirmColor: '#10b981',
                            confirmText: 'Yes, Done'
                        });
                    }
                    return;
                }

                var states = ['Not started', 'In progress', 'Done'];
                var nextStatus = states[(states.indexOf(currentStatus) + 1) % states.length];
                $.post('update-task-status.php', {
                    task_id: taskId,
                    status: nextStatus
                }, function (res) {
                    if (res.trim() === "success") {
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Updated',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => location.reload());
                    }
                });
            });
        });

        function confirmTaskDelete(id, type) {
            const title = type === 'automation' ? 'Delete Automation Master?' : 'Delete Regular Task?';
            const text = type === 'automation' ? 'This will stop daily recreation of this task.' : 'This action cannot be undone.';
            const url = type === 'automation' ? 'task_delete.php?id=' + id : 'tasks-delete.php?id=' + id;

            confirmAction(null, {
                type: 'link',
                target: url,
                title: title,
                text: text
            });
        }
    </script>
</body>

</html>