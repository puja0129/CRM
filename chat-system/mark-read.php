<?php
/**
 * Mark Message as Read (WhatsApp Blue Tick)
 */

error_reporting(0);
require_once __DIR__ . '/../config.php';

$message_id = $_POST['message_id'] ?? null;
$user_id = $_POST['user_id'] ?? null;

if (!$message_id || !$user_id) {
    echo json_encode(['success' => false]);
    exit;
}

// Update read_at timestamp
$stmt = $conn->prepare("
    UPDATE messages 
    SET read_at = NOW() 
    WHERE id = ? 
    AND receiver_id = ? 
    AND read_at IS NULL
");

$stmt->bind_param("ii", $message_id, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'read_at' => date('Y-m-d H:i:s')]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>
