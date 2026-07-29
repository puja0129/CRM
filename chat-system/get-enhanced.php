<?php
// get-enhanced.php — Returns messages between two users with reactions/metadata
error_reporting(0);
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../config.php';

$user_id = $_SESSION['id'] ?? 0;
if (!$user_id) { echo json_encode([]); exit; }

$user1 = $user_id; // Source of truth is session, not GET
$user2 = intval($_GET['user2'] ?? 0);
$isGroup = intval($_GET['is_group'] ?? 0);
if (!$user2) { echo json_encode([]); exit; }

// Mark messages as read
if ($isGroup) {
    // For groups, track personal read status
    $conn->query("UPDATE chat_group_members SET last_read_at = NOW() WHERE group_id = $user2 AND user_id = $user1");
} else {
    $conn->query("UPDATE messages SET read_at = NOW()
        WHERE receiver_id = $user1 AND sender_id = $user2 AND read_at IS NULL AND is_group = 0");
}


// Fetch messages with is_starred for the current user (user1)
$limit = 200;
$where = $isGroup 
    ? "m.receiver_id = $user2 AND m.is_group = 1"
    : "((m.sender_id = $user1 AND m.receiver_id = $user2) OR (m.sender_id = $user2 AND m.receiver_id = $user1)) AND m.is_group = 0";

$sql = "SELECT m.*, 
    ps.username AS parent_sender,
    pm.message   AS parent_text,
    u.username   AS sender_name,
    m.is_starred as is_starred
    FROM messages m
    LEFT JOIN messages pm      ON m.parent_id = pm.id
    LEFT JOIN users ps         ON pm.sender_id = ps.id
    LEFT JOIN users u          ON m.sender_id = u.id
    WHERE $where
    ORDER BY m.created_at ASC
    LIMIT $limit";


$res = $conn->query($sql);
if (!$res) { echo json_encode([]); exit; }

$messages = [];
while ($row = $res->fetch_assoc()) {
    // Decode metadata
    if (!empty($row['metadata'])) {
        $decoded = json_decode($row['metadata'], true);
        $row['metadata'] = $decoded ?: [];
    } else {
        $row['metadata'] = [];
    }

    // File size formatting
    if (!empty($row['file_size'])) {
        $bytes = (int)$row['file_size'];
        $sizes = ['B','KB','MB','GB'];
        $i = floor(log($bytes, 1024));
        $row['file_size_formatted'] = round($bytes / pow(1024, $i), 1) . ' ' . $sizes[$i];
    }

    // Reactions
    $msgId = intval($row['id']);
    $rRes  = $conn->query("SELECT reaction, user_id FROM message_reactions WHERE message_id = $msgId");
    $row['reactions'] = [];
    if ($rRes) {
        while ($r = $rRes->fetch_assoc()) $row['reactions'][] = $r;
    }

    $messages[] = $row;
}

echo json_encode($messages);
