<?php
/**
 * Mark All as Read
 * Updates read_at for all messages where the current user is the receiver.
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$user_id = $_POST['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'Missing user ID']);
    exit;
}

$stmt = $conn->prepare("UPDATE messages SET read_at = NOW() WHERE receiver_id = ? AND read_at IS NULL");
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>
