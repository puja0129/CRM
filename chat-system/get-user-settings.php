<?php
/**
 * get-user-settings.php
 * Returns per-user settings (theme, notification tone, etc.) for the chat UI.
 */
error_reporting(0);
session_start();
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$user_id = intval($_GET['user_id'] ?? ($_SESSION['id'] ?? 0));

if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'No user id']);
    exit;
}

$settings = [
    'success' => true,
    'theme'   => 'light',
    'notif_tone' => 'default',
];

// Try to load from user_profiles if the table/column exists
try {
    $stmt = $conn->prepare("SELECT chat_theme FROM user_profiles WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row && !empty($row['chat_theme'])) {
        $settings['theme'] = $row['chat_theme'];
    }
} catch (Exception $e) { /* column may not exist yet */ }

echo json_encode($settings);
