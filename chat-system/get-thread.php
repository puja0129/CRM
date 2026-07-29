<?php
/**
 * Get Thread Messages (Teams Style)
 * Returns all replies to a specific message
 */

error_reporting(0);
require_once __DIR__ . '/../config.php';

$parent_id = $_GET['parent_id'] ?? null;

if (!$parent_id) {
    echo json_encode([]);
    exit;
}

// Get parent message
$stmt_parent = $conn->prepare("
    SELECT m.*, u.username as sender_name
    FROM messages m
    LEFT JOIN users u ON m.sender_id = u.id
    WHERE m.id = ?
");
$stmt_parent->bind_param("i", $parent_id);
$stmt_parent->execute();
$parent = $stmt_parent->get_result()->fetch_assoc();

// Get replies
$stmt_replies = $conn->prepare("
    SELECT m.*, u.username as sender_name
    FROM messages m
    LEFT JOIN users u ON m.sender_id = u.id
    WHERE m.parent_id = ?
    ORDER BY m.created_at ASC
");
$stmt_replies->bind_param("i", $parent_id);
$stmt_replies->execute();
$result = $stmt_replies->get_result();

$replies = [];
while ($row = $result->fetch_assoc()) {
    $replies[] = $row;
}

echo json_encode([
    'parent' => $parent,
    'replies' => $replies,
    'reply_count' => count($replies)
]);
?>
