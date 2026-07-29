<?php
// Database connection
$host = 'localhost';
$db = 'crm_vtl';
$user = 'root';      // Change as per your DB user
$pass = '';          // Change as per your DB password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Global MySQLi Connection (Legacy support for Chat System)
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("MySQLi Connection failed: " . $conn->connect_error);
}
$conn->set_charset($charset);
?>