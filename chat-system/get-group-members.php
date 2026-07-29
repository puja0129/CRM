<?php
/**
 * get-group-members.php — Fetch members of a specific group
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$my_id = $_SESSION['id'] ?? null;
if (!$my_id) { echo json_encode([]); exit; }

$group_id = intval($_GET['group_id'] ?? 0);
if (!$group_id) { echo json_encode([]); exit; }

$sql = "SELECT u.id, u.username, gm.joined_at, IF(u.id = cg.created_by, 1, 0) as is_admin
        FROM chat_group_members gm
        JOIN users u ON gm.user_id = u.id
        JOIN chat_groups cg ON gm.group_id = cg.id
        WHERE gm.group_id = ?
        ORDER BY is_admin DESC, u.username ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $group_id);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}
echo json_encode($data);
