<?php
require 'config.php';
require 'functions.php';
requireLogin();

// 1. Role Verification (Case-Insensitive)
if (strtolower(getUserRole()) !== 'admin') {
    setFlash('error', 'Access Denied', 'Administrators only.');
    header('Location: users.php');
    exit;
}

// 2. Identification (Support GET for simplicity with current CRM links)
$id = (int)($_GET['id'] ?? 0);

// 3. Prevent Self-Deletion or Invalid IDs
if ($id <= 0 || $id == (int)($_SESSION['id'] ?? 0)) {
    setFlash('error', 'Invalid Request', 'You cannot delete yourself or an invalid user.');
    header('Location: users.php'); 
    exit;
}

try {
    // 4. Verify User Presence
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        setFlash('error', 'Not Found', 'The user you are trying to delete does not exist.');
        header('Location: users.php');
        exit;
    }

    $username = $user['username'];

    // 5. Execute Deletion
    $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
    if ($del->execute([$id])) {
        setFlash('success', 'User Deleted', "Account for \"$username\" has been removed.");
    } else {
        setFlash('error', 'Delete Failed', 'The database query did not complete correctly.');
    }

} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
        setFlash('error', 'Cannot Delete', 'This user is linked to Leads or Tasks. Reassign them first.');
    } else {
        setFlash('error', 'System Error', $e->getMessage());
    }
}

header('Location: users.php');
exit;
