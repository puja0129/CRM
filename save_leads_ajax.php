<?php
require 'config.php';
require 'functions.php';
require_once 'lead_duplicate_helper.php';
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
                created_by,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            
    $stmt = $pdo->prepare($sql);

    $inserted_count = 0;
    $skipped_count = 0;

    $batch_company = [];
    $batch_mobile  = [];
    $batch_person  = [];

    foreach ($data as $row) {
        $company_name = trim($row['company'] ?? '');
        $person_name  = trim($row['person'] ?? '');
        $mobile       = trim($row['mobile'] ?? '');

        // Ignore completely empty rows
        if (empty($company_name) && empty($person_name) && empty($mobile)) {
            continue;
        }

        // 1. Check against DB for existing duplicates (Company Name, Mobile Number, or Person Name)
        $dbCheck = checkLeadDuplicate($pdo, $company_name, $mobile, $person_name);
        if ($dbCheck['is_duplicate']) {
            $skipped_count++;
            continue;
        }

        // 2. Check against current Excel import batch
        $comp_clean = trim(mb_strtolower($company_name));
        $pers_clean = trim(mb_strtolower($person_name));
        $mob_norm   = normalizeMobile($mobile);

        if (($comp_clean !== '' && isset($batch_company[$comp_clean])) ||
            ($mob_norm !== '' && isset($batch_mobile[$mob_norm])) ||
            ($pers_clean !== '' && isset($batch_person[$pers_clean]))) {
            $skipped_count++;
            continue;
        }

        $followup = !empty($row['followup']) ? date('Y-m-d H:i:s', strtotime($row['followup'])) : null;
        $meet_dt  = !empty($row['meet_dt']) ? date('Y-m-d H:i:s', strtotime($row['meet_dt'])) : null;
        $assigned = !empty($row['assigned_to']) ? $row['assigned_to'] : $_SESSION['id'];

        $stmt->execute([
            $company_name,
            $person_name,
            $mobile,
            $row['email']   ?? '',
            $row['website'] ?? '',
            $followup,
            $meet_dt,
            $row['meet_adr'] ?? '',
            $row['remark']   ?? '',
            $assigned,
            $_SESSION['id']
        ]);

        $inserted_count++;
        if ($comp_clean !== '') $batch_company[$comp_clean] = true;
        if ($mob_norm !== '')   $batch_mobile[$mob_norm]   = true;
        if ($pers_clean !== '') $batch_person[$pers_clean] = true;
    }

    $pdo->commit();

    $username = $_SESSION['username'] ?? 'User #' . $_SESSION['id'];
    logActivity($pdo, $_SESSION['id'], $username, 'IMPORT_EXCEL_LEADS', "Imported $inserted_count unique leads from Excel upload. Skipped $skipped_count duplicate records.");

    $message = "Saved $inserted_count unique leads successfully.";
    if ($skipped_count > 0) {
        $message .= " ($skipped_count duplicate leads skipped).";
    }

    echo json_encode([
        'success'        => true,
        'inserted_count' => $inserted_count,
        'skipped_count'  => $skipped_count,
        'message'        => $message
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
?>