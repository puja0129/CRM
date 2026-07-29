<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message_id = $_POST['message_id'] ?? null;
    $new_content = $_POST['message'] ?? '';
    $user_id = $_SESSION['id'] ?? null;

    if (!$message_id || !$user_id) {
        echo json_encode(['success' => false, 'error' => 'Missing data']);
        exit;
    }

    // Security: Only allow sender to edit their own message
    $check = $conn->prepare("SELECT sender_id FROM messages WHERE id = ?");
    $check->bind_param("i", $message_id);
    $check->execute();
    $sender = $check->get_result()->fetch_assoc();

    if (!$sender || $sender['sender_id'] != $user_id) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE messages SET message = ?, edited_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $new_content, $message_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}
?>
