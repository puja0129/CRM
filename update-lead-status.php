<?php
require 'config.php';
require 'functions.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $current_user_id = $_SESSION['id'] ?? null;
    $current_username = $_SESSION['username'] ?? 'Unknown';

    if (isset($_POST['status'])) {
        $status = trim($_POST['status']);
        $allowed_statuses = ['pending', 'running', 'confirm', 'dead'];
        if (!in_array($status, $allowed_statuses)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid status value.']);
            exit;
        }

        // Get old status for audit log
        $oldStmt = $pdo->prepare("SELECT status, company_name FROM leads WHERE id = ?");
        $oldStmt->execute([$id]);
        $oldLead = $oldStmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("UPDATE leads SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $id])) {
            // Log to activity_logs if table exists
            try {
                $company = $oldLead ? $oldLead['company_name'] : "Lead #$id";
                $old_status = $oldLead ? strtoupper($oldLead['status']) : 'UNKNOWN';
                $new_status = strtoupper($status);
                $detail = "Moved lead '$company' from $old_status to $new_status";
                $logStmt = $pdo->prepare(
                    "INSERT INTO activity_logs (user_id, username, action, details) VALUES (?, ?, 'UPDATE_LEAD_STATUS', ?)"
                );
                $logStmt->execute([$current_user_id, $current_username, $detail]);
            } catch (Exception $e) {
                // Silently fail if activity_logs is unavailable
            }

            echo json_encode(['status' => 'success', 'message' => 'Lead status updated successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database update failed.']);
        }
        exit;
    }

    if (isset($_POST['meeting_status'])) {
        $meeting_status = trim($_POST['meeting_status']);
        $stmt = $pdo->prepare("UPDATE leads SET meeting_status = ? WHERE id = ?");
        if ($stmt->execute([$meeting_status, $id])) {
            // Also sync meeting_status in meetings table for this lead
            $stmtM = $pdo->prepare("UPDATE meetings SET meeting_status = ? WHERE lead_id = ?");
            $stmtM->execute([$meeting_status, $id]);
            echo "success";
        } else {
            echo "error";
        }
        exit;
    }

    if (isset($_POST['call_status'])) {
        $call_status = trim($_POST['call_status']);
        $stmt = $pdo->prepare("UPDATE leads SET call_status = ? WHERE id = ?");
        if ($stmt->execute([$call_status, $id])) {
            echo "success";
        } else {
            echo "error";
        }
        exit;
    }
}
?>