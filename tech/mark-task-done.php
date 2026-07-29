<?php
require '../config.php';
require '../functions.php';
requireLogin();

header('Content-Type: application/json');

$task_id = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;
$action  = isset($_POST['action'])  ? $_POST['action']       : 'next';

if (!$task_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid task ID']);
    exit;
}

try {
    // Get current status
    $stmt = $pdo->prepare("SELECT status FROM tasks WHERE id = ?");
    $stmt->execute([$task_id]);
    $current = $stmt->fetchColumn();

    // 3-state cycle: Not started → In progress → Done
    if ($current === 'Not started') {
        $newStatus = 'In progress';
    } elseif ($current === 'In progress') {
        $newStatus = 'Done';
    } else {
        $newStatus = $current; // Already Done
    }

    if ($newStatus === 'Done') {
        $pdo->prepare("UPDATE tasks SET status = ?, completed_date = NOW() WHERE id = ?")
            ->execute([$newStatus, $task_id]);
    } else {
        $pdo->prepare("UPDATE tasks SET status = ?, completed_date = NULL WHERE id = ?")
            ->execute([$newStatus, $task_id]);
    }

    echo json_encode([
        'success'    => true,
        'new_status' => $newStatus,
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
