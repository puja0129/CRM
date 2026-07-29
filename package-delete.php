<?php
require 'config.php';
require 'functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request method.');
    header("Location: package.php");
    exit;
}

if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
    setFlash('error', 'Security validation failed (CSRF).');
    header("Location: package.php");
    exit;
}

if (!isset($_POST['pid'])) {
    setFlash('error', 'Package ID missing.');
    header("Location: package.php");
    exit;
}

$pid = (int)$_POST['pid'];

$role = getUserRole();
if ($role !== 'admin') {
    setFlash('error', 'Access Denied.', 'Only Administrators are allowed to delete packages.');
    header("Location: package.php");
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM packages WHERE pid = ?");
    $stmt->execute([$pid]);
    
    if ($stmt->rowCount() > 0) {
        setFlash('success', 'Package deleted successfully.');
    } else {
        setFlash('error', 'Package not found or already deleted.');
    }
} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
        setFlash('error', 'Cannot delete package.', 'This package is currently linked to existing quotations.');
    } else {
        setFlash('error', 'Database Error.', $e->getMessage());
    }
}

header("Location: package.php");
exit;