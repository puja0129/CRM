<?php
/**
 * Mark View-Once Media as Opened (Snapchat Style)
 * After opening, the media should be hidden/deleted from UI
 */

error_reporting(0);
require_once __DIR__ . '/../config.php';

$message_id = $_POST['message_id'] ?? null;

if (!$message_id) {
    echo json_encode(['success' => false]);
    exit;
}

// Mark as opened
$stmt = $conn->prepare("
    UPDATE messages 
    SET is_opened = 1 
    WHERE id = ? 
    AND is_view_once = 1
");

$stmt->bind_param("i", $message_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'opened_at' => date('Y-m-d H:i:s')]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>
