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
if ($role === 'admin' || $role === 'manager') {
    $users = $pdo->query("SELECT id, username FROM users ORDER BY username ASC")->fetchAll();
} elseif ($role === 'tm') {
    $stmt = $pdo->prepare("SELECT id, username FROM users WHERE role = 'tech' OR id = ? ORDER BY username ASC");
    $stmt->execute([$userId]);
    $users = $stmt->fetchAll();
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

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --crm-blue: #4361ee;
            --crm-indigo: #6366f1;
            --sidebar-width: 260px;
            --footer-height: 60px;
            --ios-switch-bg: #e9e9ea;
            --ios-switch-active: #34c759;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }

        .nxl-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-bottom: var(--footer-height) !important;
        }

        .text-dark-blue { color: #0f172a; }

        /* Glassmorphism Task Block */
        .task-block {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.6) !important;
            border-radius: 20px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }
        .task-block:hover {
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.08);
            transform: translateY(-2px);
        }

        .subtask-container {
            margin-left: 10px;
            padding-left: 25px;
            border-left: 2px solid #e2e8f0;
            position: relative;
            margin-top: 15px;
        }
        .subtask-container::before {
            content: '';
            position: absolute;
            left: -2px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--crm-blue), transparent);
        }

        /* iOS Style Switch */
        .form-check-input {
            width: 3.5rem !important;
            height: 1.8rem !important;
            background-color: var(--ios-switch-bg) !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='white'/%3e%3c/svg%3e") !important;
            border: none !important;
            border-radius: 2rem !important;
            transition: background-position .15s ease-in-out, background-color .15s ease-in-out !important;
            cursor: pointer;
        }
        .form-check-input:checked {
            background-color: var(--ios-switch-active) !important;
            background-position: right center !important;
        }
        .form-check-input:focus {
            box-shadow: none !important;
        }

        /* 3D Gradient Button */
        .btn-primary {
            background: linear-gradient(135deg, var(--crm-indigo), var(--crm-blue)) !important;
            border: none !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 0 #312e81, 0 10px 20px rgba(99, 102, 241, 0.3) !important;
            transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
            color: #fff !important;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 0 #312e81, 0 15px 25px rgba(99, 102, 241, 0.4) !important;
        }
        .btn-primary:active {
            transform: translateY(2px) !important;
            box-shadow: 0 2px 0 #312e81 !important;
        }

        .border-dashed {
            border: 2px dashed #cbd5e1 !important;
            background: #f8fafc !important;
            color: #64748b !important;
            transition: all 0.3s ease !important;
        }
        .border-dashed:hover {
            border-color: var(--crm-blue) !important;
            background: #f0f7ff !important;
            color: var(--crm-blue) !important;
        }

        .btn-soft-danger {
            background-color: rgba(234, 84, 85, 0.1);
            color: #ea5455;
            border: none;
        }
        .btn-soft-danger:hover {
            background-color: #ea5455;
            color: #fff;
        }

        .transition-all { transition: all 0.2s ease-in-out; }

        @media (max-width: 991px) {
            .nxl-container { margin-left: 0 !important; }
        }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <div class="d-flex align-items-center justify-content-between mb-4 px-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-4 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-calendar-plus fs-3"></i>
                    </div>
                    <div>
                        <h3 class="fw-800 text-dark-blue mb-0">Assign Task Bundle</h3>
                        <p class="text-muted small mb-0 fw-500">Schedule and assign tasks to your team members</p>
                    </div>
                </div>
                <a href="tasks.php" class="btn btn-sm d-inline-flex align-items-center gap-2 px-4 py-2 bg-white border-0 shadow-sm rounded-pill text-muted fw-bold transition-all">
                    <i class="bi bi-arrow-left fs-6"></i>
                    <span style="font-size: 11px; letter-spacing: 1px;">BACK TO TASKS</span>
                </a>
            </div>

            <div class="main-content px-2">
                <form method="POST" enctype="multipart/form-data">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: rgba(255, 255, 255, 0.4); backdrop-filter: blur(10px);">
                        <div class="card-body p-4 p-md-5">

                            <div class="row mb-5 g-4">
                                <div class="col-md-6">
                                    <div class="p-4 rounded-4 bg-white shadow-sm border border-light">
                                        <label class="form-label fw-800 small text-dark-blue mb-3 d-flex align-items-center gap-2 text-uppercase" style="letter-spacing: 0.5px;">
                                            <i class="bi bi-calendar-event text-primary"></i> Target Date
                                        </label>
                                        <input type="date" name="task_date" class="form-control border-0 bg-light p-3 fw-bold rounded-3" value="<?= date('Y-m-d'); ?>" style="font-size: 15px;">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-4 rounded-4 bg-white shadow-sm border border-light">
                                        <label class="form-label fw-800 small text-dark-blue mb-3 d-flex align-items-center gap-2 text-uppercase" style="letter-spacing: 0.5px;">
                                            <i class="bi bi-people text-primary"></i> Team Member(S)
                                        </label>
                                        <select name="assigned_to[]" class="form-select border-0 bg-light p-3 fw-bold rounded-3 h-auto" <?= ($role === 'admin') ? 'multiple' : ''; ?> required style="min-height: 55px; font-size: 15px;">
                                            <?php foreach ($users as $u): ?>
                                                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <?php if ($role === 'admin'): ?>
                                <div class="mb-5 p-4 rounded-4 border-0 animate__animated animate__fadeIn" style="background: #f0f7ff; box-shadow: inset 0 0 20px rgba(67, 97, 238, 0.05);">
                                    <div class="form-check form-switch d-flex align-items-center">
                                        <input class="form-check-input me-4" type="checkbox" name="is_daily" id="dailyCheck">
                                        <div>
                                            <label class="form-check-label fw-800 text-dark-blue mb-1 fs-15" for="dailyCheck" style="cursor: pointer;">Set as Daily Automation Task</label>
                                            <p class="text-muted small mb-0 fw-500">This will repeat this task bundle automatically every day for selected users.</p>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div id="taskWrapper">
                                <div class="task-block mb-4 animate__animated animate__fadeInUp" id="block_0">
                                    <div class="task-block-header bg-transparent border-bottom-0 pt-4 px-4 pb-0">
                                        <span class="badge bg-primary text-white px-3 py-2 rounded-pill fw-bold shadow-sm" style="font-size: 10px; letter-spacing: 1px;">
                                            <i class="bi bi-layers-fill me-2 text-white-50"></i>TASK BUNDLE #1
                                        </span>
                                    </div>
                                    <div class="task-block-body p-4">
                                        <div class="mb-4">
                                            <label class="form-label fw-800 text-dark-blue mb-2 text-uppercase small" style="letter-spacing: 0.5px;">Primary Task Title *</label>
                                            <input type="text" name="task_titles[]" class="form-control form-control-lg border-0 bg-white shadow-sm rounded-3 p-3 fw-600" 
                                                   style="font-size: 16px;" placeholder="e.g. Morning Sales Calls" required>
                                        </div>
                                        <div class="subtask-container ps-4 mt-4">
                                            <label class="form-label fw-800 small text-muted mb-3 d-block text-uppercase" style="letter-spacing: 1px;">Action Checklist:</label>
                                            <div id="sublist_0">
                                                <div class="subtask-row mb-3 d-flex align-items-center gap-3">
                                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px;">
                                                        <i class="bi bi-check2 fs-14"></i>
                                                    </div>
                                                    <input type="text" name="subtasks[0][]" class="form-control border-0 bg-white shadow-sm py-2 px-3 rounded-3 fs-14 fw-500" placeholder="e.g. Prepare lead list">
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 fw-bold d-flex align-items-center gap-2" onclick="addSub(0)">
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; box-shadow: 0 2px 5px rgba(67, 97, 238, 0.4);">
                                                    <i class="bi bi-plus fs-14"></i>
                                                </div>
                                                <span class="text-primary" style="font-size: 11px; letter-spacing: 0.5px;">ADD ITEM</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn btn-outline-primary w-100 py-3 border-dashed rounded-4 fw-bold mb-5 transition-all" 
                                    style="border-width: 2px !important; background: #fcfdff;" onclick="addTaskGroup()">
                                <i class="bi bi-plus-circle me-2"></i> ADD ANOTHER TASK BUNDLE
                            </button>

                            <div class="text-center pt-2">
                                <button type="submit" class="btn btn-primary px-5 py-3 rounded-pill shadow-lg fw-bold" style="min-width: 220px;">
                                    <i class="bi bi-send-fill me-2"></i> SEND TASKS
                                </button>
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
            div.className = 'task-block mb-4 animate__animated animate__fadeInUp';
            div.innerHTML = `
                <div class="task-block-header bg-transparent border-bottom-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                    <span class="badge bg-primary text-white px-3 py-2 rounded-pill fw-bold shadow-sm" style="font-size: 10px; letter-spacing: 1px;">
                        <i class="bi bi-layers-fill me-2 text-white-50"></i>TASK BUNDLE #${taskCounter + 1}
                    </span>
                    <button type="button" class="btn btn-link text-danger p-0 text-decoration-none fw-bold" style="font-size: 11px; letter-spacing: 0.5px;" onclick="this.closest('.task-block').remove()">REMOVE BUNDLE</button>
                </div>
                <div class="task-block-body p-4">
                    <div class="mb-4">
                        <label class="form-label fw-800 text-dark-blue mb-2 text-uppercase small" style="letter-spacing: 0.5px;">Primary Task Title *</label>
                        <input type="text" name="task_titles[]" class="form-control form-control-lg border-0 bg-white shadow-sm rounded-3 p-3 fw-600" 
                               style="font-size: 16px;" placeholder="e.g. Next Activity" required>
                    </div>
                    <div class="subtask-container ps-4 mt-4">
                        <label class="form-label fw-800 small text-muted mb-3 d-block text-uppercase" style="letter-spacing: 1px;">Action Checklist:</label>
                        <div id="sublist_${taskCounter}">
                            <div class="subtask-row mb-3 d-flex align-items-center gap-3">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px;">
                                    <i class="bi bi-check2 fs-14"></i>
                                </div>
                                <input type="text" name="subtasks[${taskCounter}][]" class="form-control border-0 bg-white shadow-sm py-2 px-3 rounded-3 fs-14 fw-500" placeholder="Action Item...">
                            </div>
                        </div>
                        <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 fw-bold d-flex align-items-center gap-2" onclick="addSub(${taskCounter})">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; box-shadow: 0 2px 5px rgba(67, 97, 238, 0.4);">
                                <i class="bi bi-plus fs-14"></i>
                            </div>
                            <span class="text-primary" style="font-size: 11px; letter-spacing: 0.5px;">ADD ITEM</span>
                        </button>
                    </div>
                </div>`;
            wrapper.appendChild(div);
        }

        function addSub(groupId) {
            const list = document.getElementById(`sublist_${groupId}`);
            const row = document.createElement('div');
            row.className = 'subtask-row mb-3 d-flex align-items-center gap-3 animate__animated animate__fadeInLeft';
            row.innerHTML = `
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px;">
                    <i class="bi bi-check2 fs-14"></i>
                </div>
                <input type="text" name="subtasks[${groupId}][]" class="form-control border-0 bg-white shadow-sm py-2 px-3 rounded-3 fs-14 fw-500" placeholder="Next step..." required>
                <button type="button" class="btn btn-sm btn-soft-danger rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;" onclick="this.parentElement.remove()">
                    <i class="bi bi-x fs-16"></i>
                </button>`;
            list.appendChild(row);
        }
    </script>
</body>

</html>