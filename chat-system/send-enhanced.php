<?php
// send-enhanced.php — Send a message with all advanced features
error_reporting(0);
header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

$sender_id   = intval($_POST['sender_id']   ?? 0);
$receiver_id = intval($_POST['receiver_id'] ?? 0);
$message     = trim($_POST['message']       ?? '');
$type        = $_POST['type']               ?? 'text';
$file        = $_POST['file']               ?? null;
$parent_id   = intval($_POST['parent_id']   ?? 0) ?: null;
$is_ephemeral = intval($_POST['is_ephemeral'] ?? 0);
$is_view_once = intval($_POST['is_view_once'] ?? 0);
$metadata    = $_POST['metadata']           ?? null;

$is_group    = intval($_POST['is_group']    ?? 0);

if (!$sender_id || !$receiver_id) {
    echo json_encode(['success' => false, 'error' => 'Missing sender/receiver']);
    exit;
}

// Calculate expiry for ephemeral messages
$expires_at = null;
if ($is_ephemeral) {
    $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
}

$stmt = $conn->prepare("INSERT INTO messages
    (sender_id, receiver_id, message, type, file, parent_id,
     is_ephemeral, is_view_once, metadata, expires_at, is_group, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

$stmt->bind_param('iissssiissi',
    $sender_id, $receiver_id, $message, $type, $file,
    $parent_id, $is_ephemeral, $is_view_once, $metadata, $expires_at, $is_group
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $conn->insert_id]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}

