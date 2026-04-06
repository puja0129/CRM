<?php
require 'config.php';
require 'functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['id']) || isset($_POST['subtask_id']))) {
    $subtaskId = isset($_POST['subtask_id']) ? intval($_POST['subtask_id']) : intval($_POST['id']);
    $isDone = (isset($_POST['is_done']) && (int)$_POST['is_done'] === 1) ? 1 : 0;
    $today = date('Y-m-d');

    try {
        $pdo->beginTransaction();

        // 1. Update the specific subtask
        $stmt = $pdo->prepare("UPDATE subtasks SET is_done = ? WHERE id = ?");
        $stmt->execute([$isDone, $subtaskId]);

        // 2. Find the Parent Task ID (to sync with the 'tasks' table)
        $stmtParent = $pdo->prepare("SELECT task_id FROM subtasks WHERE id = ?");
        $stmtParent->execute([$subtaskId]);
        $subtaskData = $stmtParent->fetch();
        if (!$subtaskData || empty($subtaskData['task_id'])) {
            throw new Exception("Parent task not found");
        }
        $parentTaskId = $subtaskData['task_id'];

        // 3. Calculate overall progress for this task
        $stmtCount = $pdo->prepare("SELECT 
            COUNT(*) as total, 
            SUM(CASE WHEN is_done = 1 THEN 1 ELSE 0 END) as completed 
            FROM subtasks WHERE task_id = ?");
        $stmtCount->execute([$parentTaskId]);
        $stats = $stmtCount->fetch();

        $total = $stats['total'];
        $completed = $stats['completed'];

        // 4. Determine New Status String (matching your tasks.php logic)
        $newStatus = 'Not started';
        if ($completed > 0 && $completed < $total) {
            $newStatus = 'In progress';
        } elseif ($completed == $total && $total > 0) {
            $newStatus = 'Done';
        }

        // 5. Update the Main 'tasks' table (regular tasks map by tasks.id)
        $stmtMain = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
        $stmtMain->execute([$newStatus, $parentTaskId]);

        // Fallback for systems that use AUTO_TID_* mapping
        if ($stmtMain->rowCount() === 0) {
            $identifier = "AUTO_TID_" . $parentTaskId;
            $stmtMainAlt = $pdo->prepare("UPDATE tasks SET status = ? WHERE file_name = ? AND task_date = ?");
            $stmtMainAlt->execute([$newStatus, $identifier, $today]);
        }

        $pdo->commit();
        
        // Return JSON so the JS can update the UI without reload
        // tasks.php expects plain "success"
        echo "success";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "error";
    }
    exit;
}
?>
