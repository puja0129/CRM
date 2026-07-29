<?php
require_once 'config.php';
require_once 'functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['id'] ?? 0;

if (!$user_id) {
    echo json_encode(['unread_count' => 0, 'latest' => null]);
    exit;
}

header('Content-Type: application/json');

try {
    // 1. Total Unread Count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM messages m
        WHERE m.sender_id != ? 
        AND (
            (m.is_group = 0 AND m.receiver_id = ? AND m.read_at IS NULL)
            OR 
            (m.is_group = 1 AND m.receiver_id IN (SELECT group_id FROM chat_group_members WHERE user_id = ?) 
             AND m.created_at > (SELECT IFNULL(last_read_at, '1970-01-01 00:00:00') FROM chat_group_members WHERE group_id = m.receiver_id AND user_id = ?))
        )
    ");
    $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    $unread_count = (int)$stmt->fetchColumn();

    // 2. Latest Unread Message Details
    $latest = null;
    if ($unread_count > 0) {
        $stmt = $pdo->prepare("
            SELECT m.message, m.created_at, u.username as sender_name, u.avatar as sender_avatar
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.sender_id != ? 
            AND (
                (m.is_group = 0 AND m.receiver_id = ? AND m.read_at IS NULL)
                OR 
                (m.is_group = 1 AND m.receiver_id IN (SELECT group_id FROM chat_group_members WHERE user_id = ?) 
                 AND m.created_at > (SELECT IFNULL(last_read_at, '1970-01-01 00:00:00') FROM chat_group_members WHERE group_id = m.receiver_id AND user_id = ?))
            )
            ORDER BY m.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
        $latest = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($latest) {
            // Sanitize message for preview
            $latest['message'] = mb_strimwidth(strip_tags($latest['message']), 0, 50, "...");
            $latest['time_ago'] = date('h:i A', strtotime($latest['created_at']));
        }
    }

    echo json_encode([
        'unread_count' => $unread_count,
        'latest' => $latest
    ]);

} catch (Exception $e) {
    echo json_encode(['unread_count' => 0, 'latest' => null, 'error' => $e->getMessage()]);
}
