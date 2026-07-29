<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$user_id = $_SESSION['id'] ?? null;
$contact_id = $_POST['contact_id'] ?? null;
$is_group = $_POST['is_group'] ?? 0;
$duration = $_POST['duration'] ?? '8h'; // 8h, 1w, always

if (!$user_id || !$contact_id) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

$until = null;
if ($duration === '8h') {
    $until = date('Y-m-d H:i:s', strtotime('+8 hours'));
} elseif ($duration === '1w') {
    $until = date('Y-m-d H:i:s', strtotime('+1 week'));
} elseif ($duration === 'always') {
    $until = '2099-12-31 23:59:59';
}

// Migration to unified chat_preferences
if ($duration === 'unmute') {
    $stmt = $conn->prepare("UPDATE chat_preferences SET is_muted=0, mute_until=NULL WHERE user_id=? AND contact_id=? AND is_group=?");
    $stmt->bind_param("iii", $user_id, $contact_id, $is_group);
    $stmt->execute();
    echo json_encode(['success' => true, 'muted' => false]);
} else {
    $stmt = $conn->prepare("INSERT INTO chat_preferences (user_id, contact_id, is_group, is_muted, mute_until) 
                           VALUES (?, ?, ?, 1, ?) 
                           ON DUPLICATE KEY UPDATE is_muted=1, mute_until=?");
    $stmt->bind_param("iiiss", $user_id, $contact_id, $is_group, $until, $until);
    $stmt->execute();
    echo json_encode(['success' => true, 'muted' => true, 'until' => $until]);
}
