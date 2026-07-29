<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$my_id = $_SESSION['id'] ?? null;
$other_id = $_GET['contact_id'] ?? $_GET['user_id'] ?? null;

if (!$my_id || !$other_id) {
    echo json_encode(['success' => false, 'groups' => []]);
    exit;
}

// Find groups where BOTH users are members
$stmt = $conn->prepare("
    SELECT g.id, g.name, g.avatar, g.description
    FROM chat_groups g
    JOIN chat_group_members gm1 ON g.id = gm1.group_id
    JOIN chat_group_members gm2 ON g.id = gm2.group_id
    WHERE gm1.user_id = ? AND gm2.user_id = ?
    ORDER BY g.name ASC
");
$stmt->bind_param("ii", $my_id, $other_id);
$stmt->execute();
$res = $stmt->get_result();
$groups = [];
while ($row = $res->fetch_assoc()) {
    $groups[] = $row;
}

echo json_encode(['success' => true, 'groups' => $groups]);
