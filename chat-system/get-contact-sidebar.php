<?php
/**
 * get-contact-sidebar.php
 * Returns contact info + per-user CRM metadata for the right sidebar.
 */
error_reporting(0);
session_start();
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$me = $_SESSION['id'] ?? null;
if (!$me) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$contact_id = intval($_GET['contact_id'] ?? 0);
if (!$contact_id) {
    echo json_encode(['success' => false, 'error' => 'Missing contact_id']);
    exit;
}

// Ensure meta table exists (silent)
try {
    $conn->query("
      CREATE TABLE IF NOT EXISTS chat_contact_meta (
        owner_id INT NOT NULL,
        contact_id INT NOT NULL,
        display_name VARCHAR(255) NULL,
        tags VARCHAR(255) NULL,
        notes TEXT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (owner_id, contact_id),
        INDEX idx_owner (owner_id),
        INDEX idx_contact (contact_id)
      )
    ");
} catch (Exception $e) {}

// Fetch user core data + status/about + saved meta
$stmt = $conn->prepare("
  SELECT
    u.id,
    u.username,
    u.avatar,
    us.status_message AS about,
    cm.display_name AS contact_display_name,
    cm.tags,
    cm.notes
  FROM users u
  LEFT JOIN user_status us ON u.id = us.user_id
  LEFT JOIN chat_contact_meta cm ON cm.owner_id = ? AND cm.contact_id = u.id
  WHERE u.id = ?
  LIMIT 1
");
$stmt->bind_param("ii", $me, $contact_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['success' => false, 'error' => 'Contact not found']);
    exit;
}

// Compute last interaction (non-group, between me and contact)
$last_interaction = null;
try {
    $li = $conn->prepare("
      SELECT MAX(created_at) AS last_interaction
      FROM messages
      WHERE is_group = 0 AND (
        (sender_id = ? AND receiver_id = ?) OR
        (sender_id = ? AND receiver_id = ?)
      )
    ");
    $li->bind_param("iiii", $me, $contact_id, $contact_id, $me);
    $li->execute();
    $li_row = $li->get_result()->fetch_assoc();
    if ($li_row && !empty($li_row['last_interaction'])) $last_interaction = $li_row['last_interaction'];
} catch (Exception $e) {}

$username = $row['username'] ?? '';
$isMobile = preg_match('/^[+\d\s-]+$/', $username);

echo json_encode([
    'success' => true,
    'id' => (int)$row['id'],
    'username' => $username,
    'display_name' => $row['contact_display_name'] ? $row['contact_display_name'] : $username,
    'about' => $row['about'] ?? null,
    'avatar' => $row['avatar'] ?? null,
    'display_mobile' => $isMobile ? $username : '',
    'tags' => $row['tags'] ?? '',
    'notes' => $row['notes'] ?? '',
    'last_interaction' => $last_interaction,
]);

