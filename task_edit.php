<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole(); 
$userId = $_SESSION['id']; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['task_date'];
    $assigned_users = (array)$_POST['assigned_to']; 
    
    // Toggle check
    $is_daily = ($role === 'admin' && isset($_POST['is_daily'])) ? 1 : 0;

    $task_titles = $_POST['task_titles'] ?? [];
    $all_subtasks = $_POST['subtasks'] ?? [];

    $file_name = null;
    if (!empty($_FILES['task_file']['name'])) {
        $file_name = time() . '_' . $_FILES['task_file']['name'];
        if (!is_dir('uploads')) { mkdir('uploads', 0777, true); }
        move_uploaded_file($_FILES['task_file']['tmp_name'], 'uploads/' . $file_name);
    }

    foreach ($assigned_users as $assign) {
        foreach ($task_titles as $index => $title) {
            if (!empty(trim($title))) {
                $description_bundle = "";
                if (isset($all_subtasks[$index]) && is_array($all_subtasks[$index])) {
                    $filtered_subs = array_filter(array_map('trim', $all_subtasks[$index])); 
                    $description_bundle = implode("\n", $filtered_subs); 
                }

                if ($is_daily) {
                    $stmt = $pdo->prepare("INSERT INTO task_master (name, description, sid, active) VALUES (?, ?, ?, 1)");
                    $stmt->execute([sanitize($title), $description_bundle, $assign]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO tasks (user_id, task_title, task_date, description, created_by, assigned_to, file_name, status, assigned_date) VALUES (?, ?, ?, ?, ?, ?, ?, 'Not started', CURDATE())");
                    $stmt->execute([$assign, sanitize($title), $date, $description_bundle, $userId, $assign, $file_name]);
                }
            }
        }
    }
    
    $redirectMsg = $is_daily ? "Daily Automation tasks set successfully" : "Tasks assigned successfully";
    header("Location: tasks.php?success=" . urlencode($redirectMsg));
    exit;
}

if ($role === 'admin') {
    $users = $pdo->query("SELECT id, username FROM users ORDER BY username ASC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE role = 'sales' ORDER BY username ASC");
    $stmt->execute();
    $users = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Assign Tasks | VTL CRM</title>
     <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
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
        .task-block { border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; margin-bottom: 25px; }
        .task-block-header { background: #f8fafc; padding: 12px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; border-radius: 12px 12px 0 0; }
        .card-title-label { border-left: 4px solid #4361ee; padding-left: 10px; }
        .dynamic-row { display: flex; gap: 8px; margin-bottom: 10px; }
        .remove-btn { color: #ea5455; cursor: pointer; border: 1px solid #ea5455; background: #feeaea; border-radius: 4px; padding: 5px 10px; transition: 0.3s; }
        .remove-btn:hover { background: #ea5455; color: #fff !important; }
        .btn-soft-primary { background-color: rgba(67, 97, 238, 0.1); color: #4361ee !important; border: 1px solid #4361ee; font-weight: 600; transition: all 0.3s ease; }
        .btn-soft-primary:hover { background-color: #4361ee !important; color: #ffffff !important; }
        .border-dashed { border-style: dashed !important; border-width: 2px !important; }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title"><h5 class="m-b-10">Tasks</h5></div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="tasks.php">Tasks List</a></li>
                        <li class="breadcrumb-item">Assign New Task Bundle</li>
                    </ul>
                </div>
            </div>

            <div class="main-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="card stretch stretch-full shadow-sm">
                        <div class="card-body">
                            
                            <div class="mb-5 d-flex align-items-center justify-content-between border-bottom pb-4">
                                <h5 class="fw-bold mb-0">
                                    <span class="d-block mb-2 card-title-label">Create Task Bundle</span>
                                    <span class="fs-12 fw-normal text-muted">Assign multiple tasks to one or more team members.</span>
                                </h5>
                                <div class="d-flex gap-2">
                                    <a href="tasks.php" class="btn btn-light-brand">Cancel</a>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-2"></i>Send Tasks</button>
                                </div>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">📅 Assignment Date</label>
                                    <input type="date" name="task_date" class="form-control" value="<?= date('Y-m-d'); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">👤 Recipient(s)</label>
                                    <select name="assigned_to[]" class="form-control" <?= ($role === 'admin') ? 'multiple' : ''; ?> required>
                                        <?php foreach($users as $u): ?>
                                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">📎 Attachment</label>
                                    <input type="file" name="task_file" class="form-control">
                                </div>
                            </div>

                            <?php if ($role === 'admin'): ?>
                            <div class="mb-5 p-3 rounded-3 border bg-soft-primary-light">
                                <div class="form-check form-switch d-flex align-items-center">
                                    <input class="form-check-input me-3" type="checkbox" name="is_daily" id="dailyCheck" style="width: 2.5em; height: 1.25em;">
                                    <div>
                                        <label class="form-check-label fw-bold text-primary mb-0" for="dailyCheck">SET AS DAILY AUTOMATION TASK</label>
                                        <p class="text-muted fs-11 mb-0">Enable this to automatically recreate these tasks for the selected users every day.</p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div id="taskWrapper">
                                <div class="task-block" id="block_0">
                                    <div class="task-block-header">
                                        <span class="fw-bold text-dark small"><i class="bi bi-layers me-2"></i>TASK BUNDLE #1</span>
                                    </div>
                                    <div class="task-block-body p-4">
                                        <div class="mb-4">
                                            <label class="form-label fw-bold">Primary Task Title *</label>
                                            <input type="text" name="task_titles[]" class="form-control border-2" placeholder="e.g. Sales Follow-up" required>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <label class="form-label fw-bold text-muted mb-0 small text-uppercase">Action Items</label>
                                            <button type="button" class="btn btn-xs btn-soft-primary" onclick="addSub(0)"><i class="bi bi-plus"></i> Add Item</button>
                                        </div>

                                        <div id="sublist_0">
                                            <div class="dynamic-row">
                                                <input type="text" name="subtasks[0][]" class="form-control" placeholder="Step 1...">
                                                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn btn-outline-primary w-100 py-3 border-dashed rounded-3 fw-bold" onclick="addTaskGroup()">
                                <i class="bi bi-plus-circle me-2"></i> ADD ANOTHER TASK BUNDLE
                            </button>

                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php include 'footer.php'; ?>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script>
        let taskCounter = 0;

        function addTaskGroup() {
            taskCounter++;
            const wrapper = document.getElementById('taskWrapper');
            const div = document.createElement('div');
            div.className = 'task-block animate__animated animate__fadeInUp';
            div.innerHTML = `
                <div class="task-block-header">
                    <span class="fw-bold text-dark small">TASK BUNDLE #${taskCounter + 1}</span>
                    <button type="button" class="btn btn-link text-danger p-0 text-decoration-none small" onclick="this.closest('.task-block').remove()">Remove</button>
                </div>
                <div class="task-block-body p-4">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Primary Task Title *</label>
                        <input type="text" name="task_titles[]" class="form-control border-2" required>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <label class="form-label fw-bold text-muted mb-0 small text-uppercase">Action Items</label>
                        <button type="button" class="btn btn-xs btn-soft-primary" onclick="addSub(${taskCounter})"><i class="bi bi-plus"></i> Add Item</button>
                    </div>
                    <div id="sublist_${taskCounter}">
                        <div class="dynamic-row">
                            <input type="text" name="subtasks[${taskCounter}][]" class="form-control" placeholder="Action Item...">
                            <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                </div>`;
            wrapper.appendChild(div);
        }

        function addSub(groupId) {
            const list = document.getElementById(`sublist_${groupId}`);
            const row = document.createElement('div');
            row.className = 'dynamic-row';
            row.innerHTML = `
                <input type="text" name="subtasks[${groupId}][]" class="form-control" placeholder="Next step..." required>
                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>`;
            list.appendChild(row);
        }
    </script>
</body>
</html>