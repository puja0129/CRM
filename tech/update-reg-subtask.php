<?php
require '../config.php';
require '../functions.php';
requireLogin();

header('Content-Type: application/json');

$sub_id  = isset($_POST['sub_id'])  ? (int)$_POST['sub_id']  : 0;
$task_id = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;

if (!$sub_id || !$task_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

try {
    // Get current state of subtask
    $curStmt = $pdo->prepare("SELECT is_done FROM subtasks WHERE id = ? AND task_id = ?");
    $curStmt->execute([$sub_id, $task_id]);
    $current = $curStmt->fetchColumn();

    if ($current === false) {
        echo json_encode(['success' => false, 'error' => 'Subtask not found']);
        exit;
    }

    // 3-state cycle: 0 (not started) → 2 (in progress) → 1 (done)
    $current = (int)$current;
    if ($current === 0) {
        $newVal = 2; // in_progress
    } elseif ($current === 2) {
        $newVal = 1; // done
    } else {
        // Already done, no change
        $newVal = 1;
    }

    $stmt = $pdo->prepare("UPDATE subtasks SET is_done = ? WHERE id = ? AND task_id = ?");
    $stmt->execute([$newVal, $sub_id, $task_id]);

    // Count states
    $cntDone = $pdo->prepare("SELECT COUNT(*) FROM subtasks WHERE task_id = ? AND is_done = 1");
    $cntDone->execute([$task_id]);
    $doneCount = (int)$cntDone->fetchColumn();

    $cntIP = $pdo->prepare("SELECT COUNT(*) FROM subtasks WHERE task_id = ? AND is_done = 2");
    $cntIP->execute([$task_id]);
    $ipCount = (int)$cntIP->fetchColumn();

    $totStmt = $pdo->prepare("SELECT COUNT(*) FROM subtasks WHERE task_id = ?");
    $totStmt->execute([$task_id]);
    $total = (int)$totStmt->fetchColumn();

    // Determine overall status
    if ($doneCount >= $total && $total > 0) {
        $newStatus = 'Done';
    } elseif ($doneCount > 0 || $ipCount > 0) {
        $newStatus = 'In progress';
    } else {
        $newStatus = 'Not started';
    }

    // Store completed_date when Done, clear if not Done
    if ($newStatus === 'Done') {
        $pdo->prepare("UPDATE tasks SET status = ?, completed_date = NOW() WHERE id = ?")->execute([$newStatus, $task_id]);
    } else {
        $pdo->prepare("UPDATE tasks SET status = ?, completed_date = NULL WHERE id = ?")->execute([$newStatus, $task_id]);
    }

    // Map new_val to state string
    $stateMap = [0 => 'not_started', 2 => 'in_progress', 1 => 'done'];

    echo json_encode([
        'success'    => true,
        'new_state'  => $stateMap[$newVal],
        'is_done'    => ($newVal === 1),
        'done_count' => $doneCount,
        'ip_count'   => $ipCount,
        'total'      => $total,
        'task_status' => $newStatus,
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
