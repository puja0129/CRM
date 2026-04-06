<?php
require 'config.php';
require 'functions.php';
requireLogin();

header('Content-Type: application/json');


$rawData = file_get_contents("php://input");
$data = json_decode($rawData, true);

if (!$data || !is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'No data received.']);
    exit;
}

try {
    $pdo->beginTransaction();

   
    $sql = "INSERT INTO leads (
                company_name, 
                person_name, 
                mobile, 
                email, 
                website, 
                followup, 
                meeting_datetime, 
                meeting_address, 
                remarks, 
                assigned_to, 
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
    $stmt = $pdo->prepare($sql);

    foreach ($data as $row) {
       
        $followup = !empty($row['followup']) ? date('Y-m-d H:i:s', strtotime($row['followup'])) : null;
        $meet_dt  = !empty($row['meet_dt']) ? date('Y-m-d H:i:s', strtotime($row['meet_dt'])) : null;

      
        $assigned = !empty($row['assigned_to']) ? $row['assigned_to'] : $_SESSION['id'];

        $stmt->execute([
            $row['company'] ?? '',
            $row['person']  ?? '',
            $row['mobile']  ?? '',
            $row['email']   ?? '',
            $row['website'] ?? '',
            $followup,
            $meet_dt,
            $row['meet_adr'] ?? '',
            $row['remark']   ?? '',
            $assigned
        ]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}