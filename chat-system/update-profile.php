<?php
/**
 * update-profile.php
 * Handles user profile updates (name, about status).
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

$action = $_POST['action'] ?? '';
$value = $_POST['value'] ?? '';

if (empty($action)) {
    echo json_encode(['success' => false, 'error' => 'Missing action']);
    exit;
}

try {
    // Silent DB fix for avatar column if it doesn't exist
    $conn->query("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(500) NULL DEFAULT NULL");
} catch (Exception $e) {}

try {
    if ($action === 'name') {
        $name = trim($value);
        if (strlen($name) < 2) {
            echo json_encode(['success' => false, 'error' => 'Name too short']);
            exit;
        }
        // Update users table
        $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $user_id);
        if ($stmt->execute()) {
            $_SESSION['username'] = $name; // Update session
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Update failed']);
        }
    } 
    else if ($action === 'about') {
        $about = trim($value);
        // Update or Insert into user_status
        $stmt = $conn->prepare("INSERT INTO user_status (user_id, status_message) VALUES (?, ?) 
                                ON DUPLICATE KEY UPDATE status_message = ?");
        $stmt->bind_param("iss", $user_id, $about, $about);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Update failed']);
        }
    }
    else if ($action === 'avatar') {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error.']);
            exit;
        }

        $file = $_FILES['avatar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.']);
            exit;
        }

        if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            echo json_encode(['success' => false, 'error' => 'File too large. Max 5MB.']);
            exit;
        }

        $uploadDir = 'uploads/avatars/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $newFileName = 'user_' . $user_id . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            // Update users table (avatar = relative path from chat-system/)
            $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->bind_param("si", $destPath, $user_id);
            if ($stmt->execute()) {
                // ✅ Also sync to user_profiles.photo
                $stmtCheck = $conn->prepare("SELECT id FROM user_profiles WHERE user_id = ?");
                $stmtCheck->bind_param("i", $user_id);
                $stmtCheck->execute();
                if ($stmtCheck->get_result()->fetch_assoc()) {
                    $stmtPhoto = $conn->prepare("UPDATE user_profiles SET photo = ? WHERE user_id = ?");
                } else {
                    $stmtPhoto = $conn->prepare("INSERT INTO user_profiles (user_id, photo) VALUES (?, ?)");
                    // swap param order for INSERT
                    $stmtPhoto->bind_param("si", $user_id, $destPath);
                    $stmtPhoto->execute();
                    goto avatar_success;
                }
                $stmtPhoto->bind_param("si", $destPath, $user_id);
                $stmtPhoto->execute();

                avatar_success:
                $_SESSION['avatar'] = $destPath; // Update session immediately
                echo json_encode(['success' => true, 'avatar' => $destPath]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Failed to update avatar in database']);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file.']);
        }
    }
    else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
