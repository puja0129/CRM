<?php
/**
 * Get User Info for Contact Sidebar
 */
error_reporting(0);
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'No user id']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id, u.username, u.role, us.status_message as about
    FROM users u
    LEFT JOIN user_status us ON u.id = us.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($user) {
    // If username consists only of numbers and + / - / spaces, it might be a mobile number
    $isMobile = preg_match('/^[+\d\s-]+$/', $user['username']);
    $user['display_mobile'] = $isMobile ? $user['username'] : ''; 
    $user['display_name'] = $user['username'];
    $user['success'] = true;
    echo json_encode($user);
} else {
    echo json_encode(['success' => false, 'error' => 'User not found']);
}
?>
