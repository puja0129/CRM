<?php
/**
 * File Upload Handler — v2
 * Accepts any file type, stores in uploads/, returns web-accessible path.
 */
error_reporting(0);
header('Content-Type: application/json');

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error.']);
    exit;
}

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$originalName = basename($_FILES['file']['name']);
$safeName     = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
$fileName     = time() . '_' . $safeName;
$destPath     = $uploadDir . $fileName;

// Relative web path (same folder structure)
$webPath = 'uploads/' . $fileName;

if (move_uploaded_file($_FILES['file']['tmp_name'], $destPath)) {
    echo json_encode([
        'success' => true,
        'file'    => $webPath,
        'name'    => $originalName,
        'size'    => $_FILES['file']['size'],
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file.']);
}
?>