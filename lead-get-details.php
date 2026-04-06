<?php
require 'config.php';
require 'functions.php';
requireLogin();

header('Content-Type: application/json');
error_reporting(0); 

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['error' => 'No ID provided']);
    exit;
}

$id = $_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT leads.*, u1.username AS assigned_user 
                           FROM leads 
                           LEFT JOIN users u1 ON leads.assigned_to = u1.id 
                           WHERE leads.id = ?");
    $stmt->execute([$id]);
    $lead = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($lead) {
        // Follow-up 
        if (empty($lead['followup']) || $lead['followup'] == '0000-00-00' || $lead['followup'] == '0000-00-00 00:00:00') {
            $lead['followup'] = 'N/A';
        } else {
            $lead['followup'] = date("d-M-Y", strtotime($lead['followup']));
        }
        
        // Meeting Detail 
        if (empty($lead['meeting_datetime']) || $lead['meeting_datetime'] == '0000-00-00 00:00:00' || $lead['meeting_datetime'] == '0000-00-00') {
            $lead['meeting_datetime'] = 'N/A';
        } else {
            $lead['meeting_datetime'] = date("d-M-Y h:i A", strtotime($lead['meeting_datetime']));
        }
       
      
        foreach($lead as $key => $value) {
           
            if ($value === null || trim($value) === "") {
                $lead[$key] = "N/A";
            }
        }

        echo json_encode($lead);
    } else {
        echo json_encode(['error' => 'Lead not found']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Server Error: ' . $e->getMessage()]);
}