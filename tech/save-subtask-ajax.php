<?php
/**
 * AJAX endpoint for toggling individual subtask status
 * States: Not Started → In Progress → Done
 * Stores subtask states as JSON in task_daily.completed_subtasks
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../config.php';
require '../functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$tid = (int)($_POST['tid'] ?? 0);
$subtask_index = (int)($_POST['subtask_index'] ?? -1);
$current_sid = $_SESSION['id'];
$today = date('Y-m-d');

if ($tid <= 0 || $subtask_index < 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Get task master info
    $stmtM = $pdo->prepare("SELECT name, description FROM task_master WHERE tid = ?");
    $stmtM->execute([$tid]);
    $m = $stmtM->fetch();
    if (!$m) throw new Exception("Task not found");

    // Count total subtasks
    $subtasks = [];
    foreach (preg_split('/\r\n|\r|\n/', $m['description']) as $line) {
        $line = trim($line);
        if (strlen($line) > 0) $subtasks[] = $line;
    }
    $total_count = count($subtasks);
    if ($total_count === 0) $total_count = 1;

    // Get existing record
    $check = $pdo->prepare("SELECT id, completed_subtasks FROM task_daily WHERE tid = ? AND sid = ? AND completed_date = ?");
    $check->execute([$tid, $current_sid, $today]);
    $row = $check->fetch();

    // Parse existing subtask states (JSON format)
    $subtask_states = [];
    if ($row && !empty($row['completed_subtasks'])) {
        $decoded = json_decode($row['completed_subtasks'], true);
        if (is_array($decoded)) {
            $subtask_states = $decoded;
        } else {
            // Migrate old comma-separated format to JSON
            foreach (explode(',', $row['completed_subtasks']) as $v) {
                $v = trim($v);
                if ($v !== '' && ctype_digit($v)) {
                    $subtask_states[$v] = 'done';
                }
            }
        }
    }

    // Toggle subtask status: Not Started → In Progress → Done → In Progress → Done...
    $current_state = $subtask_states[(string)$subtask_index] ?? 'not_started';
    if ($current_state === 'not_started') {
        $subtask_states[(string)$subtask_index] = 'in_progress';
    } elseif ($current_state === 'in_progress') {
        $subtask_states[(string)$subtask_index] = 'done';
    } elseif ($current_state === 'done') {
        $subtask_states[(string)$subtask_index] = 'in_progress';
    }

    $new_subtasks_json = json_encode($subtask_states);

    // Calculate overall task status
    $done_count = 0;
    $in_progress_count = 0;
    for ($i = 0; $i < $total_count; $i++) {
        $st = $subtask_states[(string)$i] ?? 'not_started';
        if ($st === 'done') $done_count++;
        elseif ($st === 'in_progress') $in_progress_count++;
    }

    if ($done_count >= $total_count) {
        $new_status = 'Done';
    } elseif ($done_count > 0 || $in_progress_count > 0) {
        $new_status = 'In Progress';
    } else {
        $new_status = 'Not Started';
    }

    // Save to task_daily
    if ($row) {
        $pdo->prepare("UPDATE task_daily SET completed_subtasks=?, status=? WHERE id=?")
            ->execute([$new_subtasks_json, $new_status, $row['id']]);
    } else {
        $pdo->prepare("INSERT INTO task_daily (tid, sid, completed_date, status, completed_subtasks) VALUES (?,?,?,?,?)")
            ->execute([$tid, $current_sid, $today, $new_status, $new_subtasks_json]);
    }

    // Sync with main tasks table
    $identifier = "AUTO_TID_" . $tid;
    $history_title = $m['name'] . " ($done_count/$total_count Done)";
    if ($new_status === 'Done') {
        $history_title = $m['name'] . " (Fully Completed)";
    }

    $checkP = $pdo->prepare("SELECT id FROM tasks WHERE user_id=? AND task_date=? AND file_name=?");
    $checkP->execute([$current_sid, $today, $identifier]);
    $pEntry = $checkP->fetch();

    if ($done_count > 0 || $in_progress_count > 0) {
        if ($pEntry) {
            $pdo->prepare("UPDATE tasks SET task_title=?, status=? WHERE id=?")
                ->execute([$history_title, $new_status, $pEntry['id']]);
        } else {
            $pdo->prepare("INSERT INTO tasks (task_title,user_id,task_date,status,description,created_by,assigned_to,file_name,assigned_date) VALUES (?,?,?,?,?,?,?,?,CURDATE())")
                ->execute([$history_title, $current_sid, $today, $new_status, $m['description'], 1, $current_sid, $identifier]);
        }
    }

    $pdo->commit();

    // Return individual subtask state + overall status
    echo json_encode([
        'success' => true,
        'subtask_state' => $subtask_states[(string)$subtask_index],
        'task_status' => $new_status,
        'done_count' => $done_count,
        'in_progress_count' => $in_progress_count,
        'total_count' => $total_count,
        'all_states' => $subtask_states
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
