<?php
/**
 * Star / Unstar a Message
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$message_id = $_POST['message_id'] ?? null;
$user_id    = $_POST['user_id']    ?? null;

if (!$message_id || !$user_id) {
    echo json_encode(['success'=>false,'error'=>'Missing fields']); exit;
}

// Get current state
$stmt = $conn->prepare("SELECT is_starred FROM messages WHERE id=? AND (sender_id=? OR receiver_id=?)");
$stmt->bind_param("iii",$message_id,$user_id,$user_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) { echo json_encode(['success'=>false,'error'=>'Not found']); exit; }

$newVal = $row['is_starred'] ? 0 : 1;
$u = $conn->prepare("UPDATE messages SET is_starred=? WHERE id=?");
$u->bind_param("ii",$newVal,$message_id);
$u->execute();

echo json_encode(['success'=>true,'starred'=>(bool)$newVal]);
?>
