<?php
// forward-message.php
// Forwards an existing message to a new recipient (user or group).
error_reporting(0);
if (session_status() === PHP_SESSION_NONE) session_start();
require '../config.php';
require '../functions.php';

header('Content-Type: application/json');

$sender_id  = (int)($_SESSION['id'] ?? 0);
$msg_id     = (int)($_POST['msg_id'] ?? 0);
$to_id      = (int)($_POST['to_id'] ?? 0);
$is_group   = (int)($_POST['is_group'] ?? 0);

if (!$sender_id || !$msg_id || !$to_id) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit;
}

// Fetch original message content
$stmt = $pdo->prepare("SELECT message, message_type FROM messages WHERE id = ?");
$stmt->execute([$msg_id]);
$original = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$original) {
    echo json_encode(['success' => false, 'error' => 'Original message not found']);
    exit;
}

// Insert forwarded message
$insert = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, message_type, is_group, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
$ok = $insert->execute([
    $sender_id,
    $to_id,
    '↪ ' . $original['message'],  // Prefix to indicate forwarded
    $original['message_type'] ?? 'text',
    $is_group
]);

if ($ok) {
    echo json_encode(['success' => true, 'new_id' => $pdo->lastInsertId()]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to forward message']);
}
?>
