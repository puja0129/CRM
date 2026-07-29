<?php
require 'config.php';
require 'functions.php';
requireLogin();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || isset($_POST['ajax']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
        exit;
    }
    setFlash('error', 'Invalid request method.');
    header("Location: leads.php");
    exit;
}

if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Security validation failed (CSRF).']);
        exit;
    }
    setFlash('error', 'Security validation failed (CSRF).');
    header("Location: leads.php");
    exit;
}

if (!isset($_POST['lead_id'])) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Lead ID missing.']);
        exit;
    }
    setFlash('error', 'Lead ID missing.');
    header("Location: leads.php");
    exit;
}

$lead_id = (int)$_POST['lead_id'];

$role = getUserRole();
if (!in_array($role, ['admin', 'manager', 'sales'])) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'You do not have permission to delete leads.']);
        exit;
    }
    setFlash('error', 'You do not have permission to delete leads.');
    header("Location: leads.php");
    exit;
}

try {
    // Re-link or clean dependent records if needed
    try { $pdo->exec("UPDATE quotadetail SET lead_id = NULL WHERE lead_id = $lead_id"); } catch (Exception $e) {}
    try { $pdo->exec("DELETE FROM meetings WHERE lead_id = $lead_id"); } catch (Exception $e) {}

    $stmt = $pdo->prepare("DELETE FROM leads WHERE id = ?");
    $stmt->execute([$lead_id]);

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Lead deleted successfully.']);
        exit;
    }

    setFlash('success', 'Lead Deleted', 'Lead has been removed successfully.');
    header("Location: leads.php");
    exit;

} catch (Exception $e) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Database Error: ' . $e->getMessage()]);
        exit;
    }
    setFlash('error', 'Database Error: ' . $e->getMessage());
    header("Location: leads.php");
    exit;
}
?>
