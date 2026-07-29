<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'config.php';
require 'functions.php';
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
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --crm-blue: #4361ee;
            --crm-indigo: #6366f1;
            --sidebar-width: 260px;
            --footer-height: 60px;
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

        /* Glassmorphism Cards */
        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.6) !important;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
            height: 100%;
        }
        .glass-card:hover {
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.08);
            transform: translateY(-4px);
        }

        .task-card.status-not-started { border-top: 6px solid #ef4444 !important; }
        .task-card.status-in-progress { border-top: 6px solid #3b82f6 !important; }
        .task-card.status-done { border-top: 6px solid #22c55e !important; }

        /* Subtask Row - Modern Checklist */
        .subtask-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 18px;
            margin-bottom: 12px;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            border: 1px solid #f1f5f9;
            transition: all 0.2s ease;
        }
        .subtask-row:hover {
            border-color: var(--crm-blue);
            background: #fcfdfe;
        }
        
        .subtask-row.st-done { background: #f0fdf4; border-color: #dcfce7; }
        .subtask-row.st-done .subtask-name { text-decoration: line-through; color: #94a3b8; }

        /* Status Toggle Buttons */
        .status-toggle-btn {
            border: none;
            border-radius: 20px;
            padding: 6px 14px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.2s;
            cursor: pointer;
        }
        .status-toggle-btn.st-not-started { background: #fee2e2; color: #dc2626; }
        .status-toggle-btn.st-in-progress { background: #dbeafe; color: #2563eb; box-shadow: 0 0 15px rgba(37, 99, 235, 0.2); }
        .status-toggle-btn.st-done { background: #dcfce7; color: #16a34a; }

        .progress-indicator {
            height: 6px;
            border-radius: 3px;
            background: #f1f5f9;
            margin: 15px 0;
            overflow: hidden;
        }
        .progress-bar-fill { height: 100%; transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1); }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }
        .pulse-active { animation: pulse 2s infinite; }

        @media (max-width: 991px) { .nxl-container { margin-left: 0 !important; } }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; include 'navbar.php'; ?>
    
    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <div class="d-flex align-items-center justify-content-between mb-4 px-2">
                <div>
                    <h3 class="fw-800 text-dark-blue mb-0">Daily Workflow</h3>
                    <p class="text-muted small mb-0 fw-500">Track and update your assigned tasks for today</p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-white px-4 py-2 rounded-pill shadow-sm border small fw-bold text-dark">
                        <i class="bi bi-calendar-check text-primary me-2"></i><?= date('l, d M Y') ?>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Automation Tasks Section -->
                <?php if (!empty($tasks)): ?>
                    <div class="col-12"><h5 class="fw-800 text-muted small text-uppercase mb-3 px-2" style="letter-spacing: 1px;">Automation Pipeline</h5></div>
                    <?php foreach ($tasks as $task): 
                        $subtasks = [];
                        foreach (preg_split('/\r\n|\r|\n/', $task['description']) as $line) {
                            $line = trim($line);
                            if (strlen($line) > 0) $subtasks[] = $line;
                        }
                        $total = count($subtasks);
                        $states = parseSubtaskStates($task['completed_subtasks'], $total);
                        $overall = calcOverallStatus($states, $total);
                    ?>
                        <div class="col-lg-6 col-xl-4">
                            <div class="glass-card task-card status-<?= $overall['class'] ?> p-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="fw-700 text-dark-blue mb-0"><?= htmlspecialchars($task['name']) ?></h5>
                                    <span class="badge rounded-pill bg-light text-dark-blue border small px-3 py-2 fw-bold" style="font-size: 10px;">
                                        <?= $overall['done'] ?>/<?= $total ?>
                                    </span>
                                </div>
                                
                                <div class="progress-indicator">
                                    <div class="progress-bar-fill bg-primary" style="width: <?= ($overall['done']/$total)*100 ?>%"></div>
                                </div>

                                <div class="subtask-list mt-3">
                                    <?php foreach ($subtasks as $idx => $stName): 
                                        $stState = $states[(string)$idx] ?? 'not_started';
                                        $stClass = str_replace('_', '-', $stState);
                                    ?>
                                        <div class="subtask-row st-<?= $stClass ?>">
                                            <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                                                <div class="flex-shrink-0">
                                                    <?php if($stState === 'done'): ?>
                                                        <i class="bi bi-check-circle-fill text-success"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-circle text-muted"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="subtask-name fs-13 fw-600 text-truncate"><?= htmlspecialchars($stName) ?></span>
                                            </div>
                                            <button class="status-toggle-btn st-<?= $stClass ?> <?= $stState === 'in_progress' ? 'pulse-active' : '' ?>" 
                                                    onclick="toggleSubStatus('<?= $task['tid'] ?>', '<?= $idx ?>', this)">
                                                <?= str_replace('_', ' ', $stState) ?>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <!-- Regular Tasks Section -->
                <?php if (!empty($regularTasks)): ?>
                    <div class="col-12 mt-5"><h5 class="fw-800 text-muted small text-uppercase mb-3 px-2" style="letter-spacing: 1px;">One-Time Assignments</h5></div>
                    <?php foreach ($regularTasks as $task): 
                        $id = $task['id'];
                        $subs = $regSubtasks[$id] ?? [];
                        $total = count($subs);
                        $done = 0; $ip = 0;
                        foreach($subs as $s) { if($s['is_done'] == 1) $done++; }
                        $overallClass = ($done >= $total && $total > 0) ? 'done' : (($done > 0) ? 'in-progress' : 'not-started');
                    ?>
                        <div class="col-lg-6 col-xl-4">
                            <div class="glass-card task-card status-<?= $overallClass ?> p-4">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="fw-700 text-dark-blue mb-0"><?= htmlspecialchars($task['task_title']) ?></h5>
                                    <?php if($total > 0): ?>
                                        <span class="badge rounded-pill bg-light text-dark-blue border small px-3 py-2 fw-bold" style="font-size: 10px;">
                                            <?= $done ?>/<?= $total ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="fs-11 text-muted mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-clock"></i> Due: <?= date('d M', strtotime($task['task_date'])) ?>
                                </div>
                                
                                <?php if($total > 0): ?>
                                <div class="progress-indicator">
                                    <div class="progress-bar-fill bg-primary" style="width: <?= ($done/$total)*100 ?>%"></div>
                                </div>

                                <div class="subtask-list mt-3">
                                    <?php foreach ($subs as $s): 
                                        $stClass = $s['is_done'] ? 'done' : 'not-started';
                                    ?>
                                        <div class="subtask-row st-<?= $stClass ?>">
                                            <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                                                <div class="flex-shrink-0">
                                                    <?php if($s['is_done']): ?>
                                                        <i class="bi bi-check-circle-fill text-success"></i>
                                                    <?php else: ?>
                                                        <i class="bi bi-circle text-muted"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="subtask-name fs-13 fw-600 text-truncate"><?= htmlspecialchars($s['title']) ?></span>
                                            </div>
                                            <button class="status-toggle-btn st-<?= $stClass ?>" 
                                                    onclick="toggleRegSubStatus('<?= $s['id'] ?>', '<?= $id ?>', this)">
                                                <?= $s['is_done'] ? 'Done' : 'Not Started' ?>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php else: ?>
                                    <div class="p-3 bg-light rounded-3 text-center small text-muted">No subtasks defined</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php include 'footer.php'; ?>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script>
    // Automation Subtask Toggle
    async function toggleSubStatus(tid, subIdx, btn) {
        if (btn.classList.contains('loading')) return;
        btn.classList.add('loading');
        
        try {
            const response = await fetch('update-subtask.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `tid=${tid}&sub_idx=${subIdx}`
            });
            const data = await response.json();
            if (data.success) location.reload();
            else alert('Error updating status: ' + data.message);
        } catch (e) {
            console.error(e);
            alert('Request failed');
        } finally {
            btn.classList.remove('loading');
        }
    }

    // Regular Subtask Toggle
    async function toggleRegSubStatus(subId, taskId, btn) {
        if (btn.classList.contains('loading')) return;
        btn.classList.add('loading');
        
        try {
            const response = await fetch('update-reg-subtask.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `sub_id=${subId}&task_id=${taskId}`
            });
            const data = await response.json();
            if (data.success) location.reload();
            else alert('Error updating status: ' + data.message);
        } catch (e) {
            console.error(e);
            alert('Request failed');
        } finally {
            btn.classList.remove('loading');
        }
    }
    </script>
</body>
</html>
