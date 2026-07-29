<?php
require 'config.php';
require 'functions.php';
require 'lead_duplicate_helper.php';

// Ensure user is logged in
requireLogin();

// Autoload composer dependencies if present (for PhpSpreadsheet)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

$action = $_REQUEST['action'] ?? '';

if ($action === 'download_skipped') {
    // Handle CSV download of skipped duplicate records
    $skipped = $_SESSION['skipped_duplicate_leads'] ?? [];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=skipped_duplicate_leads_' . date('Y-m-d_H-i-s') . '.csv');
    
    $output = fopen('php://output', 'w');
    // Write CSV Header
    fputcsv($output, ['Company', 'Person', 'Mobile', 'Reason']);

    if (!empty($skipped)) {
        foreach ($skipped as $row) {
            fputcsv($output, [
                $row['company'] ?? '',
                $row['person'] ?? '',
                $row['mobile'] ?? '',
                $row['reason'] ?? 'Duplicate Lead'
            ]);
        }
    }
    fclose($output);
    exit;
}

header('Content-Type: application/json');

try {
    switch ($action) {
        case 'check_duplicate':
            $company_name = sanitize($_POST['company_name'] ?? '');
            $mobile       = sanitize($_POST['mobile'] ?? '');
            $person_name  = sanitize($_POST['person_name'] ?? '');
            $exclude_id   = (int)($_POST['exclude_id'] ?? 0);

            $result = checkLeadDuplicate($pdo, $company_name, $mobile, $person_name, $exclude_id);

            if ($result['is_duplicate']) {
                echo json_encode([
                    'success'       => true,
                    'is_duplicate'  => true,
                    'matched_field' => $result['matched_field'],
                    'matched_value' => $result['matched_value'],
                    'message'       => 'Duplicate lead found. This lead already exists.'
                ]);
            } else {
                echo json_encode([
                    'success'      => true,
                    'is_duplicate' => false,
                    'message'      => 'No duplicate found. This lead is unique.'
                ]);
            }
            break;

        case 'scan_duplicates':
            $scan = scanDuplicateLeads($pdo);
            echo json_encode([
                'success'           => true,
                'total_scanned'     => $scan['total_scanned'],
                'total_unique'      => $scan['total_unique'],
                'total_duplicates'  => $scan['total_duplicates'],
                'duplicate_records' => array_map(function($item) {
                    return [
                        'company_name' => $item['company_name'],
                        'person_name'  => $item['person_name'],
                        'mobile'       => $item['mobile'],
                        'reason'       => $item['reason']
                    ];
                }, array_slice($scan['duplicate_records'], 0, 100))
            ]);
            break;

        case 'remove_duplicates':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
                exit;
            }
            $username = $_SESSION['username'] ?? 'User #' . $_SESSION['id'];
            $result = removeDuplicateLeads($pdo, $_SESSION['id'], $username);
            echo json_encode([
                'success'          => true,
                'removed_count'    => $result['removed_count'],
                'remaining_unique' => $result['remaining_unique'],
                'message'          => 'Duplicate Cleanup Completed'
            ]);
            break;

        case 'merge_duplicates':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
                exit;
            }
            $username = $_SESSION['username'] ?? 'User #' . $_SESSION['id'];
            $result = mergeDuplicateLeads($pdo, $_SESSION['id'], $username);
            echo json_encode([
                'success'          => true,
                'merged_count'     => $result['merged_count'],
                'remaining_unique' => $result['remaining_unique'],
                'message'          => 'Duplicate Merge Completed'
            ]);
            break;

        case 'import_leads':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
                exit;
            }

            if (!isset($_FILES['lead_file']) || $_FILES['lead_file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'Please upload a valid CSV or Excel file.']);
                exit;
            }

            $fileTmpPath = $_FILES['lead_file']['tmp_name'];
            $fileName    = $_FILES['lead_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (!in_array($fileExtension, ['csv', 'xlsx', 'xls'])) {
                echo json_encode(['success' => false, 'message' => 'Unsupported file format. Please upload CSV or Excel (.xlsx, .xls).']);
                exit;
            }

            $rows = [];

            if (class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                try {
                    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fileTmpPath);
                    $worksheet = $spreadsheet->getActiveSheet();
                    $rows = $worksheet->toArray();
                } catch (Exception $e) {
                    // Fallback to CSV parsing if CSV
                    if ($fileExtension === 'csv') {
                        $rows = array_map('str_getcsv', file($fileTmpPath));
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Error reading file: ' . $e->getMessage()]);
                        exit;
                    }
                }
            } elseif ($fileExtension === 'csv') {
                $rows = array_map('str_getcsv', file($fileTmpPath));
            } else {
                echo json_encode(['success' => false, 'message' => 'PhpSpreadsheet extension is required for Excel files. Please upload a CSV file.']);
                exit;
            }

            if (empty($rows)) {
                echo json_encode(['success' => false, 'message' => 'The uploaded file is empty.']);
                exit;
            }

            // Extract header and map column indexes
            $header = array_shift($rows);
            $colMap = [];
            foreach ($header as $index => $colName) {
                $cleanCol = strtolower(trim(preg_replace('/[^a-zA-Z0-9_\s]/', '', (string)$colName)));
                if (in_array($cleanCol, ['company', 'company name', 'company_name'])) {
                    $colMap['company_name'] = $index;
                } elseif (in_array($cleanCol, ['person', 'person name', 'person_name', 'contact person', 'name'])) {
                    $colMap['person_name'] = $index;
                } elseif (in_array($cleanCol, ['mobile', 'phone', 'mobile number', 'phone number', 'contact'])) {
                    $colMap['mobile'] = $index;
                } elseif (in_array($cleanCol, ['email', 'email address'])) {
                    $colMap['email'] = $index;
                } elseif (in_array($cleanCol, ['website'])) {
                    $colMap['website'] = $index;
                } elseif (in_array($cleanCol, ['meeting address', 'address', 'location'])) {
                    $colMap['meeting_address'] = $index;
                } elseif (in_array($cleanCol, ['status'])) {
                    $colMap['status'] = $index;
                } elseif (in_array($cleanCol, ['note', 'notes', 'remarks', 'remark'])) {
                    $colMap['remarks'] = $index;
                }
            }

            // Default fallback column mapping if headers don't match
            if (!isset($colMap['company_name'])) $colMap['company_name'] = 0;
            if (!isset($colMap['person_name']))  $colMap['person_name']  = 1;
            if (!isset($colMap['mobile']))       $colMap['mobile']       = 2;

            $total_records = 0;
            $imported_count = 0;
            $duplicate_skipped_count = 0;
            $skipped_records = [];

            // Local tracking within import batch to prevent duplicates within the file
            $batch_company = [];
            $batch_mobile  = [];
            $batch_person  = [];

            $insertStmt = $pdo->prepare("INSERT INTO leads 
                (company_name, person_name, mobile, email, website, meeting_address, status, remarks, assigned_to, created_by, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

            foreach ($rows as $row) {
                $company_name = trim($row[$colMap['company_name']] ?? '');
                $person_name  = trim($row[$colMap['person_name']] ?? '');
                $mobile       = trim($row[$colMap['mobile']] ?? '');
                $email        = isset($colMap['email']) ? trim($row[$colMap['email']] ?? '') : '';
                $website      = isset($colMap['website']) ? trim($row[$colMap['website']] ?? '') : '';
                $address      = isset($colMap['meeting_address']) ? trim($row[$colMap['meeting_address']] ?? '') : '';
                $status       = isset($colMap['status']) ? strtolower(trim($row[$colMap['status']] ?? 'pending')) : 'pending';
                $remarks      = isset($colMap['remarks']) ? trim($row[$colMap['remarks']] ?? '') : '';

                if (!in_array($status, ['pending', 'running', 'confirm', 'dead'])) {
                    $status = 'pending';
                }

                // Ignore completely empty rows
                if (empty($company_name) && empty($person_name) && empty($mobile)) {
                    continue;
                }

                $total_records++;

                // 1. Check against DB
                $dbCheck = checkLeadDuplicate($pdo, $company_name, $mobile, $person_name);
                if ($dbCheck['is_duplicate']) {
                    $duplicate_skipped_count++;
                    $skipped_records[] = [
                        'company' => $company_name,
                        'person'  => $person_name,
                        'mobile'   => $mobile,
                        'reason'   => 'Duplicate ' . $dbCheck['matched_field']
                    ];
                    continue;
                }

                // 2. Check against batch tracking
                $comp_clean = trim(mb_strtolower($company_name));
                $pers_clean = trim(mb_strtolower($person_name));
                $mob_norm   = normalizeMobile($mobile);

                $batch_reason = null;
                if ($comp_clean !== '' && isset($batch_company[$comp_clean])) {
                    $batch_reason = 'Duplicate Company';
                } elseif ($mob_norm !== '' && isset($batch_mobile[$mob_norm])) {
                    $batch_reason = 'Duplicate Mobile';
                } elseif ($pers_clean !== '' && isset($batch_person[$pers_clean])) {
                    $batch_reason = 'Duplicate Person';
                }

                if ($batch_reason !== null) {
                    $duplicate_skipped_count++;
                    $skipped_records[] = [
                        'company' => $company_name,
                        'person'  => $person_name,
                        'mobile'   => $mobile,
                        'reason'   => $batch_reason
                    ];
                    continue;
                }

                // Lead is unique -> insert
                $insertStmt->execute([
                    $company_name,
                    $person_name,
                    $mobile,
                    $email,
                    $website,
                    $address,
                    $status,
                    $remarks,
                    $_SESSION['id'],
                    $_SESSION['id']
                ]);

                $imported_count++;

                if ($comp_clean !== '') $batch_company[$comp_clean] = true;
                if ($mob_norm !== '')   $batch_mobile[$mob_norm]   = true;
                if ($pers_clean !== '') $batch_person[$pers_clean] = true;
            }

            // Save skipped records in session for download
            $_SESSION['skipped_duplicate_leads'] = $skipped_records;

            // Log import activity
            $username = $_SESSION['username'] ?? 'User #' . $_SESSION['id'];
            logActivity($pdo, $_SESSION['id'], $username, 'IMPORT_LEADS', "Imported $imported_count unique leads from '$fileName'. Skipped $duplicate_skipped_count duplicates out of $total_records total records.");

            echo json_encode([
                'success'                 => true,
                'total_records'           => $total_records,
                'imported_count'          => $imported_count,
                'duplicate_skipped_count' => $duplicate_skipped_count,
                'has_skipped'             => ($duplicate_skipped_count > 0)
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action specified.']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
