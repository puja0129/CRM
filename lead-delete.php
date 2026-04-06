<?php
require 'config.php';
require 'functions.php';
requireLogin();


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}


if (!isset($_POST['lead_id'])) {
    die("Lead ID missing.");
}

$lead_id = (int)$_POST['lead_id'];


$role = getUserRole();
if (!in_array($role, ['admin', 'sales'])) {
    die("Access denied.");
}


$stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
$stmt->execute([$lead_id]);


header("Location: leads.php?success=Lead deleted successfully");
exit;
