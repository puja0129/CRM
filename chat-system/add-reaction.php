<?php
/**
 * Add/Toggle Emoji Reaction to a Message (Teams Style)
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
if (method_exists($conn, 'set_charset')) {
    $conn->set_charset('utf8mb4');
}

header('Content-Type: application/json');

$message_id = $_POST['message_id'] ?? null;
$user_id    = $_POST['user_id'] ?? null;
$reaction   = $_POST['reaction'] ?? null;

if (!$message_id || !$user_id || !$reaction) {
    echo json_encode(['success' => false, 'error' => 'Missing fields']);
    exit;
}

// Check if reaction already exists
$stmt = $conn->prepare("SELECT id FROM message_reactions WHERE message_id = ? AND user_id = ?");
$stmt->bind_param("ii", $message_id, $user_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();

if ($existing) {
    // Toggle off (same reaction) or update
    $del = $conn->prepare("DELETE FROM message_reactions WHERE message_id = ? AND user_id = ?");
    $del->bind_param("ii", $message_id, $user_id);
    $del->execute();
    echo json_encode(['success' => true, 'action' => 'removed']);
} else {
    // Insert new reaction
    $ins = $conn->prepare("INSERT INTO message_reactions (message_id, user_id, reaction, created_at) VALUES (?, ?, ?, NOW())");
    $ins->bind_param("iis", $message_id, $user_id, $reaction);
    $ins->execute();
    echo json_encode(['success' => true, 'action' => 'added']);
}
?>
