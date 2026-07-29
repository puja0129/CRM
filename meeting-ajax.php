<?php
// meeting-ajax.php
// AJAX endpoints for CRUD operations and status updates on Meetings.

require_once 'config.php';
require_once 'functions.php';
requireLogin();

header('Content-Type: application/json');

// Helper to send json response
function json_resp($status, $message, $extra = []) {
    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message
    ], $extra));
    exit;
}

// 1. CSRF Verification
$token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
if (!verifyCsrfToken($token)) {
    json_resp('error', 'Invalid CSRF token. Please refresh the page.');
}

// 2. Role-based Permission Check
$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) {
    json_resp('error', 'Unauthorized access.');
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Sync lead meeting_datetime with the earliest upcoming active meeting for that lead
function syncLeadMeetingDatetime($pdo, $lead_id) {
    if ($lead_id <= 0) return;
    $stmt = $pdo->prepare("SELECT meeting_start FROM meetings WHERE lead_id = ? AND meeting_status NOT IN ('Completed', 'Cancelled') ORDER BY meeting_start ASC LIMIT 1");
    $stmt->execute([$lead_id]);
    $nextStart = $stmt->fetchColumn();

    if ($nextStart) {
        $up = $pdo->prepare("UPDATE leads SET meeting_datetime = ? WHERE id = ?");
        $up->execute([$nextStart, $lead_id]);
    } else {
        $up = $pdo->prepare("UPDATE leads SET meeting_datetime = NULL WHERE id = ?");
        $up->execute([$lead_id]);
    }
}

if ($action === 'create') {
    $lead_id = intval($_POST['lead_id'] ?? 0);
    $title = sanitize($_POST['meeting_title'] ?? '');
    $type = sanitize($_POST['meeting_type'] ?? '');
    $start = sanitize($_POST['meeting_start'] ?? '');
    $end = sanitize($_POST['meeting_end'] ?? '');
    $address = sanitize($_POST['meeting_address'] ?? '');
    $notes = sanitize($_POST['meeting_notes'] ?? '');
    $status = sanitize($_POST['meeting_status'] ?? 'Scheduled');
    $assigned_to = intval($_POST['assigned_to'] ?? $_SESSION['id']);

    // Check required fields
    if ($lead_id <= 0 || empty($title) || empty($type) || empty($start) || empty($status)) {
        json_resp('error', 'Please fill in all required fields.');
    }

    // Check date validity
    if (strtotime($end) < strtotime($start)) {
        json_resp('error', 'End date/time cannot be earlier than start date/time.');
    }

    // Check duplicate meeting for same lead with same start time
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM meetings WHERE lead_id = ? AND meeting_start = ?");
    $stmt->execute([$lead_id, $start]);
    if ($stmt->fetchColumn() > 0) {
        json_resp('error', 'A meeting is already scheduled for this lead at the selected start time.');
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO meetings 
            (lead_id, meeting_title, meeting_type, meeting_start, meeting_end, meeting_address, meeting_notes, meeting_status, assigned_to, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $lead_id, $title, $type, $start, $end, $address, $notes, $status, $assigned_to, $_SESSION['id']
        ]);

        $upLead = $pdo->prepare("UPDATE leads SET meeting_status = ? WHERE id = ?");
        $upLead->execute([$status, $lead_id]);

        syncLeadMeetingDatetime($pdo, $lead_id);

        json_resp('success', 'Meeting scheduled successfully.');
    } catch (Exception $e) {
        json_resp('error', 'DB Error: ' . $e->getMessage());
    }
}

elseif ($action === 'update') {
    $meeting_id = intval($_POST['meeting_id'] ?? 0);
    $title = sanitize($_POST['meeting_title'] ?? '');
    $type = sanitize($_POST['meeting_type'] ?? '');
    $start = sanitize($_POST['meeting_start'] ?? '');
    $end = sanitize($_POST['meeting_end'] ?? '');
    $address = sanitize($_POST['meeting_address'] ?? '');
    $notes = sanitize($_POST['meeting_notes'] ?? '');
    $status = sanitize($_POST['meeting_status'] ?? '');
    $assigned_to = intval($_POST['assigned_to'] ?? 0);

    if ($meeting_id <= 0 || empty($title) || empty($type) || empty($start) || empty($status) || $assigned_to <= 0) {
        json_resp('error', 'Please fill in all required fields.');
    }

    // Check date validity
    if (strtotime($end) < strtotime($start)) {
        json_resp('error', 'End date/time cannot be earlier than start date/time.');
    }

    // Check duplicate meeting for same lead with same start time (excluding current meeting)
    $stmt = $pdo->prepare("SELECT lead_id FROM meetings WHERE id = ?");
    $stmt->execute([$meeting_id]);
    $lead_id = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM meetings WHERE lead_id = ? AND meeting_start = ? AND id != ?");
    $stmt->execute([$lead_id, $start, $meeting_id]);
    if ($stmt->fetchColumn() > 0) {
        json_resp('error', 'A meeting is already scheduled for this lead at the selected start time.');
    }

    try {
        $stmt = $pdo->prepare("UPDATE meetings SET
            meeting_title = ?, meeting_type = ?, meeting_start = ?, meeting_end = ?, 
            meeting_address = ?, meeting_notes = ?, meeting_status = ?, assigned_to = ?
            WHERE id = ?");
        $stmt->execute([
            $title, $type, $start, $end, $address, $notes, $status, $assigned_to, $meeting_id
        ]);

        if ($lead_id) {
            $upLead = $pdo->prepare("UPDATE leads SET meeting_status = ? WHERE id = ?");
            $upLead->execute([$status, $lead_id]);
        }

        syncLeadMeetingDatetime($pdo, $lead_id);

        json_resp('success', 'Meeting updated successfully.');
    } catch (Exception $e) {
        json_resp('error', 'DB Error: ' . $e->getMessage());
    }
}

elseif ($action === 'update-status') {
    $meeting_id = intval($_POST['meeting_id'] ?? 0);
    $status = sanitize($_POST['meeting_status'] ?? '');

    if ($meeting_id <= 0 || empty($status)) {
        json_resp('error', 'Missing meeting ID or status.');
    }

    $valid_statuses = ['Pending', 'Scheduled', 'Ongoing', 'Completed', 'Postponed', 'Cancelled'];
    if (!in_array($status, $valid_statuses)) {
        json_resp('error', 'Invalid status value.');
    }

    try {
        $stmtLead = $pdo->prepare("SELECT lead_id FROM meetings WHERE id = ?");
        $stmtLead->execute([$meeting_id]);
        $lead_id = $stmtLead->fetchColumn();

        $stmt = $pdo->prepare("UPDATE meetings SET meeting_status = ? WHERE id = ?");
        $stmt->execute([$status, $meeting_id]);

        if ($lead_id) {
            $upLead = $pdo->prepare("UPDATE leads SET meeting_status = ? WHERE id = ?");
            $upLead->execute([$status, $lead_id]);
        }

        syncLeadMeetingDatetime($pdo, $lead_id);

        json_resp('success', 'Status updated successfully.');
    } catch (Exception $e) {
        json_resp('error', 'DB Error: ' . $e->getMessage());
    }
}

elseif ($action === 'delete') {
    $meeting_id = intval($_POST['meeting_id'] ?? 0);
    if ($meeting_id <= 0) {
        json_resp('error', 'Invalid meeting ID.');
    }

    // Role-based delete check (optional: only admin/manager or assigned user can delete)
    if ($role === 'sales') {
        // Check if assigned or created by the current sales user
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM meetings WHERE id = ? AND (assigned_to = ? OR created_by = ?)");
        $stmt->execute([$meeting_id, $_SESSION['id'], $_SESSION['id']]);
        if ($stmt->fetchColumn() == 0) {
            json_resp('error', 'You do not have permission to delete this meeting.');
        }
    }

    try {
        $stmtLead = $pdo->prepare("SELECT lead_id FROM meetings WHERE id = ?");
        $stmtLead->execute([$meeting_id]);
        $lead_id = $stmtLead->fetchColumn();

        $stmt = $pdo->prepare("DELETE FROM meetings WHERE id = ?");
        $stmt->execute([$meeting_id]);

        syncLeadMeetingDatetime($pdo, $lead_id);

        json_resp('success', 'Meeting deleted successfully.');
    } catch (Exception $e) {
        json_resp('error', 'DB Error: ' . $e->getMessage());
    }
}

else {
    json_resp('error', 'Invalid action.');
}
?>
