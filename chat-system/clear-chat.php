<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

/**
 * Clear Chat API — Deletes message history for a conversation for the current user.
 * Note: In a shared system, this might only hide messages for 'me' via a delete_at flag,
 * but for this CRM we will perform a physical deletion from the messages table for simplicity.
 */

$user_id = $_SESSION['id'] ?? null;
$contact_id = $_POST['contact_id'] ?? null;
$is_group = (int)($_POST['is_group'] ?? 0);

if (!$user_id || !$contact_id) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

if ($is_group) {
    // For groups, we mark messages as read and might clear local view markers if implemented,
    // but typically "Clear Chat" in a group removes messages from the view.
    // For this simple implementation, we'll delete messages where receiver_id is the group_id.
    $stmt = $conn->prepare("DELETE FROM messages WHERE receiver_id = ? AND is_group = 1");
    $stmt->bind_param("i", $contact_id);
} else {
    // For DMs, delete messages between the two users.
    $stmt = $conn->prepare("DELETE FROM messages WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND is_group = 0");
    $stmt->bind_param("iiii", $user_id, $contact_id, $contact_id, $user_id);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
