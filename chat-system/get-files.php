<?php
/**
 * get-files.php
 * Fetches shared files or starred messages for a conversation.
 * Optimized with PDO and secure prepared statements.
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';

$user1 = $_GET['user1'] ?? null;
$user2 = $_GET['user2'] ?? null;
$type  = $_GET['type'] ?? 'image'; // Default to image if not specified
$is_group = (int)($_GET['is_group'] ?? 0);

if (!$user1 || !$user2) {
    echo json_encode([]);
    exit;
}

try {
    if ($type === 'starred') {
        // Fetch messages starred by the current viewing user (u1)
        $where = "s.user_id = :u1";
        $params = ['u1' => $user1];
        
        if ($is_group) {
            $where .= " AND m.receiver_id = :u2 AND m.is_group = 1";
            $params['u2'] = $user2;
        } else {
            $where .= " AND m.is_group = 0 AND ((m.sender_id = :u1 AND m.receiver_id = :u2) OR (m.sender_id = :u2 AND m.receiver_id = :u1))";
            $params['u2'] = $user2;
        }

        $stmt = $pdo->prepare("
            SELECT m.id, m.message, m.file, m.created_at, 'text' as file_type, 0 as file_size,
                   u.username as sender_name
            FROM starred_messages s
            JOIN messages m ON s.message_id = m.id
            JOIN users u    ON m.sender_id = u.id
            WHERE $where
            ORDER BY m.created_at DESC
        ");
        $stmt->execute($params);
    } else {
        // Fetch files based on type (image, video, document, audio)
        // Group support check: if is_group, we look for receiver_id = user2 and is_group = 1
        
        if ($is_group) {
            $where = "m.receiver_id = :u2 AND m.is_group = 1";
            $params = ['u2' => $user2];
        } else {
            $where = "((m.sender_id = :u1 AND m.receiver_id = :u2) OR (m.sender_id = :u2 AND m.receiver_id = :u1)) AND m.is_group = 0";
            $params = ['u1' => $user1, 'u2' => $user2];
        }

        // WhatsApp Style category mapping
        $type_cond = "";
        if ($type === 'image' || $type === 'photo') {
            $type_cond = " AND m.type IN ('image', 'photo') ";
        } elseif ($type === 'video') {
            $type_cond = " AND m.type = 'video' ";
        } elseif ($type === 'document' || $type === 'doc' || $type === 'file') {
            $type_cond = " AND m.type IN ('document', 'file', 'doc') ";
        } elseif ($type === 'audio') {
            $type_cond = " AND m.type IN ('audio', 'voice') ";
        }

        $query = "
            SELECT 
                m.id,
                m.message,
                m.file as file_path,
                m.file as file,
                m.type as file_type,
                m.created_at as message_date,
                m.created_at as created_at,
                u.username as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE $where $type_cond AND m.file IS NOT NULL AND m.file != ''
            AND (m.deleted_at IS NULL OR m.deleted_at > NOW())
            ORDER BY m.created_at DESC
        ";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    }

    $results = $stmt->fetchAll();
    
    // Add formatted file size helper in-place for output compatibility
    foreach ($results as &$row) {
        $row['file_size_formatted'] = formatBytes(0); // placeholder
    }

    echo json_encode($results);

} catch (PDOException $e) {
    echo json_encode([]);
}

function formatBytes($bytes, $precision = 2) {
    if ($bytes <= 0) return '0 Bytes';
    $units = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    $pow = floor(log($bytes) / log(1024));
    return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
}
