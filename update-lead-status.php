<?php
require 'config.php';
require 'functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id']) && isset($_POST['status'])) {
    $id = intval($_POST['id']);
    $status = trim($_POST['status']);

    $stmt = $pdo->prepare("UPDATE leads SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $id])) {
        echo "success"; 
    } else {
        echo "error";
    }
}
?>