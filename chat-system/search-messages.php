<?php
// search-messages.php — Search messages in a chat
error_reporting(0);
session_start();
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$user_id = $_SESSION['id'] ?? 0;
if (!$user_id) { echo json_encode([]); exit; }

$q       = trim($_GET['q'] ?? '');
$user1   = $user_id; // Secure: session based
$user2   = (int)($_GET['user2'] ?? 0);
$is_group = (int)($_GET['is_group'] ?? 0);

if ((!$q && !isset($_GET['date'])) || !$user2) { echo json_encode([]); exit; }

$like = '%' . $conn->real_escape_string($q) . '%';
$date = trim($_GET['date'] ?? '');
$date_cond = "";
if ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date_cond = " AND DATE(m.created_at) = '" . $conn->real_escape_string($date) . "'";
}

if ($is_group) {
    // Group messages
    $sql = "SELECT m.id, m.message, m.type, m.file, m.created_at,
                   u.username AS sender_name
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.receiver_id = ? AND m.is_group = 1
              AND m.message LIKE ? {$date_cond}
              AND (m.deleted_at IS NULL OR m.deleted_at > NOW())
            ORDER BY m.id DESC
            LIMIT 50";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $user2, $like);
} else {
    // DM messages
    $sql = "SELECT m.id, m.message, m.type, m.file, m.created_at,
                   u.username AS sender_name
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE (
                (m.sender_id = ? AND m.receiver_id = ?)
             OR (m.sender_id = ? AND m.receiver_id = ?)
            )
            AND m.is_group = 0
            AND m.message LIKE ? {$date_cond}
            AND (m.deleted_at IS NULL OR m.deleted_at > NOW())
            ORDER BY m.id DESC
            LIMIT 50";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiiss', $user1, $user2, $user2, $user1, $like);
}

$stmt->execute();
$result = $stmt->get_result();
$out = [];
while ($row = $result->fetch_assoc()) {
    $out[] = $row;
}
echo json_encode($out);
