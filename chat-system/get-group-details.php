<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$my_id = $_SESSION['id'] ?? null;
if (!$my_id) { echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit; }

$group_id = $_GET['group_id'] ?? null;
if (!$group_id) { echo json_encode(['success' => false, 'error' => 'Group ID required']); exit; }

// 1. Get Group Info
$stmt = $conn->prepare("SELECT id, name, created_by, avatar, created_at FROM chat_groups WHERE id = ?");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();

if (!$group) { echo json_encode(['success' => false, 'error' => 'Group not found']); exit; }

// 2. Get Members
$m_stmt = $conn->prepare("
    SELECT u.id, u.username, gm.joined_at, s.status, s.last_seen
    FROM chat_group_members gm
    JOIN users u ON gm.user_id = u.id
    LEFT JOIN user_status s ON u.id = s.user_id
    WHERE gm.group_id = ?
    ORDER BY u.username ASC
");
$m_stmt->bind_param("i", $group_id);
$m_stmt->execute();
$res = $m_stmt->get_result();
$members = [];
while ($row = $res->fetch_assoc()) {
    $members[] = $row;
}

echo json_encode([
    'success' => true,
    'group' => $group,
    'members' => $members,
    'is_admin' => ($group['created_by'] == $my_id)
]);
