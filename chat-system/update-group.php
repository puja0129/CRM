<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$my_id = $_SESSION['id'] ?? null;
if (!$my_id) { echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit; }

$action = $_POST['action'] ?? '';
$group_id = $_POST['group_id'] ?? null;

if (!$group_id) { echo json_encode(['success' => false, 'error' => 'Group ID required']); exit; }

// Verify permission: Only creator can edit/delete for now
$check_stmt = $conn->prepare("SELECT created_by FROM chat_groups WHERE id = ?");
$check_stmt->bind_param("i", $group_id);
$check_stmt->execute();
$group = $check_stmt->get_result()->fetch_assoc();

if (!$group) { echo json_encode(['success' => false, 'error' => 'Group not found']); exit; }

$is_creator = ($group['created_by'] == $my_id);

if ($action === 'update_name') {
    if (!$is_creator) { echo json_encode(['success' => false, 'error' => 'Only creators can rename the group']); exit; }
    $new_name = trim($_POST['name'] ?? '');

    if (empty($new_name)) { echo json_encode(['success' => false, 'error' => 'Name cannot be empty']); exit; }
    
    $stmt = $conn->prepare("UPDATE chat_groups SET name = ? WHERE id = ?");
    $stmt->bind_param("si", $new_name, $group_id);
    if ($stmt->execute()) {
        // Send system message
        $sys_msg = "Group name changed to: $new_name";
        $is_group_val = 1;
        $msg_stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_group, type) VALUES (?, ?, ?, ?, 'system')");
        $msg_stmt->bind_param("iisi", $my_id, $group_id, $sys_msg, $is_group_val);
        $msg_stmt->execute();
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
} 
elseif ($action === 'delete_group') {
    if (!$is_creator) { echo json_encode(['success' => false, 'error' => 'Only creators can delete the group']); exit; }
    // 1. Delete members
    $stmt1 = $conn->prepare("DELETE FROM chat_group_members WHERE group_id = ?");
    $stmt1->bind_param("i", $group_id);
    $stmt1->execute();
    
    // 2. Delete messages
    $stmt2 = $conn->prepare("DELETE FROM messages WHERE receiver_id = ? AND is_group = 1");
    $stmt2->bind_param("i", $group_id);
    $stmt2->execute();
    
    // 3. Delete group
    $stmt3 = $conn->prepare("DELETE FROM chat_groups WHERE id = ?");
    $stmt3->bind_param("i", $group_id);
    if ($stmt3->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}
elseif ($action === 'exit_group') {
    // Anyone can exit, but if they are the creator, they should probably delete it or transfer ownership (keeping it simple: just exit)
    $stmt = $conn->prepare("DELETE FROM chat_group_members WHERE group_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $group_id, $my_id);
    if ($stmt->execute()) {
        // Send system message
        $sys_msg = "A member has left the group";
        $is_group_val = 1;
        $msg_stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_group, type) VALUES (?, ?, ?, ?, 'system')");
        $msg_stmt->bind_param("iisi", $my_id, $group_id, $sys_msg, $is_group_val);
        $msg_stmt->execute();

        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

elseif ($action === 'remove_member') {
    $target_uid = $_POST['user_id'] ?? null;
    if (!$target_uid) { echo json_encode(['success' => false, 'error' => 'User ID required']); exit; }
    
    $stmt = $conn->prepare("DELETE FROM chat_group_members WHERE group_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $group_id, $target_uid);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}
elseif ($action === 'add_member') {
    $target_uid = $_POST['user_id'] ?? null;
    if (!$target_uid) { echo json_encode(['success' => false, 'error' => 'User ID required']); exit; }
    
    $stmt = $conn->prepare("INSERT IGNORE INTO chat_group_members (group_id, user_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $group_id, $target_uid);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}
else {
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

