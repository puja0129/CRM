<?php
/**
 * Get latest conversation snippet + unread count per contact
 * Powers the sidebar preview in the new chat UI
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$sender_id = $_SESSION['id'] ?? null;
if (!$sender_id) { echo json_encode([]); exit; }
$sql = "
    SELECT 
        latest_msgs.*,
        latest_msgs.chat_target AS contact_id,
        IF(latest_msgs.is_group = 1, g.name, u.username) AS contact_name,
        u.avatar AS user_avatar,
        g.avatar AS group_avatar,
        (
            SELECT COUNT(*) FROM messages unread
            WHERE unread.receiver_id = IF(latest_msgs.is_group = 1, latest_msgs.receiver_id, {$sender_id})
              AND unread.sender_id != {$sender_id}
              AND unread.is_group = latest_msgs.is_group
              AND (
                  (latest_msgs.is_group = 0 AND unread.read_at IS NULL)
                  OR 
                  (latest_msgs.is_group = 1 AND unread.created_at > (SELECT IFNULL(gm.last_read_at, '1970-01-01 00:00:00') FROM chat_group_members gm WHERE gm.group_id = latest_msgs.receiver_id AND gm.user_id = {$sender_id}))
              )
        ) AS unread_count,
        IFNULL(cp.is_pinned, 0) as is_pinned,
        IFNULL(cp.is_muted, 0) as is_muted
    FROM (
        -- Combine latest message per chat (Private or Group)
        SELECT 
            m1.id, m1.sender_id, m1.receiver_id, m1.message, m1.type, m1.file, 
            m1.is_group, m1.created_at,
            IF(m1.is_group = 1, m1.receiver_id, IF(m1.sender_id = {$sender_id}, m1.receiver_id, m1.sender_id)) AS chat_target
        FROM messages m1
        INNER JOIN (
            SELECT 
                is_group,
                IF(is_group = 1, receiver_id, IF(sender_id = {$sender_id}, receiver_id, sender_id)) AS target,
                MAX(id) AS max_id
            FROM messages
            WHERE (sender_id = {$sender_id} OR receiver_id = {$sender_id} OR (is_group = 1 AND receiver_id IN (SELECT group_id FROM chat_group_members WHERE user_id = {$sender_id})))
            GROUP BY is_group, target
        ) m2 ON m1.id = m2.max_id

        UNION ALL

        -- Include groups with no user messages yet (just system creation message or empty)
        SELECT 
            0 as id, {$sender_id} as sender_id, cg.id as receiver_id, 
            'Group created' as message, 'text' as type, NULL as file,
            1 as is_group, cg.created_at as created_at,
            cg.id as chat_target
        FROM chat_groups cg
        JOIN chat_group_members cgm ON cg.id = cgm.group_id
        WHERE cgm.user_id = {$sender_id}
        AND cg.id NOT IN (SELECT receiver_id FROM messages WHERE is_group = 1)
    ) latest_msgs
    LEFT JOIN users u ON (latest_msgs.is_group = 0 AND u.id = latest_msgs.chat_target)
    LEFT JOIN chat_groups g ON (latest_msgs.is_group = 1 AND g.id = latest_msgs.chat_target)
    LEFT JOIN chat_preferences cp ON (
        cp.user_id = {$sender_id} AND 
        ((latest_msgs.is_group = 0 AND cp.contact_id = latest_msgs.chat_target AND cp.is_group = 0) OR
         (latest_msgs.is_group = 1 AND cp.contact_id = latest_msgs.receiver_id AND cp.is_group = 1))
    )
    ORDER BY is_pinned DESC, COALESCE(latest_msgs.created_at, '1000-01-01 00:00:00') DESC
";



$result = $conn->query($sql);
$data   = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}


echo json_encode($data);
?>
