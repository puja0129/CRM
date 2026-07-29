<?php
// chat-system/chat-db.php
// Automatically initializes $conn (MySQLi connection) for the Chat System 
// using database connection variables without requiring changes to config files.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$configPath = __DIR__ . '/../config.php';
if (file_exists($configPath)) {
    require_once $configPath;
}

if ((!isset($conn) || !$conn || ($conn instanceof mysqli && $conn->connect_error)) && isset($host, $user, $pass, $db)) {
    $conn = @new mysqli($host, $user, $pass, $db);
    if ($conn && !$conn->connect_error) {
        $conn->set_charset($charset ?? 'utf8mb4');
    }
}
?>
