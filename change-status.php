<?php
require 'config.php';
require 'functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lead_id = intval($_POST['lead_id']);
    $status = trim($_POST['status']);

    $allowed = ['pending','running','confirm']; 
    if (!in_array($status, $allowed)) {
        echo 'error';
        exit;
    }

    $stmt = $pdo->prepare("UPDATE leads SET status = ? WHERE id = ?");
    if ($stmt->execute([$status, $lead_id])) {
        echo 'success';
    } else {
        echo 'error';
    }
}
?>
