<?php
require 'config.php';
require 'functions.php';
requireLogin();

$currentUserRole = strtolower(getUserRole());

if ($currentUserRole !== 'admin' && $currentUserRole !== 'tm' && $currentUserRole !== 'manager') {
    setFlash('error', 'Access Denied', 'Administrators, Tech Managers, or Managers only.');
    header('Location: dashboard.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$currentUserId = (int)($_SESSION['id'] ?? 0);

if ($id <= 0 || $id === $currentUserId) {
    $message = $id <= 0 ? 'Invalid user ID provided.' : 'You cannot delete yourself.';
    setFlash('error', 'Invalid Request', $message);
    header('Location: user-index.php'); 
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        setFlash('error', 'Not Found', 'The user you are trying to delete does not exist.');
        header('Location: user-index.php');
        exit;
    }

    if ($currentUserRole === 'tm' && strtolower($user['role'] ?? '') !== 'tech') {
        setFlash('error', 'Access Denied', 'Tech Managers can only remove technical staff.');
        header('Location: user-index.php');
        exit;
    }

    $username = htmlspecialchars($user['username'] ?? 'Unknown', ENT_QUOTES, 'UTF-8');

    // 1. Delete related records first (avoid FK constraint errors)
    $pdo->prepare("DELETE FROM user_profiles WHERE user_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM user_status WHERE user_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM pinned_chats WHERE user_id = ? OR contact_id = ?")->execute([$id, $id]);
    $pdo->prepare("DELETE FROM muted_chats WHERE user_id = ? OR contact_id = ?")->execute([$id, $id]);
    $pdo->prepare("DELETE FROM chat_contact_meta WHERE owner_id = ? OR contact_id = ?")->execute([$id, $id]);
    $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$id, $id]);
    $pdo->prepare("DELETE FROM chat_group_members WHERE user_id = ?")->execute([$id]);

    // 2. Execute Main User Deletion
    $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
    
    if ($del->execute([$id])) {
        if ($del->rowCount() > 0) {
            setFlash('success', 'User Deleted', "Account for \"$username\" has been removed successfully.");
        } else {
            setFlash('error', 'Delete Failed', 'The user record could not be deleted.');
        }
    } else {
        setFlash('error', 'Delete Failed', 'The database query did not complete correctly.');
    }

} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
        setFlash('error', 'Cannot Delete', 'Constraint Error: ' . $e->getMessage());
    } else {
        error_log("User deletion error for ID $id: " . $e->getMessage());
        setFlash('error', 'System Error', 'An error occurred: ' . $e->getMessage());
    }
} catch (Exception $e) {
    error_log("Unexpected error during user deletion: " . $e->getMessage());
    setFlash('error', 'System Error', 'An unexpected error occurred. Please try again.');
}

header('Location: user-index.php');
exit;
