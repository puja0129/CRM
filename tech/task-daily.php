<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../config.php';
require '../functions.php';
requireLogin();

$current_sid = $_SESSION['id'] ?? null;
$today = date('Y-m-d');

if (!$current_sid) {
    die("Error: User session not found. Please log in again.");
}

// --- Fetch Automation Tasks ---
try {
    $stmt = $pdo->prepare("
        SELECT tm.tid, tm.name, tm.description,
        IFNULL(td.status, 'Not Started') as current_status,
        td.completed_subtasks
        FROM task_master tm
        LEFT JOIN task_daily td ON tm.tid = td.tid AND td.completed_date = ? AND td.sid = ?
        WHERE tm.sid = ? AND tm.active = 1
    ");
    $stmt->execute([$today, $current_sid, $current_sid]);
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("SQL Error: " . $e->getMessage());
}

// --- Fetch Regular Tasks assigned to this user ---
try {
    $regStmt = $pdo->prepare("
        SELECT t.id, t.task_title, t.task_date, t.status, t.description, t.assigned_date, t.completed_date
        FROM tasks t
        WHERE t.assigned_to = ?
          AND (t.file_name IS NULL OR t.file_name NOT LIKE 'AUTO\_TID\_%')
          AND t.status != 'Done'
        ORDER BY t.task_date ASC, t.created_at DESC
    ");
    $regStmt->execute([$current_sid]);
    $regularTasks = $regStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $regularTasks = [];
}

// Fetch subtasks for all regular tasks
$regSubtasks = [];
if (!empty($regularTasks)) {
    $regIds = array_column($regularTasks, 'id');
    $ph = implode(',', array_fill(0, count($regIds), '?'));
    $subStmt = $pdo->prepare("SELECT id, task_id, title, is_done FROM subtasks WHERE task_id IN ($ph) ORDER BY id ASC");
    $subStmt->execute($regIds);
    foreach ($subStmt->fetchAll(PDO::FETCH_ASSOC) as $sub) {
        $regSubtasks[$sub['task_id']][] = $sub;
    }
}

// Helper: parse subtask states from JSON or old comma format
function parseSubtaskStates($completed_subtasks, $total) {
    $states = [];
    if (!empty($completed_subtasks)) {
        $decoded = json_decode($completed_subtasks, true);
        if (is_array($decoded)) {
            $states = $decoded;
        } else {
            // Old comma-separated format = all listed are "done"
            foreach (explode(',', $completed_subtasks) as $v) {
                $v = trim($v);
                if ($v !== '' && ctype_digit($v)) {
                    $states[$v] = 'done';
                }
            }
        }
    }
    return $states;
}

// Helper: calculate overall status from subtask states
function calcOverallStatus($states, $total) {
    $done = 0; $in_progress = 0;
    for ($i = 0; $i < $total; $i++) {
        $st = $states[(string)$i] ?? 'not_started';
        if ($st === 'done') $done++;
        elseif ($st === 'in_progress') $in_progress++;
    }
    if ($done >= $total) return ['status' => 'Done', 'class' => 'done', 'done' => $done, 'ip' => $in_progress];
    if ($done > 0 || $in_progress > 0) return ['status' => 'In Progress', 'class' => 'in-progress', 'done' => $done, 'ip' => $in_progress];
    return ['status' => 'Not Started', 'class' => 'not-started', 'done' => $done, 'ip' => $in_progress];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Workflow | CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png" />
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <style>
        :root {
            --sidebar-width: 260px;
            --footer-height: 60px;
        }
        .nxl-container {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-bottom: var(--footer-height) !important;
            transition: all 0.3s ease;
        }
        .nxl-content { flex: 1 0 auto; }
        @media (max-width: 991px) {
            .nxl-container { margin-left: 0 !important; }
        }

        /* Task Card Styles */
        .task-card {
            border-radius: 16px;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .task-card.status-not-started { border-left: 5px solid #ef4444; }
        .task-card.status-in-progress { border-left: 5px solid #3b82f6; }
        .task-card.status-done { border-left: 5px solid #22c55e; background: #f0fdf4; }

        /* Badge Colors */
        .badge-not-started { background: #fef2f2; color: #dc2626; }
        .badge-in-progress { background: #eff6ff; color: #2563eb; }
        .badge-done { background: #f0fdf4; color: #16a34a; }

        /* Subtask Row */
        .subtask-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            margin-bottom: 8px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            background: #fff;
            transition: all 0.3s ease;
        }
        .subtask-row.st-not-started { border-left: 3px solid #ef4444; }
        .subtask-row.st-in-progress { border-left: 3px solid #3b82f6; background: #f8faff; }
        .subtask-row.st-done { 
            border-left: 3px solid #22c55e; 
            background: #f0fdf4; 
            opacity: 0.8;
        }
        .subtask-row.st-done .subtask-name { 
            text-decoration: line-through; 
            color: #9ca3af; 
        }

        /* Status Toggle Button */
        .status-toggle-btn {
            border: none;
            border-radius: 8px;
            padding: 5px 14px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        .status-toggle-btn.st-not-started {
            background: #fee2e2;
            color: #dc2626;
        }
        .status-toggle-btn.st-not-started:hover {
            background: #fecaca;
            transform: scale(1.05);
        }
        .status-toggle-btn.st-in-progress {
            background: #dbeafe;
            color: #2563eb;
        }
        .status-toggle-btn.st-in-progress:hover {
            background: #bfdbfe;
            transform: scale(1.05);
        }
        .status-toggle-btn.st-done {
            background: #dcfce7;
            color: #16a34a;
        }
        .status-toggle-btn.st-done:hover {
            background: #bbf7d0;
            cursor: pointer;
            transform: scale(1.05);
        }

        /* Task Overall Footer */
        .task-footer {
            border-radius: 0 0 14px 14px;
            padding: 12px 18px;
            font-weight: 600;
            font-size: 13px;
            text-align: center;
        }
        .task-footer.ft-not-started { background: #fef2f2; color: #dc2626; }
        .task-footer.ft-in-progress { background: #eff6ff; color: #2563eb; }
        .task-footer.ft-done { background: #dcfce7; color: #16a34a; }

        /* Pulse animation for in-progress */
        @keyframes pulse-btn {
            0%, 100% { box-shadow: 0 0 0 0 rgba(59,130,246,0.3); }
            50% { box-shadow: 0 0 0 6px rgba(59,130,246,0); }
        }
        .status-toggle-btn.st-in-progress {
            animation: pulse-btn 2s infinite;
        }

        /* Loading spinner on button */
        .status-toggle-btn.loading {
            pointer-events: none;
            opacity: 0.6;
        }
    </style>
</head>
<body>
    <?php include '../sidebar.php'; include '../navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content p-4">
            <div class="page-header d-flex justify-content-between align-items-center mb-4 p-3 bg-white shadow-sm rounded-3">
                <div>
                    <h4 class="fw-bold mb-0 text-primary">Daily Workflow</h4>
                    <p class="text-muted mb-0 small">Click the status button on each subtask to change its status</p>
                </div>
                <div class="badge bg-light text-dark border p-2 px-3"><?= date('l, d M Y') ?></div>
            </div>

            <div class="row">
                <?php if (!empty($tasks)): ?>
                    <?php foreach ($tasks as $task): 
                        $subtasks = [];
                        foreach (preg_split('/\r\n|\r|\n/', $task['description']) as $line) {
                            $line = trim($line);
                            if (strlen($line) > 0) $subtasks[] = $line;
                        }
                        $total = count($subtasks);
                        if ($total === 0) $total = 1;

                        $subtask_states = parseSubtaskStates($task['completed_subtasks'], $total);
                        $overall = calcOverallStatus($subtask_states, $total);
                    ?>
                        <div class="col-md-6 col-xl-4 mb-4">
                            <div class="card task-card status-<?= $overall['class'] ?>" 
                                 id="card-<?= $task['tid'] ?>"
                                 data-tid="<?= $task['tid'] ?>"
                                 data-total="<?= $total ?>">
                                
                                <!-- Card Header -->
                                <div class="card-body pb-2">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge badge-<?= $overall['class'] ?> text-uppercase fw-bold p-2 px-3 rounded-pill status-badge" style="font-size: 10px;">
                                            <i class="bi bi-circle-fill me-1" style="font-size: 8px;"></i> <?= $overall['status'] ?>
                                        </span>
                                        <small class="text-muted" style="font-size: 10px;">
                                            <i class="bi bi-check2-circle me-1"></i>
                                            <span class="done-num"><?= $overall['done'] ?></span>/<?= $total ?> Done
                                        </small>
                                    </div>
                                    <h6 class="fw-bold text-dark mt-2 mb-3"><?= htmlspecialchars($task['name']) ?></h6>
                                    
                                    <!-- Progress Bar -->
                                    <?php 
                                        $perc = ($total > 0) ? ($overall['done'] / $total) * 100 : 0; 
                                        $halfPerc = ($total > 0) ? (($overall['done'] + $overall['ip'] * 0.5) / $total) * 100 : 0;
                                    ?>
                                    <div class="progress mb-3" style="height: 5px; border-radius: 10px;">
                                        <div class="progress-bar bg-success" style="width: <?= $perc ?>%"></div>
                                        <div class="progress-bar bg-primary bg-opacity-50" style="width: <?= $halfPerc - $perc ?>%"></div>
                                    </div>
                                </div>

                                <!-- Subtask List -->
                                <div class="px-3 pb-2">
                                    <?php foreach ($subtasks as $idx => $name): 
                                        $st = $subtask_states[(string)$idx] ?? 'not_started';
                                        $stLabel = ['not_started' => 'Not Started', 'in_progress' => 'In Progress', 'done' => 'Done'];
                                        $stIcon = ['not_started' => 'bi-circle', 'in_progress' => 'bi-arrow-repeat', 'done' => 'bi-check-circle-fill'];
                                    ?>
                                        <div class="subtask-row st-<?= str_replace('_', '-', $st) ?>" 
                                             id="subtask-<?= $task['tid'] ?>-<?= $idx ?>">
                                            <div class="d-flex align-items-center">
                                                <input type="checkbox" class="form-check-input me-2 subtask-checkbox" 
                                                       <?= ($st !== 'not_started') ? 'checked' : '' ?> 
                                                       disabled
                                                       style="opacity: <?= ($st === 'done') ? '0.6' : '1' ?>; pointer-events: none;">
                                                <span class="subtask-name small fw-medium"><?= htmlspecialchars(trim($name)) ?></span>
                                            </div>
                                            <button class="status-toggle-btn st-<?= str_replace('_', '-', $st) ?>"
                                                    data-tid="<?= $task['tid'] ?>"
                                                    data-index="<?= $idx ?>"
                                                    data-state="<?= $st ?>"
                                                    <?= ($st === 'done') ? 'disabled' : '' ?>
                                                    onclick="toggleSubtask(this)">
                                                <?= $stLabel[$st] ?>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Task Footer -->
                                <div class="task-footer ft-<?= $overall['class'] ?>" id="footer-<?= $task['tid'] ?>">
                                    <?php if ($overall['status'] === 'Done'): ?>
                                        ✅ All Subtasks Completed — <a href="#" onclick="enableEditMode('<?= $task['tid'] ?>'); return false;" style="color: inherit; text-decoration: underline; cursor: pointer;">You can edit this task</a>
                                    <?php elseif ($overall['status'] === 'In Progress'): ?>
                                        🔄 <?= $overall['done'] ?> Done, <?= $overall['ip'] ?> In Progress
                                    <?php else: ?>
                                        ⏳ No subtasks started yet
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center mt-5"><p class="text-muted">No active tasks found for today.</p></div>
                <?php endif; ?>
            </div>

            <!-- ===== REGULAR TASKS SECTION ===== -->
            <?php if (!empty($regularTasks)): ?>
            <div class="mt-5 mb-3 d-flex align-items-center justify-content-between">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="bi bi-list-task me-2 text-primary"></i>My Assigned Tasks
                    <span class="badge bg-primary ms-1"><?= count($regularTasks) ?></span>
                </h5>
                <a href="../tasks-add.php" class="btn btn-sm btn-outline-primary rounded-pill"><i class="bi bi-plus-lg"></i> Add Task</a>
            </div>
            <div class="row">
                <?php foreach ($regularTasks as $rt):
                    $rtId    = $rt['id'];
                    $rtSubs  = $regSubtasks[$rtId] ?? [];
                    $rtTotal = count($rtSubs);
                    $rtDone  = 0;
                    foreach ($rtSubs as $s) { if ($s['is_done']) $rtDone++; }

                    // Determine overall status from subtasks (if any)
                    if ($rtTotal > 0) {
                        if ($rtDone >= $rtTotal)           $rtOverallClass = 'done';
                        elseif ($rtDone > 0)               $rtOverallClass = 'in-progress';
                        else                               $rtOverallClass = 'not-started';
                    } else {
                        // No subtasks — use task status field
                        $rtOverallClass = ($rt['status'] == 'Done') ? 'done' : (($rt['status'] == 'In progress') ? 'in-progress' : 'not-started');
                    }
                    $rtStatusLabel = ['done' => 'Done', 'in-progress' => 'In Progress', 'not-started' => 'Not Started'][$rtOverallClass];
                    $rtPerc = ($rtTotal > 0) ? ($rtDone / $rtTotal) * 100 : (($rtOverallClass === 'done') ? 100 : 0);
                    $isPast = strtotime($rt['task_date']) < strtotime($today);
                ?>
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card task-card status-<?= $rtOverallClass ?>" id="reg-card-<?= $rtId ?>" data-rtid="<?= $rtId ?>" data-total="<?= $rtTotal ?>">

                        <!-- Card Header -->
                        <div class="card-body pb-2">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge badge-<?= $rtOverallClass ?> text-uppercase fw-bold p-2 px-3 rounded-pill" style="font-size:10px;">
                                    <i class="bi bi-circle-fill me-1" style="font-size:8px;"></i> <?= $rtStatusLabel ?>
                                </span>
                                <div class="d-flex gap-1 align-items-center">
                                    <?php if ($isPast && $rtOverallClass !== 'done'): ?>
                                    <span class="badge bg-danger" style="font-size:9px;"><i class="bi bi-exclamation-circle"></i> Overdue</span>
                                    <?php endif; ?>
                                    <small class="text-muted" style="font-size:10px;">
                                        <i class="bi bi-calendar3 me-1"></i><?= date('d M', strtotime($rt['task_date'])) ?>
                                    </small>
                                </div>
                            </div>
                            <!-- Assigned Date -->
                            <?php if (!empty($rt['assigned_date'])): ?>
                            <div class="mt-1">
                                <small class="text-muted" style="font-size:10px;">
                                    <i class="bi bi-calendar-plus me-1 text-success"></i> Assigned: <strong><?= date('d M Y', strtotime($rt['assigned_date'])) ?></strong>
                                </small>
                            </div>
                            <?php endif; ?>
                            <h6 class="fw-bold text-dark mt-2 mb-1"><?= htmlspecialchars($rt['task_title']) ?></h6>
                            <?php if ($rtTotal > 0): ?>
                            <small class="text-muted"><i class="bi bi-check2-circle me-1"></i><span class="reg-done-num-<?= $rtId ?>"><?= $rtDone ?></span>/<?= $rtTotal ?> Done</small>
                            <?php endif; ?>

                            <!-- Progress Bar -->
                            <div class="progress mt-2 mb-1" style="height:5px; border-radius:10px;">
                                <div class="progress-bar bg-success reg-prog-<?= $rtId ?>" style="width:<?= $rtPerc ?>%"></div>
                            </div>

                            <!-- Edit / Delete actions -->
                            <div class="d-flex gap-2 mt-2">
                                <a href="../tasks-edit.php?id=<?= $rtId ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:11px;"><i class="bi bi-pencil"></i> Edit</a>
                                <a href="javascript:void(0)" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:11px;" onclick="confirmAction(event, {type: 'link', target: '../task_delete.php?id=<?= $rtId ?>&type=regular', title: 'Delete Task?', text: 'Are you sure you want to delete this task?'})"><i class="bi bi-trash"></i> Delete</a>
                            </div>
                        </div>

                        <!-- Subtask List -->
                        <?php if (!empty($rtSubs)): ?>
                        <div class="px-3 pb-2">
                            <?php foreach ($rtSubs as $sub):
                                $subVal = (int)$sub['is_done']; // 0=not started, 2=in progress, 1=done
                                if ($subVal === 2) { $subSt = 'in-progress'; $subLabel = 'In Progress'; }
                                elseif ($subVal === 1) { $subSt = 'done'; $subLabel = 'Done'; }
                                else { $subSt = 'not-started'; $subLabel = 'Not Started'; }
                            ?>
                            <div class="subtask-row st-<?= $subSt ?>" id="reg-sub-<?= $sub['id'] ?>">
                                <div class="d-flex align-items-center">
                                    <input type="checkbox" class="form-check-input me-2"
                                           <?= ($subVal >= 1) ? 'checked' : '' ?> disabled
                                           style="opacity:<?= ($subVal === 1) ? '0.6' : '1' ?>; pointer-events:none;">
                                    <span class="subtask-name small fw-medium"><?= htmlspecialchars($sub['title']) ?></span>
                                </div>
                                <button class="status-toggle-btn st-<?= $subSt ?>"
                                        data-subid="<?= $sub['id'] ?>"
                                        data-rtid="<?= $rtId ?>"
                                        data-state="<?= $subSt ?>"
                                        onclick="toggleRegSubtask(this)">
                                    <?= $subLabel ?>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <!-- No subtasks: 3-state status toggle -->
                        <div class="px-3 pb-2">
                            <button class="status-toggle-btn st-<?= $rtOverallClass ?> w-100"
                                    id="task-status-btn-<?= $rtId ?>"
                                    data-rtid="<?= $rtId ?>"
                                    data-state="<?= $rtOverallClass ?>"
                                    onclick="toggleTaskStatus(this)">
                                <i class="bi bi-arrow-right-circle me-1"></i> <?= $rtStatusLabel ?>
                            </button>
                        </div>
                        <?php endif; ?>

                        <!-- Card Footer -->
                        <div class="task-footer ft-<?= $rtOverallClass ?>" id="reg-footer-<?= $rtId ?>">
                            <?php if ($rtOverallClass === 'done'): ?>
                                ✅ All done!
                            <?php elseif ($rtTotal > 0): ?>
                                ⏳ <?= $rtDone ?>/<?= $rtTotal ?> subtasks done
                            <?php else: ?>
                                📋 <?= date('d M Y', strtotime($rt['task_date'])) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>


        </div>
    </main>

    <?php include '../footer.php'; ?>

    <script src="../assets/vendors/js/vendors.min.js"></script>
    <script src="../assets/js/common-init.min.js"></script>
    <script src="../assets/js/theme-custom.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
    function toggleSubtask(btn) {
        const tid = btn.dataset.tid;
        const index = btn.dataset.index;
        const currentState = btn.dataset.state;
        
        // Block if button is disabled (Done state)
        if (btn.disabled) return;

        // Show loading
        btn.classList.add('loading');
        const originalText = btn.textContent;
        btn.textContent = '⏳...';

        // Send AJAX
        const formData = new FormData();
        formData.append('tid', tid);
        formData.append('subtask_index', index);

        fetch('save-subtask-ajax.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) { 
                const newState = data.subtask_state;
                const card = document.getElementById('card-' + tid);
                const row = document.getElementById('subtask-' + tid + '-' + index);
                const checkbox = row.querySelector('.subtask-checkbox');
                const nameEl = row.querySelector('.subtask-name');

                // Update subtask row
                row.className = 'subtask-row st-' + newState.replace('_', '-');
                
                // Update button
                btn.classList.remove('loading', 'st-not-started', 'st-in-progress', 'st-done');
                btn.classList.add('st-' + newState.replace('_', '-'));
                btn.dataset.state = newState;

                if (newState === 'in_progress') {
                    btn.textContent = 'In Progress';
                    if (checkbox) { checkbox.checked = true; checkbox.style.opacity = '1'; }
                    nameEl.style.textDecoration = 'none';
                    nameEl.style.color = '';
                    btn.disabled = false;
                } else if (newState === 'done') {
                    btn.textContent = 'Done';
                    if (checkbox) { checkbox.checked = true; checkbox.style.opacity = '0.6'; }
                    nameEl.style.textDecoration = 'line-through';
                    nameEl.style.color = '#9ca3af';
                    btn.disabled = false;
                }

                // Update card overall status
                updateCardStatus(card, data);
            } else {
                btn.textContent = originalText;
                btn.classList.remove('loading');
                alert('Error: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(err => {
            btn.textContent = originalText;
            btn.classList.remove('loading');
            alert('Network error: ' + err.message);
        });
    }

    function updateCardStatus(card, data) {
        const tid = card.dataset.tid;
        
        // Update done counter
        const doneNum = card.querySelector('.done-num');
        if (doneNum) doneNum.textContent = data.done_count;

        // Update progress bar
        const progressBars = card.querySelectorAll('.progress-bar');
        const total = parseInt(card.dataset.total);
        if (progressBars.length >= 2) {
            const donePerc = (data.done_count / total) * 100;
            const ipPerc = (data.in_progress_count * 0.5 / total) * 100;
            progressBars[0].style.width = donePerc + '%';
            progressBars[1].style.width = ipPerc + '%';
        }

        // Update status badge
        const badge = card.querySelector('.status-badge');
        const statusClass = data.task_status === 'Done' ? 'done' : 
                           (data.task_status === 'In Progress' ? 'in-progress' : 'not-started');
        if (badge) {
            badge.className = 'badge text-uppercase fw-bold p-2 px-3 rounded-pill status-badge badge-' + statusClass;
            badge.innerHTML = '<i class="bi bi-circle-fill me-1" style="font-size: 8px;"></i> ' + data.task_status;
        }

        // Update card border
        card.classList.remove('status-not-started', 'status-in-progress', 'status-done');
        card.classList.add('status-' + statusClass);

        // Update footer
        const footer = document.getElementById('footer-' + tid);
        if (footer) {
            footer.className = 'task-footer ft-' + statusClass;
            if (data.task_status === 'Done') {
                footer.innerHTML = '✅ All Subtasks Completed — <a href="#" onclick="enableEditMode(\'' + tid + '\'); return false;" style="color: inherit; text-decoration: underline; cursor: pointer;">You can edit this task</a>';
                // Disable all Done buttons in this card
                card.querySelectorAll('.status-toggle-btn').forEach(b => {
                    if (b.dataset.state === 'done') b.disabled = true;
                });
                card.style.transform = 'scale(1.02)';
                setTimeout(() => card.style.transform = '', 300);
            } else if (data.task_status === 'In Progress') {
                footer.innerHTML = '🔄 ' + data.done_count + ' Done, ' + data.in_progress_count + ' In Progress';
            } else {
                footer.innerHTML = '⏳ No subtasks started yet';
            }
        }
    }

    function enableEditMode(tid) {
        confirmAction(null, {
            title: 'Edit This Task?',
            text: 'Are you sure you want to change the status of subtasks?',
            confirmColor: '#3b82f6',
            confirmText: 'Yes, Edit',
            cancelText: 'No, Cancel',
            onConfirm: function() {
                const card = document.getElementById('card-' + tid);
                if (!card) return;
                card.querySelectorAll('.status-toggle-btn').forEach(btn => {
                    if (btn.dataset.state === 'done') {
                        btn.disabled = false;
                        btn.style.cursor = 'pointer';
                    }
                });
                const footer = document.getElementById('footer-' + tid);
                if (footer) {
                    footer.innerHTML = '✏️ Editing mode — Click subtask buttons to change status';
                    footer.className = 'task-footer ft-in-progress';
                }
                Swal.fire({ title: 'Edit Mode Enabled!', text: 'You can now change subtask statuses.', icon: 'success', timer: 1500, showConfirmButton: false });
            }
        });
    }

    // Toggle individual subtask: Not Started → In Progress → Done
    function toggleRegSubtask(btn) {
        const subId = btn.dataset.subid;
        const rtId  = btn.dataset.rtid;
        const card  = document.getElementById('reg-card-' + rtId);
        const row   = document.getElementById('reg-sub-' + subId);
        const total = parseInt(card.dataset.total);

        btn.classList.add('loading');
        btn.textContent = '⏳...';

        fetch('update-reg-subtask.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'sub_id=' + subId + '&task_id=' + rtId
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { btn.textContent = 'Error'; btn.classList.remove('loading'); return; }

            const newState = data.new_state; // 'not_started', 'in_progress', 'done'
            const stCss = newState.replace('_', '-');
            const stLabel = {not_started: 'Not Started', in_progress: 'In Progress', done: 'Done'}[newState];

            // Update subtask row
            row.className = 'subtask-row st-' + stCss;
            const cb = row.querySelector('input[type=checkbox]');
            if (cb) {
                cb.checked = (newState !== 'not_started');
                cb.style.opacity = (newState === 'done') ? '0.6' : '1';
            }
            const nameEl = row.querySelector('.subtask-name');
            if (nameEl) {
                nameEl.style.textDecoration = (newState === 'done') ? 'line-through' : 'none';
                nameEl.style.color = (newState === 'done') ? '#9ca3af' : '';
            }

            btn.classList.remove('loading', 'st-not-started', 'st-in-progress', 'st-done');
            btn.classList.add('st-' + stCss);
            btn.dataset.state = stCss;
            btn.textContent = stLabel;

            // Update progress
            const doneCount = data.done_count;
            const doneNum = card.querySelector('.reg-done-num-' + rtId);
            if (doneNum) doneNum.textContent = doneCount;
            const prog = card.querySelector('.reg-prog-' + rtId);
            if (prog) prog.style.width = (total > 0 ? (doneCount / total) * 100 : 0) + '%';

            // Update card status
            const taskStatus = data.task_status;
            const statusClass = taskStatus === 'Done' ? 'done' : (taskStatus === 'In progress' ? 'in-progress' : 'not-started');
            const statusLabel = taskStatus === 'Done' ? 'Done' : (taskStatus === 'In progress' ? 'In Progress' : 'Not Started');

            card.classList.remove('status-not-started', 'status-in-progress', 'status-done');
            card.classList.add('status-' + statusClass);

            const badge = card.querySelector('.badge.text-uppercase');
            if (badge) {
                badge.className = 'badge badge-' + statusClass + ' text-uppercase fw-bold p-2 px-3 rounded-pill';
                badge.innerHTML = '<i class="bi bi-circle-fill me-1" style="font-size:8px;"></i> ' + statusLabel;
            }

            const footer = document.getElementById('reg-footer-' + rtId);
            if (footer) {
                footer.className = 'task-footer ft-' + statusClass;
                if (taskStatus === 'Done') {
                    footer.innerHTML = '✅ All done!';
                    card.style.transform = 'scale(1.02)';
                    setTimeout(() => card.style.transform = '', 300);
                    setTimeout(() => {
                        const col = card.closest('.col-md-6');
                        if (col) {
                            col.style.transition = 'all 0.5s ease';
                            col.style.opacity = '0';
                            setTimeout(() => col.remove(), 500);
                        }
                    }, 2000);
                } else {
                    footer.innerHTML = '⏳ ' + doneCount + '/' + total + ' subtasks done';
                }
            }
        })
        .catch(err => { btn.textContent = 'Error'; btn.classList.remove('loading'); });
    }

    // Toggle task status (no subtasks): Not Started → In Progress → Done
    function toggleTaskStatus(btn) {
        if (btn.disabled) return;
        const rtId = btn.dataset.rtid;
        const card = document.getElementById('reg-card-' + rtId);

        btn.classList.add('loading');
        btn.textContent = '⏳...';

        fetch('mark-task-done.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'task_id=' + rtId
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { btn.textContent = 'Error'; btn.classList.remove('loading'); return; }

            const newStatus = data.new_status;
            const statusClass = newStatus === 'Done' ? 'done' : (newStatus === 'In progress' ? 'in-progress' : 'not-started');

            // Update button
            btn.classList.remove('loading', 'st-not-started', 'st-in-progress', 'st-done');
            btn.classList.add('st-' + statusClass);
            btn.dataset.state = statusClass;
            btn.innerHTML = '<i class="bi bi-arrow-right-circle me-1"></i> ' + (newStatus === 'In progress' ? 'In Progress' : newStatus);
            btn.disabled = false;

            // Update card
            card.classList.remove('status-not-started', 'status-in-progress', 'status-done');
            card.classList.add('status-' + statusClass);

            const badge = card.querySelector('.badge.text-uppercase');
            if (badge) {
                badge.className = 'badge badge-' + statusClass + ' text-uppercase fw-bold p-2 px-3 rounded-pill';
                badge.innerHTML = '<i class="bi bi-circle-fill me-1" style="font-size:8px;"></i> ' + (newStatus === 'In progress' ? 'In Progress' : newStatus);
            }

            // Update progress bar
            const prog = card.querySelector('.progress-bar');
            if (prog) prog.style.width = (newStatus === 'Done' ? '100' : (newStatus === 'In progress' ? '50' : '0')) + '%';

            const footer = document.getElementById('reg-footer-' + rtId);
            if (footer) {
                footer.className = 'task-footer ft-' + statusClass;
                if (newStatus === 'Done') {
                    footer.innerHTML = '✅ Completed on ' + new Date().toLocaleDateString('en-GB', {day:'2-digit', month:'short', year:'numeric'});
                    card.style.transform = 'scale(1.02)';
                    setTimeout(() => card.style.transform = '', 300);
                    setTimeout(() => {
                        const col = card.closest('.col-md-6');
                        if (col) {
                            col.style.transition = 'all 0.5s ease';
                            col.style.opacity = '0';
                            setTimeout(() => col.remove(), 500);
                        }
                    }, 2000);
                } else if (newStatus === 'In progress') {
                    footer.innerHTML = '🔄 In Progress';
                } else {
                    footer.innerHTML = '📋 ' + new Date().toLocaleDateString('en-GB', {day:'2-digit', month:'short', year:'numeric'});
                }
            }
        })
        .catch(err => { btn.textContent = 'Error'; btn.classList.remove('loading'); });
    }
    </script>
</body>
</html>
