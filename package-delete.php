<?php
require 'config.php';
require 'functions.php';
requireLogin();


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}


if (!isset($_POST['pid'])) {
    die("Lead ID missing.");
}

$pid = (int)$_POST['pid'];


$role = getUserRole();
if (!in_array($role, ['admin', 'sales'])) {
    die("Access denied.");
}


$stmt = $pdo->prepare("DELETE FROM packages WHERE pid = ?");
$stmt->execute([$pid]);


header("Location: package.php?success=Lead deleted successfully");
exit;