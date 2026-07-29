<?php
/**
 * Soft Delete Message
 * Sets is_deleted = 1 for a specific message.
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$message_id = $_POST['message_id'] ?? null;
$user_id    = $_POST['user_id'] ?? null;

if (!$message_id || !$user_id) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

// Security: Verify the user is part of the message (sender or receiver)
$stmt = $conn->prepare("UPDATE messages SET is_deleted = 1, deleted_at = NOW() WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
$stmt->bind_param("iii", $message_id, $user_id, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>
