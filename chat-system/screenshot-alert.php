<?php
/**
 * screenshot-alert.php
 * Handles screenshot detection logging and alert retrieval.
 */
error_reporting(0);
session_start();
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? 'get';

// ── LOG: Called when receiver presses PrintScreen ──────────────────────────
if ($action === 'log' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $viewer_id  = $_SESSION['id'] ?? 0;
    $message_id = intval($_POST['message_id'] ?? 0);

    if (!$viewer_id || !$message_id) {
        echo json_encode(['success' => false]);
        exit;
    }

    // Try to update the message row (column may not exist yet — fail silently)
    try {
        $stmt = $conn->prepare(
            "UPDATE messages SET screenshot_taken = 1, screenshot_at = NOW(),
             screenshot_count = COALESCE(screenshot_count, 0) + 1
             WHERE id = ?"
        );
        $stmt->bind_param("i", $message_id);
        $stmt->execute();
    } catch (Exception $e) { /* column may not exist — ignore */ }

    echo json_encode(['success' => true]);
    exit;
}

// ── GET: Called by sender to check if someone screenshotted their messages ──
if ($action === 'get') {
    $user_id = intval($_GET['user_id'] ?? ($_SESSION['id'] ?? 0));

    if (!$user_id) {
        echo json_encode([]);
        exit;
    }

    $alerts = [];
    try {
        // Look for messages sent by this user that have been screenshotted since last check
        $stmt = $conn->prepare(
            "SELECT m.id, m.screenshot_at, u.username as viewer_name
             FROM messages m
             JOIN users u ON m.receiver_id = u.id
             WHERE m.sender_id = ?
               AND m.screenshot_taken = 1
               AND m.screenshot_at > DATE_SUB(NOW(), INTERVAL 25 SECOND)
             ORDER BY m.screenshot_at DESC
             LIMIT 5"
        );
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $alerts[] = [
                'message_id'  => $row['id'],
                'viewer_name' => $row['viewer_name'],
                'at'          => $row['screenshot_at'],
            ];
        }
    } catch (Exception $e) { /* table/column may not exist — return empty */ }

    echo json_encode($alerts);
    exit;
}

echo json_encode([]);
