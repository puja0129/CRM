<?php
require 'config.php';
require 'functions.php';
requireLogin();

if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$id = $_GET['id'] ?? null;
$type = $_GET['type'] ?? 'regular';

if ($id) {
    if ($type === 'automation') {
        /**
         * STOP AUTOMATION
         * We update the 'active' column to 0 so it stops generating daily.
         * If you want to DELETE it permanently, change UPDATE to DELETE.
         */
        $stmt = $pdo->prepare("UPDATE task_master SET active = 0 WHERE tid = ?");
        $stmt->execute([$id]);
        $message = "Automation task stopped successfully.";
    } else {
        /**
         * DELETE REGULAR TASK
         */
        // First delete subtasks due to foreign key constraints
        $pdo->prepare("DELETE FROM subtasks WHERE task_id = ?")->execute([$id]);
        // Then delete the main task
        $pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$id]);
        $message = "Regular task deleted successfully.";
    }

    header("Location: tasks.php?success=" . urlencode($message));
} else {
    header("Location: tasks.php");
}
exit;