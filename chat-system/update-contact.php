<?php
/**
 * update-contact.php
 * Handles saving contact name, about text, and avatar upload.
 * Called via fetch() AJAX from contact-info.php
 */
error_reporting(0);
session_start();
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

$user_id = $_SESSION['id'] ?? null;
if (!$user_id) {
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$contact_id = intval($_POST['contact_id'] ?? 0);
$action     = trim($_POST['action'] ?? '');

if (!$contact_id || !$action) {
    echo json_encode(['success' => false, 'error' => 'Missing contact_id or action']);
    exit;
}

// Security: users can only edit their own profile/contact info
if ($contact_id !== (int)$user_id) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized: you can only edit your own profile']);
    exit;
}

// Ensure avatar column exists (silent)
try { $conn->query("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(500) NULL DEFAULT NULL"); } catch (Exception $e) {}
// Ensure user_status table exists (silent)
try { $conn->query("CREATE TABLE IF NOT EXISTS user_status (user_id INT PRIMARY KEY, status VARCHAR(20) NOT NULL DEFAULT 'offline', status_message VARCHAR(255) NULL, last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)"); } catch (Exception $e) {}

try {
    /* ── NAME ── */
    if ($action === 'name') {
        $name = trim($_POST['value'] ?? '');
        if (strlen($name) < 2) {
            echo json_encode(['success' => false, 'error' => 'Name must be at least 2 characters']);
            exit;
        }
        $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $contact_id);
        if ($stmt->execute()) {
            // Update session if user is editing their own profile
            if ($contact_id == $user_id) $_SESSION['username'] = $name;
            echo json_encode(['success' => true, 'name' => $name]);
        } else {
            echo json_encode(['success' => false, 'error' => 'DB update failed']);
        }
    }

    /* ── ABOUT ── */
    elseif ($action === 'about') {
        $about = trim($_POST['value'] ?? '');
        $stmt = $conn->prepare(
            "INSERT INTO user_status (user_id, status_message) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE status_message = ?"
        );
        $stmt->bind_param("iss", $contact_id, $about, $about);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'about' => $about]);
        } else {
            echo json_encode(['success' => false, 'error' => 'DB update failed']);
        }
    }

    /* ── AVATAR ── */
    elseif ($action === 'avatar') {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
            exit;
        }
        $file    = $_FILES['avatar'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'error' => 'Invalid file type. Allowed: jpg, jpeg, png, gif, webp']);
            exit;
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'error' => 'File too large. Max 5MB allowed']);
            exit;
        }

        $uploadDir = 'uploads/avatars/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $newFileName = 'contact_' . $contact_id . '_' . time() . '.' . $ext;
        $destPath    = $uploadDir . $newFileName;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->bind_param("si", $destPath, $contact_id);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'avatar' => $destPath]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to save avatar path in DB']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file']);
        }
    }

    /* ── BATCH SAVE (name + about together) ── */
    elseif ($action === 'save_all') {
        $name  = trim($_POST['name']  ?? '');
        $about = trim($_POST['about'] ?? '');
        $errors = [];

        if (strlen($name) >= 2) {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->bind_param("si", $name, $contact_id);
            if (!$stmt->execute()) $errors[] = 'Name update failed';
            else if ($contact_id == $user_id) $_SESSION['username'] = $name;
        }

        $stmt2 = $conn->prepare(
            "INSERT INTO user_status (user_id, status_message) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE status_message = ?"
        );
        $stmt2->bind_param("iss", $contact_id, $about, $about);
        if (!$stmt2->execute()) $errors[] = 'About update failed';

        if (empty($errors)) {
            echo json_encode(['success' => true, 'name' => $name, 'about' => $about]);
        } else {
            echo json_encode(['success' => false, 'error' => implode('; ', $errors)]);
        }
    }

    else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
