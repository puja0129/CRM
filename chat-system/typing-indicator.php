<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? 'check'; // 'start', 'stop', 'check'
$user_id = $_POST['user_id'] ?? null;
$contact_id = $_POST['contact_id'] ?? null;

if (!$user_id || !$contact_id) {
    echo json_encode(['success' => false]);
    exit;
}

if ($action === 'start') {
    // User started typing
    $stmt = $conn->prepare("
        INSERT INTO typing_indicators (user_id, contact_id, is_typing) 
        VALUES (?, ?, TRUE)
        ON DUPLICATE KEY UPDATE is_typing = TRUE, updated_at = NOW()
    ");
    $stmt->bind_param("ii", $user_id, $contact_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
    
} elseif ($action === 'stop') {
    // User stopped typing
    $stmt = $conn->prepare("DELETE FROM typing_indicators WHERE user_id = ? AND contact_id = ?");
    $stmt->bind_param("ii", $user_id, $contact_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
    
} elseif ($action === 'check') {
    // Check if contact is typing to this user
    $stmt = $conn->prepare("
        SELECT is_typing, updated_at 
        FROM typing_indicators 
        WHERE user_id = ? AND contact_id = ? 
        AND updated_at > DATE_SUB(NOW(), INTERVAL 5 SECOND)
    ");
    $stmt->bind_param("ii", $contact_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $typing = $result->fetch_assoc();
    
    echo json_encode([
        'is_typing' => $typing ? true : false
    ]);
}
?>
