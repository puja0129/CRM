<?php
/**
 * User Status API — v2
 * Actions: update, get, heartbeat, get_all
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$action  = $_POST['action'] ?? $_GET['action'] ?? 'get';
$user_id = $_POST['user_id'] ?? $_GET['user_id'] ?? null;

// ── get_all: returns status of ALL users (for sidebar dots) ──────────────────
if ($action === 'get_all') {
    $stmt = $conn->prepare("
        SELECT us.user_id, us.status, us.status_message, us.last_seen
        FROM user_status us
    ");
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Auto-mark anyone with last_seen > 2 min as offline
    foreach ($rows as &$r) {
        if ($r['last_seen'] && (time() - strtotime($r['last_seen'])) > 120) {
            if (!in_array($r['status'], ['away','in_meeting','busy','offline'])) {
                $r['status'] = 'offline';
            }
        }
    }
    echo json_encode($rows);
    exit;
}

// Require user_id for all other actions
if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'Missing user_id']);
    exit;
}

// ── update ───────────────────────────────────────────────────────────────────
if ($action === 'update') {
    $status  = $_POST['status'] ?? 'online';
    $message = $_POST['status_message'] ?? null;

    $stmt = $conn->prepare("
        INSERT INTO user_status (user_id, status, status_message, last_seen)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE status = ?, status_message = ?, last_seen = NOW()
    ");
    $stmt->bind_param("issss", $user_id, $status, $message, $status, $message);
    $stmt->execute();
    echo json_encode(['success' => true, 'status' => $status]);

// ── get (single user) ────────────────────────────────────────────────────────
} elseif ($action === 'get') {
    $stmt = $conn->prepare("SELECT status, status_message, last_seen FROM user_status WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        $row = ['status' => 'offline', 'status_message' => null, 'last_seen' => null];
    }
    // Auto-offline if > 2 minutes stale
    if ($row['last_seen'] && (time() - strtotime($row['last_seen'])) > 120) {
        if (!in_array($row['status'], ['away','in_meeting','busy'])) {
            $row['status'] = 'offline';
        }
    }
    echo json_encode($row);

// ── heartbeat ────────────────────────────────────────────────────────────────
} elseif ($action === 'heartbeat') {
    $stmt = $conn->prepare("
        INSERT INTO user_status (user_id, status, last_seen)
        VALUES (?, 'online', NOW())
        ON DUPLICATE KEY UPDATE last_seen = NOW(),
            status = IF(status IN ('away','in_meeting','busy'), status, 'online')
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
}
?>
