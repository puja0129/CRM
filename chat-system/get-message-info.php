<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$sender_id = $_SESSION['id'] ?? null;
$msg_id = $_GET['id'] ?? null;

if (!$sender_id || !$msg_id) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

$stmt = $conn->prepare("SELECT m.created_at as sent_at, m.read_at FROM messages m WHERE m.id = ?");
$stmt->bind_param("i", $msg_id);
$stmt->execute();
$msg = $stmt->get_result()->fetch_assoc();

if (!$msg) {
    echo json_encode(['success' => false, 'error' => 'Message not found']);
    exit;
}

// We don't have a 'delivered_at' column yet, so we'll mock it based on sent_at
// In a real app, this would be tracked.
echo json_encode([
    'success'      => true,
    'sent_at'      => date('d M Y, H:i', strtotime($msg['sent_at'])),
    'delivered_at' => date('d M Y, H:i', strtotime($msg['sent_at'] . ' + 2 seconds')),
    'read_at'      => $msg['read_at'] ? date('d M Y, H:i', strtotime($msg['read_at'])) : null
]);
?>
