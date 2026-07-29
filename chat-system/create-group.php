<?php
/**
 * create-group.php — Create a new chat group and add initial members
 */
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$my_id = $_SESSION['id'] ?? null;
if (!$my_id) { echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit; }

$name = trim($_POST['name'] ?? '');
$participants_json = $_POST['participants'] ?? '[]';
$participants = json_decode($participants_json, true);

if (empty($name)) { echo json_encode(['success' => false, 'error' => 'Group name required']); exit; }

// 1. Create the group
$stmt = $conn->prepare("INSERT INTO chat_groups (name, created_by) VALUES (?, ?)");
if (!$stmt) { echo json_encode(['success' => false, 'error' => $conn->error]); exit; }
$stmt->bind_param("si", $name, $my_id);
if (!$stmt->execute()) { echo json_encode(['success' => false, 'error' => $stmt->error]); exit; }
$group_id = $conn->insert_id;

// 2. Add members (including creator)
$all_members = array_unique(array_merge([$my_id], $participants));
foreach ($all_members as $uid) {
    if (!$uid) continue;
    $m_stmt = $conn->prepare("INSERT INTO chat_group_members (group_id, user_id) VALUES (?, ?)");
    if ($m_stmt) {
        $m_stmt->bind_param("ii", $group_id, $uid);
        $m_stmt->execute();
    }
}

// 3. Send system message
$sys_msg = "Group created: $name";
$is_group_val = 1;
$msg_stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_group) VALUES (?, ?, ?, ?)");
if ($msg_stmt) {
    $msg_stmt->bind_param("iisi", $my_id, $group_id, $sys_msg, $is_group_val);
    $msg_stmt->execute();
}

echo json_encode(['success' => true, 'group_id' => $group_id]);

