<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'tm', 'manager'])) {
    setFlash('error', 'Access denied.');
    header("Location: dashboard.php");
    exit;
}

$id = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$type = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['type'] ?? 'regular') : 'automation'; // Assume automation if from GET link in tasks.php

if ($id) {
    if ($type === 'automation') {
        $pdo->prepare("UPDATE task_master SET active = 0 WHERE tid = ?")->execute([$id]);
        setFlash('success', 'Automation stopped.');
    } else {
        $pdo->prepare("DELETE FROM subtasks WHERE task_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM tasks WHERE id = ?")->execute([$id]);
        setFlash('success', 'Task deleted.');
    }
}
header("Location: tasks.php");
exit;
exit;