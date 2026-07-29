<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message_id = $_POST['message_id'] ?? null;
    $action = $_POST['action'] ?? 'pin'; // 'pin' or 'unpin'
    $user1 = $_SESSION['user_id'] ?? null;
    $user2 = $_POST['contact_id'] ?? null;
    $is_group = $_POST['is_group'] ?? 0;

    if (!$user1 || !$user2) {
        echo json_encode(['success' => false, 'error' => 'Missing user data']);
        exit;
    }

    if ($action === 'pin') {
        if (!$message_id) {
            echo json_encode(['success' => false, 'error' => 'Missing message_id']);
            exit;
        }
        // Store pinned message in a dedicated table or as a metadata in the conversation
        // For simplicity, we'll use a table pinned_messages (conv_id, message_id)
        // Check if table exists, if not create it
        $conn->query("CREATE TABLE IF NOT EXISTS message_pins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user1 INT,
            user2 INT,
            is_group TINYINT DEFAULT 0,
            message_id INT,
            pinned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY conv_pin (user1, user2, is_group)
        )");

        $stmt = $conn->prepare("INSERT INTO message_pins (user1, user2, is_group, message_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE message_id = VALUES(message_id)");
        $stmt->bind_param("iiii", $user1, $user2, $is_group, $message_id);
    } else {
        $stmt = $conn->prepare("DELETE FROM message_pins WHERE user1 = ? AND user2 = ? AND is_group = ?");
        $stmt->bind_param("iii", $user1, $user2, $is_group);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get pinned message for this conversation
    $user1 = $_SESSION['user_id'] ?? null;
    $user2 = $_GET['contact_id'] ?? null;
    $is_group = $_GET['is_group'] ?? 0;

    if (!$user1 || !$user2) {
        echo json_encode(['success' => false, 'error' => 'Missing data']);
        exit;
    }

    $stmt = $conn->prepare("SELECT p.message_id, m.message, m.sender_id, u.username as sender_name 
                           FROM message_pins p 
                           JOIN messages m ON p.message_id = m.id 
                           JOIN users u ON m.sender_id = u.id
                           WHERE p.user1 = ? AND p.user2 = ? AND p.is_group = ?");
    $stmt->bind_param("iii", $user1, $user2, $is_group);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    echo json_encode(['success' => true, 'pinned' => $res]);
}
?>
