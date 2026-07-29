<?php
/**
 * update-contact-meta.php
 * Saves per-user CRM metadata for a contact: display name alias, tags, notes.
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

$contact_id = intval($_POST['contact_id'] ?? 0);
if (!$contact_id) {
    echo json_encode(['success' => false, 'error' => 'Missing contact_id']);
    exit;
}

$display_name = trim($_POST['display_name'] ?? '');
$tags = trim($_POST['tags'] ?? '');
$notes = trim($_POST['notes'] ?? '');

// Limit input sizes defensively
if (strlen($display_name) > 255) $display_name = substr($display_name, 0, 255);
if (strlen($tags) > 255) $tags = substr($tags, 0, 255);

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

try {
    $stmt = $conn->prepare("
      INSERT INTO chat_contact_meta (owner_id, contact_id, display_name, tags, notes)
      VALUES (?, ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''))
      ON DUPLICATE KEY UPDATE
        display_name = VALUES(display_name),
        tags = VALUES(tags),
        notes = VALUES(notes)
    ");
    $stmt->bind_param("iisss", $me, $contact_id, $display_name, $tags, $notes);
    $ok = $stmt->execute();
    if (!$ok) {
        echo json_encode(['success' => false, 'error' => 'DB update failed']);
        exit;
    }
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

