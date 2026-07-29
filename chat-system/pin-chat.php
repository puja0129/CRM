<?php
/**
 * Pin / Unpin a Chat (Top of Sidebar)
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');
session_start();

$action     = $_POST['action'] ?? 'toggle';
$user_id    = $_SESSION['chat_test_id'] ?? ($_SESSION['id'] ?? $_POST['user_id'] ?? null);
$contact_id = $_POST['contact_id'] ?? null;

if (!$user_id || !$contact_id) {
    echo json_encode(['success'=>false,'error'=>'Missing fields']); exit;
}

if ($action === 'toggle') {
    // Check current state in unified preferences
    $check = $conn->prepare("SELECT is_pinned FROM chat_preferences WHERE user_id=? AND contact_id=? AND is_group=?");
    $is_group = $_POST['is_group'] ?? 0;
    $check->bind_param("iii", $user_id, $contact_id, $is_group);
    $check->execute();
    $res = $check->get_result()->fetch_assoc();
    $currently_pinned = $res ? (int)$res['is_pinned'] : 0;

    if ($currently_pinned) {
        $stmt = $conn->prepare("UPDATE chat_preferences SET is_pinned=0 WHERE user_id=? AND contact_id=? AND is_group=?");
        $stmt->bind_param("iii", $user_id, $contact_id, $is_group);
        $stmt->execute();
        echo json_encode(['success'=>true, 'pinned'=>false]);
    } else {
        // Limit to 3 pins
        $cnt = $conn->prepare("SELECT COUNT(*) AS c FROM chat_preferences WHERE user_id=? AND is_pinned=1");
        $cnt->bind_param("i", $user_id);
        $cnt->execute();
        $c = $cnt->get_result()->fetch_assoc()['c'];
        if ($c >= 3) {
            echo json_encode(['success'=>false, 'error'=>'Max 3 chats can be pinned']); exit;
        }

        $now = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO chat_preferences (user_id, contact_id, is_group, is_pinned, pinned_at) 
                               VALUES (?, ?, ?, 1, ?) 
                               ON DUPLICATE KEY UPDATE is_pinned=1, pinned_at=?");
        $stmt->bind_param("iiiss", $user_id, $contact_id, $is_group, $now, $now);
        $stmt->execute();
        echo json_encode(['success'=>true, 'pinned'=>true]);
    }
} elseif ($action === 'get') {
    $stmt = $conn->prepare("SELECT contact_id FROM pinned_chats WHERE user_id=? ORDER BY pinned_at DESC");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(array_column($rows,'contact_id'));
}
?>
