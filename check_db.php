<?php
require 'config.php';
$stmt = $pdo->query('DESCRIBE tasks');
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
