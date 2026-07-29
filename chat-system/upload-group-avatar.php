<?php
error_reporting(0);
require_once __DIR__ . '/../config.php';
session_start();
header('Content-Type: application/json');

$my_id = $_SESSION['id'] ?? null;
if (!$my_id) { echo json_encode(['success' => false, 'error' => 'Unauthorized']); exit; }

$group_id = $_POST['group_id'] ?? null;
if (!$group_id) { echo json_encode(['success' => false, 'error' => 'Group ID required']); exit; }

// Verify permission
$check_stmt = $conn->prepare("SELECT created_by FROM chat_groups WHERE id = ?");
$check_stmt->bind_param("i", $group_id);
$check_stmt->execute();
$group = $check_stmt->get_result()->fetch_assoc();

if (!$group) { echo json_encode(['success' => false, 'error' => 'Group not found']); exit; }
if ($group['created_by'] != $my_id) { echo json_encode(['success' => false, 'error' => 'Permission denied']); exit; }

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/groups/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($file_ext, $allowed_exts)) {
        echo json_encode(['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, and WebP allowed.']);
        exit;
    }

    $new_filename = 'group_' . $group_id . '_' . time() . '.' . $file_ext;
    $dest_path = $upload_dir . $new_filename;

    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest_path)) {
        // Update database
        $stmt = $conn->prepare("UPDATE chat_groups SET avatar = ? WHERE id = ?");
        $stmt->bind_param("si", $dest_path, $group_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'avatar' => $dest_path]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Database update failed']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'File move failed']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error']);
}
