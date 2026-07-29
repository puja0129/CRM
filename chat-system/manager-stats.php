<?php
/**
 * Manager Review Dashboard - Chat Activity Stats
 * Shows volume metrics WITHOUT reading private message content
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$period = $_GET['period'] ?? '7'; // days

// Total messages per user (volume, not content)
$stmt = $conn->prepare("
    SELECT u.id, u.username, COUNT(m.id) as total_sent,
        SUM(CASE WHEN m.type = 'voice' THEN 1 ELSE 0 END) as voice_notes,
        SUM(CASE WHEN m.file IS NOT NULL THEN 1 ELSE 0 END) as files_shared,
        MAX(m.created_at) as last_active
    FROM users u
    LEFT JOIN messages m ON m.sender_id = u.id 
        AND m.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
    GROUP BY u.id, u.username
    ORDER BY total_sent DESC
");
$stmt->bind_param("i", $period);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Daily message volume (chart data)
$stmt2 = $conn->prepare("
    SELECT DATE(created_at) as day, COUNT(*) as count
    FROM messages
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC
");
$stmt2->bind_param("i", $period);
$stmt2->execute();
$daily = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

// Most active pairs (who talks to whom most)
$stmt3 = $conn->prepare("
    SELECT 
        LEAST(m.sender_id, m.receiver_id) as u1,
        GREATEST(m.sender_id, m.receiver_id) as u2,
        COUNT(*) as msg_count,
        u1t.username as user1_name,
        u2t.username as user2_name
    FROM messages m
    LEFT JOIN users u1t ON u1t.id = LEAST(m.sender_id, m.receiver_id)
    LEFT JOIN users u2t ON u2t.id = GREATEST(m.sender_id, m.receiver_id)
    WHERE m.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
    GROUP BY LEAST(m.sender_id, m.receiver_id), GREATEST(m.sender_id, m.receiver_id)
    ORDER BY msg_count DESC
    LIMIT 5
");
$stmt3->bind_param("i", $period);
$stmt3->execute();
$pairs = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);

// Online users right now
$stmt4 = $conn->prepare("
    SELECT u.username, us.status, us.last_seen
    FROM user_status us
    JOIN users u ON u.id = us.user_id
    WHERE us.last_seen >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
    ORDER BY us.last_seen DESC
");
$stmt4->execute();
$online = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    'users'  => $users,
    'daily'  => $daily,
    'pairs'  => $pairs,
    'online' => $online,
    'period' => $period
]);
?>
