<?php
// get-tasks-chat.php — Fetch tasks for the Chat Sidebar Task View
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$userId = $_SESSION['id'] ?? null;
if (!$userId) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

// Get user role
$roleRes = $conn->query("SELECT role FROM users WHERE id = $userId");
$roleData = $roleRes->fetch_assoc();
$role = $roleData['role'] ?? 'user';

if ($role !== 'admin' && $role !== 'tm') {
    echo json_encode([]);
    exit;
}

$sql = "SELECT t.id, t.task_title, t.task_date, t.status, 
               u.username AS assigned_to_name,
               t.description
        FROM tasks t
        LEFT JOIN users u ON t.assigned_to = u.id";

if ($role === 'tm') {
    // Tech Manager sees tasks for technical staff or themselves
    $sql .= " WHERE (t.assigned_to = $userId OR u.role = 'tech')";
}

$sql .= " ORDER BY t.task_date DESC, t.id DESC LIMIT 50";

$res = $conn->query($sql);
$tasks = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $tasks[] = $row;
    }
}

echo json_encode($tasks);
