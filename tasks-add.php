<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
$userId = $_SESSION['id'];

// --- PHP Task Processing Start ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['task_date'];
    $assigned_users = (array)$_POST['assigned_to'];
    $is_daily = ($role === 'admin' && isset($_POST['is_daily'])) ? 1 : 0;
    $task_titles = $_POST['task_titles'] ?? [];
    $all_subtasks = $_POST['subtasks'] ?? [];

    $file_name = null;
    if (!empty($_FILES['task_file']['name'])) {
        $file_name = time() . '_' . $_FILES['task_file']['name'];
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        move_uploaded_file($_FILES['task_file']['tmp_name'], 'uploads/' . $file_name);
    }

    try {
        $pdo->beginTransaction();

        foreach ($assigned_users as $assign) {
            foreach ($task_titles as $index => $title) {
                if (!empty(trim($title))) {

                    // સબટાસ્ક પ્રોસેસિંગ (ખાલી વેલ્યુ ફિલ્ટર કરવા માટે)
                    $filtered_subs = [];
                    if (isset($all_subtasks[$index]) && is_array($all_subtasks[$index])) {
                        $filtered_subs = array_filter(array_map('trim', $all_subtasks[$index]));
                    }

                    // ડિસ્ક્રિપ્શન બંડલ (નવી લાઈન સાથે)
                    $description_bundle = implode("\n", $filtered_subs);

                    if ($is_daily) {
                        // ૧. Daily Automation (task_master ટેબલ)
                        $stmt = $pdo->prepare("INSERT INTO task_master (name, description, sid, active, created_by) VALUES (?, ?, ?, 1, ?)");
                        $stmt->execute([sanitize($title), $description_bundle, $assign, $userId]);

                        $new_task_id = $pdo->lastInsertId();

                        // subtasks ટેબલમાં અલગ રો તરીકે સેવ કરો
                        foreach ($filtered_subs as $sub_title) {
                            $insSub = $pdo->prepare("INSERT INTO subtasks (task_id, title, is_completed) VALUES (?, ?, 0)");
                            $insSub->execute([$new_task_id, $sub_title]);
                        }
                    } else {
                        // ૨. One-time Task (tasks ટેબલ)
                        $stmt = $pdo->prepare("INSERT INTO tasks (user_id, task_title, task_date, description, created_by, assigned_to, file_name, status, assigned_date) VALUES (?, ?, ?, ?, ?, ?, ?, 'Not started', CURDATE())");
                        $stmt->execute([$assign, sanitize($title), $date, $description_bundle, $userId, $assign, $file_name]);

                        $new_task_id = $pdo->lastInsertId();

                        // subtasks ટેબલમાં regular task ના subtasks સેવ કરો
                        foreach ($filtered_subs as $sub_title) {
                            $insSub = $pdo->prepare("INSERT INTO subtasks (task_id, title, is_done) VALUES (?, ?, 0)");
                            $insSub->execute([$new_task_id, $sub_title]);
                        }
                    }
                }
            }
        }

        $pdo->commit();
        
        // જો ડેઈલી ટાસ્ક હોય તો task-daily.php પર જશે
        $redirectPage = $is_daily ? "task-daily.php" : "tasks.php";
        $redirectMsg = $is_daily ? "Daily automation tasks set successfully" : "Tasks assigned successfully";
        
        header("Location: $redirectPage?success=" . urlencode($redirectMsg));
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Database Error: " . $e->getMessage());
    }
}
// --- PHP Task Processing End ---

// યુઝર્સ લિસ્ટ ફેચ કરવું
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
            --crm-blue: #4361ee;
            --sidebar-width: 260px;
            --footer-height: 60px;
        }

        .nxl-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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
        }

        .task-block {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        .task-block-header {
            background: #f8fafc;
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .subtask-container {
            margin-left: 20px;
            padding-left: 20px;
            border-left: 3px solid var(--crm-blue);
            margin-top: 15px;
        }

        .subtask-row {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .remove-btn {
            color: #ea5455;
            cursor: pointer;
            border: 1px solid #ea5455;
            background: #feeaea;
            border-radius: 6px;
            padding: 5px 12px;
        }

        .border-dashed {
            border-style: dashed !important;
            border-width: 2px !important;
        }

        @media (max-width: 991px) {
            .nxl-container { margin-left: 0 !important; }
            footer { width: 100% !important; }
        }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header p-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Assign Task Bundle</h5>
            </div>

            <div class="main-content p-4">
                <form method="POST" enctype="multipart/form-data">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">

                            <div class="row mb-4 g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-muted">📅 DATE</label>
                                    <input type="date" name="task_date" class="form-control rounded-3" value="<?= date('Y-m-d'); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-muted">👤 RECIPIENT(S)</label>
                                    <select name="assigned_to[]" class="form-select" <?= ($role === 'admin') ? 'multiple' : ''; ?> required>
                                        <?php foreach ($users as $u): ?>
                                            <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-muted">📎 ATTACHMENT</label>
                                    <input type="file" name="task_file" class="form-control rounded-3">
                                </div>
                            </div>

                            <?php if ($role === 'admin'): ?>
                                <div class="mb-4 p-3 rounded-4 border" style="background: #f8faff; border-color: #dbeafe !important;">
                                    <div class="form-check form-switch d-flex align-items-center">
                                        <input class="form-check-input me-3" type="checkbox" name="is_daily" id="dailyCheck" style="width: 3em; height: 1.5em;">
                                        <div>
                                            <label class="form-check-label fw-bold text-primary mb-0" for="dailyCheck">SET AS DAILY AUTOMATION TASK</label>
                                            <p class="text-muted small mb-0">Will sync with subtasks table for structured tracking.</p>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div id="taskWrapper">
                                <div class="task-block" id="block_0">
                                    <div class="task-block-header">
                                        <span class="fw-bold text-primary text-uppercase small"><i class="bi bi-layers-fill me-2"></i>Task Bundle #1</span>
                                    </div>
                                    <div class="task-block-body p-4">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Primary Task Title *</label>
                                            <input type="text" name="task_titles[]" class="form-control form-control-lg border-2 shadow-none" placeholder="e.g. Cold Calling" required>
                                        </div>
                                        <div class="subtask-container">
                                            <label class="form-label fw-bold small text-muted mb-2">Action Items:</label>
                                            <div id="sublist_0">
                                                <div class="subtask-row">
                                                    <input type="text" name="subtasks[0][]" class="form-control border-light shadow-none" placeholder="Step 1...">
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" onclick="addSub(0)">+ Add Item</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn btn-outline-primary w-100 py-3 border-dashed rounded-4 fw-bold" onclick="addTaskGroup()">
                                <i class="bi bi-plus-circle-dotted me-2"></i> ADD ANOTHER TASK BUNDLE
                            </button>

                            <div class="text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 shadow">Send Tasks</button>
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
        let taskCounter = 0;

        function addTaskGroup() {
            taskCounter++;
            const wrapper = document.getElementById('taskWrapper');
            const div = document.createElement('div');
            div.className = 'task-block animate__animated animate__fadeInUp';
            div.innerHTML = `
                <div class="task-block-header">
                    <span class="fw-bold text-primary text-uppercase small">Task Bundle #${taskCounter + 1}</span>
                    <button type="button" class="btn btn-link text-danger p-0 text-decoration-none" onclick="this.closest('.task-block').remove()">Remove</button>
                </div>
                <div class="task-block-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Primary Task Title *</label>
                        <input type="text" name="task_titles[]" class="form-control border-2" required>
                    </div>
                    <div class="subtask-container">
                        <div id="sublist_${taskCounter}">
                            <div class="subtask-row">
                                <input type="text" name="subtasks[${taskCounter}][]" class="form-control" placeholder="Action Item...">
                            </div>
                        </div>
                        <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" onclick="addSub(${taskCounter})">+ Add Item</button>
                    </div>
                </div>`;
            wrapper.appendChild(div);
        }

        function addSub(groupId) {
            const list = document.getElementById(`sublist_${groupId}`);
            const row = document.createElement('div');
            row.className = 'subtask-row';
            row.innerHTML = `
                <input type="text" name="subtasks[${groupId}][]" class="form-control" placeholder="Next step..." required>
                <button type="button" class="remove-btn" onclick="this.parentElement.remove()">×</button>`;
            list.appendChild(row);
        }
    </script>
</body>

</html>