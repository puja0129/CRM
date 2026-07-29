<?php
/**
 * Voice Note Upload — v2
 * Accepts 'audio' field (from new chat UI) or legacy 'voice' field.
 * Just stores the file and returns the web path — message insertion
 * is handled by send-enhanced.php.
 */
error_reporting(0);
header('Content-Type: application/json');

// Accept either field name
$fileKey = isset($_FILES['audio']) ? 'audio' : (isset($_FILES['voice']) ? 'voice' : null);

if (!$fileKey || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No audio file received.']);
    exit;
}

$uploadDir = __DIR__ . '/uploads/voice/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$duration = (int)($_POST['duration'] ?? 0);
$fileName = time() . '_voice.webm';
$destPath = $uploadDir . $fileName;
$webPath  = 'uploads/voice/' . $fileName;

if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $destPath)) {
    echo json_encode([
        'success'  => true,
        'file'     => $webPath,
        'duration' => $duration,
        'size'     => filesize($destPath),
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to save voice note.']);
}
?>
