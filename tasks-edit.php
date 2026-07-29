<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role   = getUserRole();
$userId = $_SESSION['id'];

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: tasks.php");
    exit;
}

// 1. Fetch main task
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    header("Location: tasks.php");
    exit;
}

// Oversight: Managers can edit tasks of any user
if ($role === 'tm') {
    $stmtUser = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmtUser->execute([$task['assigned_to']]);
    $assigned_user_role = $stmtUser->fetchColumn();
    
    if ($assigned_user_role !== 'tech' && $task['assigned_to'] != $userId && $task['created_by'] != $userId) {
        setFlash('error', 'Access Denied', 'Managers can only manage technical tasks.');
        header("Location: tasks.php");
        exit;
    }
} elseif ($role !== 'admin' && $role !== 'manager' && $task['assigned_to'] != $userId && $task['created_by'] != $userId) {
    header("Location: tasks.php");
    exit;
}

// 2. Fetch subtasks
$stmt2 = $pdo->prepare("SELECT * FROM subtasks WHERE task_id = ?");
$stmt2->execute([$id]);
$subtasks = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// 3. Handle Update Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task_title  = sanitize($_POST['task_title']);
    $task_date   = $_POST['task_date'];
    $status      = $_POST['status'];
    
    // Subtasks post data
    $subtasks_titles = $_POST['subtasks'] ?? [];
    $subtasks_done   = $_POST['subtasks_done'] ?? [];
    $subtask_ids     = $_POST['subtask_ids'] ?? [];
    $new_subtasks    = $_POST['new_subtasks'] ?? [];

    // Update main Task (Description field removed from here)
    $stmt = $pdo->prepare("UPDATE tasks SET task_title=?, task_date=?, status=? WHERE id=?");
    $stmt->execute([$task_title, $task_date, $status, $id]);

    // Update existing Action Items
    foreach ($subtask_ids as $index => $sub_id) {
        $done = in_array($sub_id, $subtasks_done) ? 1 : 0;
        $title = sanitize($subtasks_titles[$index]);
        if(!empty($title)) {
            $upStmt = $pdo->prepare("UPDATE subtasks SET title=?, is_done=? WHERE id=?");
            $upStmt->execute([$title, $done, $sub_id]);
        }
    }

    // Insert newly added Action Items
    if (!empty($new_subtasks)) {
        $insStmt = $pdo->prepare("INSERT INTO subtasks (task_id, title, is_done) VALUES (?, ?, 0)");
        foreach ($new_subtasks as $new_title) {
            if (!empty(trim($new_title))) {
                $insStmt->execute([$id, sanitize($new_title)]);
            }
        }
    }

    header("Location: tasks.php?success=Task and action items updated");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Task | VTL CRM</title>
     <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root { 
            --sidebar-width: 260px;
            --footer-height: 60px;
            --crm-bg: #f8f9fa; 
        }

        body {
            background-color: var(--crm-bg);
            margin: 0;
        }

        .nxl-container { 
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
            /* Footer ni jagya mate padding */
            padding-bottom: var(--footer-height) !important;
        }

        .nxl-content { 
            flex: 1 0 auto; 
        }

        footer {
            position: fixed;
            bottom: 0;
            right: 0;
            width: calc(100% - var(--sidebar-width));
            height: var(--footer-height);
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            transition: all 0.3s ease-in-out;
        }




        @media (max-width: 991px) {
            .nxl-container { margin-left: 0 !important; }
            footer { width: 100% !important; }
        }
        /* FIXED FOOTER LOGIC END */
        .card-title-label { border-left: 4px solid #4361ee; padding-left: 10px; }
        .dynamic-row { 
            display: flex; 
            gap: 10px; 
            margin-bottom: 12px; 
            align-items: center; 
            background: #fff; 
            padding: 12px; 
            border-radius: 8px; 
            border: 1px solid #e2e8f0;
            transition: all 0.2s;
        }
        .dynamic-row:hover { border-color: #4361ee; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .new-row-style { border: 1px dashed #4361ee !important; background: #f8faff !important; }
        .remove-btn { 
            color: #ea5455; 
            cursor: pointer; 
            border: 1px solid #f8d7da; 
            background: #fff; 
            border-radius: 6px; 
            padding: 6px 10px; 
            transition: 0.3s; 
        }
        .remove-btn:hover { background: #ea5455; color: #fff !important; border-color: #ea5455; }
        .btn-soft-primary { background-color: rgba(67, 97, 238, 0.1); color: #4361ee !important; border: 1px solid #4361ee; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .btn-soft-primary:hover { background-color: #4361ee !important; color: #fff !important; }
        .form-check-input:checked { background-color: #28a745; border-color: #28a745; }
    </style>
</head>

<body>
    <?php include './sidebar.php'; include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title"><h5 class="m-b-10">Tasks</h5></div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="tasks.php">Tasks List</a></li>
                        <li class="breadcrumb-item">Edit Task Details</li>
                    </ul>
                </div>
            </div>

            <div class="main-content">
                <form method="POST" id="editTaskForm" onsubmit="return validateEditForm(event)">
                    <div class="card stretch stretch-full shadow-sm">
                        <div class="card-body">
                            
                            <div class="mb-5 d-flex align-items-center justify-content-between border-bottom pb-4">
                                <h5 class="fw-bold mb-0">
                                    <span class="d-block mb-2 card-title-label">Task: <?= htmlspecialchars($task['task_title']) ?></span>
                                    <span class="fs-12 fw-normal text-muted">Manage status and individual action items.</span>
                                </h5>
                                <div class="d-flex gap-2">
                                    <a href="tasks.php" class="btn btn-light-brand">Back</a>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Update Task</button>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12 mb-4">
                                    <label class="form-label fw-bold text-dark">Primary Task Title</label>
                                    <input type="text" name="task_title" class="form-control form-control-lg" value="<?= htmlspecialchars($task['task_title']) ?>" required>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold text-dark">📅 Schedule Date</label>
                                    <input type="date" name="task_date" class="form-control" value="<?= $task['task_date'] ?>">
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold text-dark">📌 Current Status</label>
                                    <select name="status" class="form-select">
                                        <option value="Not started" <?= $task['status'] == 'Not started' ? 'selected' : '' ?>>Not started</option>
                                        <option value="In progress" <?= $task['status'] == 'In progress' ? 'selected' : '' ?>>In progress</option>
                                        <option value="Done" <?= $task['status'] == 'Done' ? 'selected' : '' ?>>Done</option>
                                    </select>
                                </div>

                                <div class="col-12 mt-3">
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <h6 class="fw-extrabold mb-0 text-dark">
                                            <i class="bi bi-card-checklist me-2 text-primary"></i>ACTION ITEMS (SUBTASKS)
                                        </h6>
                                        <button type="button" class="btn btn-sm btn-soft-primary" onclick="addNewSubtask()">
                                            <i class="bi bi-plus-lg me-1"></i> Add New Item
                                        </button>
                                    </div>

                                    <div id="subtask-list">
                                        <?php if(empty($subtasks)): ?>
                                            <div id="no-items-msg" class="text-center py-4 text-muted border rounded bg-light mb-3">
                                                No action items yet. Click "Add New Item" to start.
                                            </div>
                                        <?php endif; ?>

                                        <?php foreach ($subtasks as $sub): ?>
                                            <div class="dynamic-row">
                                                <input type="hidden" name="subtask_ids[]" value="<?= $sub['id'] ?>">
                                                
                                                <div class="form-check form-switch ms-2">
                                                    <input type="checkbox" name="subtasks_done[]" value="<?= $sub['id'] ?>" 
                                                           class="form-check-input" <?= $sub['is_done'] ? 'checked' : '' ?>>
                                                </div>

                                                <input type="text" name="subtasks[]" 
                                                       class="form-control border-0 bg-transparent fw-medium" 
                                                       value="<?= htmlspecialchars($sub['title']) ?>">
                                                
                                                <?php if($sub['is_done']): ?>
                                                    <span class="badge bg-soft-success text-success border-0 rounded-pill px-3">Completed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-soft-warning text-warning border-0 rounded-pill px-3">Pending</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div> 
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php include 'footer.php'; ?>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        function validateEditForm(event) {
            const title = document.querySelector('input[name="task_title"]').value;
            if (!title.trim()) {
                Toast.fire({ icon: 'error', title: 'Primary Title is required' });
                return false;
            }
            return true;
        }

        function addNewSubtask() {
            const container = document.getElementById('subtask-list');
            const noMsg = document.getElementById('no-items-msg');
            if(noMsg) noMsg.remove();

            const div = document.createElement('div');
            div.className = 'dynamic-row new-row-style animate__animated animate__fadeInUp';
            div.innerHTML = `
                <div class="form-check form-switch ms-2">
                    <input type="checkbox" class="form-check-input" disabled>
                </div>
                <input type="text" name="new_subtasks[]" class="form-control border-0 bg-transparent fw-bold text-primary" placeholder="Type new action item..." required autofocus>
                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>
            `;
            container.appendChild(div);
        }
    </script>
</body>
</html>