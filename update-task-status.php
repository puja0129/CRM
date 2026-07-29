<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'config.php';
require 'functions.php';
requireLogin();

$current_sid = $_SESSION['id'] ?? null;
$today = date('Y-m-d');

if (isset($_GET['ajax_toggle'])) {
    header('Content-Type: application/json');
    $tid = (int)$_GET['tid']; // Task Master ID
    $idx = (int)$_GET['toggle_idx']; // Subtask Index

    try {
        $pdo->beginTransaction();

        // 1. Fetch Subtask count from Master
        $stmtM = $pdo->prepare("SELECT name, description FROM task_master WHERE tid = ?");
        $stmtM->execute([$tid]);
        $master = $stmtM->fetch();
        $subtasks = array_filter(explode("\n", $master['description']), 'trim');
        $total_count = count($subtasks);

        // 2. Update 'task_daily' (The Checkbox State)
        $stmtD = $pdo->prepare("SELECT id, completed_subtasks FROM task_daily WHERE tid=? AND sid=? AND completed_date=?");
        $stmtD->execute([$tid, $current_sid, $today]);
        $dailyRow = $stmtD->fetch();

        $completed_arr = ($dailyRow && !empty($dailyRow['completed_subtasks'])) ? explode(',', $dailyRow['completed_subtasks']) : [];
        
        // Toggle Logic
        if (in_array($idx, $completed_arr)) {
            $completed_arr = array_diff($completed_arr, [$idx]);
        } else {
            $completed_arr[] = $idx;
        }
        
        $new_subtasks_str = implode(',', $completed_arr);
        $done_count = count($completed_arr);

        // Define High-Level Status
        $new_status = 'Not started';
        if ($done_count > 0 && $done_count < $total_count) $new_status = 'In progress';
        if ($done_count === $total_count) $new_status = 'Done';

        if ($dailyRow) {
            $pdo->prepare("UPDATE task_daily SET completed_subtasks=?, status=? WHERE id=?")
                ->execute([$new_subtasks_str, $new_status, $dailyRow['id']]);
        } else {
            $pdo->prepare("INSERT INTO task_daily (tid, sid, completed_date, status, completed_subtasks) VALUES (?,?,?,?,?)")
                ->execute([$tid, $current_sid, $today, $new_status, $new_subtasks_str]);
        }

        // 3. Sync with 'tasks' table (The Main List/History Page)
        $identifier = "AUTO_TID_" . $tid;
        // Format title for the History Page: "Task Name (2/5 Done)"
        $history_title = $master['name'] . " ($done_count/$total_count Done)";
        
        $checkTasks = $pdo->prepare("SELECT id FROM tasks WHERE user_id=? AND task_date=? AND file_name=?");
        $checkTasks->execute([$current_sid, $today, $identifier]);
        $taskEntry = $checkTasks->fetch();

        if ($done_count > 0) {
            if ($taskEntry) {
                // Update existing record on History page
                $pdo->prepare("UPDATE tasks SET task_title=?, status=? WHERE id=?")
                    ->execute([$history_title, $new_status, $taskEntry['id']]);
            } else {
                // Create new record for History page
                $pdo->prepare("INSERT INTO tasks (task_title, user_id, task_date, status, description, file_name, assigned_date) VALUES (?,?,?,?,?,?,CURDATE())")
                    ->execute([$history_title, $current_sid, $today, $new_status, $master['description'], $identifier]);
            }
        } else {
            // If all subtasks unchecked, remove from History list
            if ($taskEntry) $pdo->prepare("DELETE FROM tasks WHERE id=?")->execute([$taskEntry['id']]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'done_count' => $done_count, 'total' => $total_count, 'status' => $new_status]);
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// 4. Handle Regular Task Status Change (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'])) {
    $task_id = (int)$_POST['task_id'];
    $new_status = $_POST['status'];

    try {
        // Security check for Tech Manager
        if (strtolower(getUserRole()) === 'tm') {
            $stmt = $pdo->prepare("SELECT assigned_to, created_by FROM tasks WHERE id = ?");
            $stmt->execute([$task_id]);
            $task = $stmt->fetch();
            
            if ($task) {
                $stmtUser = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $stmtUser->execute([$task['assigned_to']]);
                $target_role = $stmtUser->fetchColumn();
                
                if ($target_role !== 'tech' && $task['assigned_to'] != $current_sid && $task['created_by'] != $current_sid) {
                    echo "error: access denied";
                    exit;
                }
            }
        }

        $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
        if ($stmt->execute([$new_status, $task_id])) {
            echo "success";
        } else {
            echo "error";
        }
    } catch (Exception $e) {
        echo "error: " . $e->getMessage();
    }
    exit;
}
?>