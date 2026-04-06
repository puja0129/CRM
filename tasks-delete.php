<?php
require 'config.php';
require 'functions.php';
requireLogin();

if (!isset($_GET['id'])) {
    header("Location: tasks.php");
    exit;
}

$task_id = (int)$_GET['id'];

// 🔹 First delete related subtasks
$stmt = $pdo->prepare("DELETE FROM subtasks WHERE task_id = ?");
$stmt->execute([$task_id]);

// 🔹 Then delete related excel data
$stmt = $pdo->prepare("DELETE FROM task_excel_data WHERE task_id = ?");
$stmt->execute([$task_id]);

// 🔹 Finally delete task
$stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
$stmt->execute([$task_id]);

header("Location: tasks.php?msg=deleted");
exit;
