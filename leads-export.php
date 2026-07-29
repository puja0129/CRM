<?php
// leads-export.php
// Export all lead details to Excel (CSV) with filter support and complete data.

require_once 'config.php';
require_once 'functions.php';
require_once 'lead_duplicate_helper.php';
requireLogin();

$user_id = $_SESSION['id'];
$role = getUserRole();

$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$meeting_status_filter = isset($_GET['meeting_status_filter']) ? trim($_GET['meeting_status_filter']) : '';
$call_status_filter = isset($_GET['call_status_filter']) ? trim($_GET['call_status_filter']) : '';
$search_company = isset($_GET['search_company']) ? trim($_GET['search_company']) : '';
$search_mobile = isset($_GET['search_mobile']) ? trim($_GET['search_mobile']) : '';
$dup_filter = isset($_GET['dup_filter']) ? trim($_GET['dup_filter']) : 'all';

$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$assigned_filter = isset($_GET['assigned_user']) ? trim($_GET['assigned_user']) : '';

// Duplicate detection scan
$dupScan = scanDuplicateLeads($pdo);
$duplicate_ids = $dupScan['duplicate_ids'];

$where = " WHERE 1=1";
$params = [];

if ($role !== 'admin' && $role !== 'manager') {
    $where .= " AND leads.assigned_to = ?";
    $params[] = $user_id;
} elseif (!empty($assigned_filter)) {
    $where .= " AND leads.assigned_to = ?";
    $params[] = $assigned_filter;
}

if ($status_filter) {
    $where .= " AND LOWER(TRIM(leads.status)) = ?";
    $params[] = strtolower($status_filter);
}

if ($meeting_status_filter) {
    $where .= " AND LOWER(TRIM(leads.meeting_status)) = ?";
    $params[] = strtolower($meeting_status_filter);
}

if ($call_status_filter) {
    $where .= " AND LOWER(TRIM(leads.call_status)) = ?";
    $params[] = strtolower($call_status_filter);
}

if ($search_company !== '') {
    $where .= " AND (leads.company_name LIKE ? OR leads.mobile LIKE ? OR leads.person_name LIKE ?)";
    $params[] = "%$search_company%";
    $params[] = "%$search_company%";
    $params[] = "%$search_company%";
}

if ($date_from) {
    $where .= " AND DATE(leads.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $where .= " AND DATE(leads.created_at) <= ?";
    $params[] = $date_to;
}

if ($dup_filter === 'duplicates') {
    if (!empty($duplicate_ids)) {
        $where .= " AND leads.id IN (" . implode(',', array_map('intval', $duplicate_ids)) . ")";
    } else {
        $where .= " AND 1=0";
    }
} elseif ($dup_filter === 'unique') {
    if (!empty($duplicate_ids)) {
        $where .= " AND leads.id NOT IN (" . implode(',', array_map('intval', $duplicate_ids)) . ")";
    }
}

// Fetch all matching data without LIMIT for complete Excel export
$query = "SELECT leads.*, 
                 u1.username AS assigned_user, 
                 COALESCE(u2.username, u1.username, 'Admin') AS creator_name,
                 (SELECT COUNT(DISTINCT qid) FROM quotadetail WHERE quotadetail.lead_id = leads.id OR quotadetail.mobile = leads.mobile) as quotation_count
          FROM leads 
          LEFT JOIN users u1 ON leads.assigned_to = u1.id 
          LEFT JOIN users u2 ON leads.created_by = u2.id 
          $where 
          ORDER BY leads.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if PhpSpreadsheet is available for native XLSX export with formatted column widths
$usePhpSpreadsheet = false;
if (file_exists('vendor/autoload.php')) {
    require_once 'vendor/autoload.php';
    if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        $usePhpSpreadsheet = true;
    }
}

if ($usePhpSpreadsheet) {
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Leads Export');

    $headers = [
        'A1' => 'Sr. No.',
        'B1' => 'Lead ID',
        'C1' => 'Entry Date',
        'D1' => 'Entry Time',
        'E1' => 'Company Name',
        'F1' => 'Person Name',
        'G1' => 'Mobile Number',
        'H1' => 'Email',
        'I1' => 'Lead Status',
        'J1' => 'Call Status',
        'K1' => 'Meeting Status',
        'L1' => 'Followup Date',
        'M1' => 'Meeting Date',
        'N1' => 'Duplicate Status',
        'O1' => 'Assigned Staff',
        'P1' => 'Created By',
        'Q1' => 'Quotations Count',
        'R1' => 'Notes / Remarks'
    ];

    foreach ($headers as $cell => $text) {
        $sheet->setCellValue($cell, $text);
    }

    // Style Header Row
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'startColor' => ['rgb' => '4361EE']
        ],
        'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
    ];
    $sheet->getStyle('A1:R1')->applyFromArray($headerStyle);

    $row = 2;
    $sr_no = 1;
    foreach ($leads as $lead) {
        $createdAt = !empty($lead['created_at']) ? strtotime($lead['created_at']) : null;
        $entryDate = $createdAt ? date('d-M-Y', $createdAt) : 'N/A';
        $entryTime = $createdAt ? date('h:i A', $createdAt) : 'N/A';

        $followupDate = (!empty($lead['followup']) && $lead['followup'] !== '0000-00-00') 
            ? date('d-M-Y', strtotime($lead['followup'])) 
            : 'N/A';

        $meetingDate = (!empty($lead['meeting_datetime']) && $lead['meeting_datetime'] !== '0000-00-00 00:00:00') 
            ? date('d-M-Y h:i A', strtotime($lead['meeting_datetime'])) 
            : 'N/A';

        $isDuplicate = in_array((int)$lead['id'], $duplicate_ids) ? 'Duplicate' : 'Unique';

        $sheet->setCellValue('A' . $row, $sr_no++);
        $sheet->setCellValue('B' . $row, $lead['id']);
        $sheet->setCellValue('C' . $row, $entryDate);
        $sheet->setCellValue('D' . $row, $entryTime);
        $sheet->setCellValue('E' . $row, $lead['company_name'] ?? '');
        $sheet->setCellValue('F' . $row, $lead['person_name'] ?? '');
        $sheet->setCellValueExplicit('G' . $row, $lead['mobile'] ?? '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('H' . $row, $lead['email'] ?? '');
        $sheet->setCellValue('I' . $row, $lead['status'] ?? 'Pending');
        $sheet->setCellValue('J' . $row, $lead['call_status'] ?? 'Call Not Received');
        $sheet->setCellValue('K' . $row, $lead['meeting_status'] ?? 'Pending');
        $sheet->setCellValue('L' . $row, $followupDate);
        $sheet->setCellValue('M' . $row, $meetingDate);
        $sheet->setCellValue('N' . $row, $isDuplicate);
        $sheet->setCellValue('O' . $row, $lead['assigned_user'] ?? 'N/A');
        $sheet->setCellValue('P' . $row, $lead['creator_name'] ?? 'N/A');
        $sheet->setCellValue('Q' . $row, $lead['quotation_count'] ?? 0);
        $sheet->setCellValue('R' . $row, $lead['note'] ?? '');

        $row++;
    }

    // Auto-fit column widths
    foreach (range('A', 'R') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    $filename = "Leads_Export_" . date('Y-m-d_H-i') . ".xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// Fallback CSV output if PhpSpreadsheet is not loaded
$filename = "Leads_Export_" . date('Y-m-d_H-i') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($output, [
    'Sr. No.',
    'Lead ID',
    'Entry Date',
    'Entry Time',
    'Company Name',
    'Person Name',
    'Mobile Number',
    'Email',
    'Lead Status',
    'Call Status',
    'Meeting Status',
    'Followup Date',
    'Meeting Date',
    'Duplicate Status',
    'Assigned Staff',
    'Created By',
    'Quotations Count',
    'Notes / Remarks'
]);

$sr_no = 1;
foreach ($leads as $lead) {
    $createdAt = !empty($lead['created_at']) ? strtotime($lead['created_at']) : null;
    $entryDate = $createdAt ? date('d-M-Y', $createdAt) : 'N/A';
    $entryTime = $createdAt ? date('h:i A', $createdAt) : 'N/A';

    $followupDate = (!empty($lead['followup']) && $lead['followup'] !== '0000-00-00') 
        ? date('d-M-Y', strtotime($lead['followup'])) 
        : 'N/A';

    $meetingDate = (!empty($lead['meeting_datetime']) && $lead['meeting_datetime'] !== '0000-00-00 00:00:00') 
        ? date('d-M-Y h:i A', strtotime($lead['meeting_datetime'])) 
        : 'N/A';

    $isDuplicate = in_array((int)$lead['id'], $duplicate_ids) ? 'Duplicate' : 'Unique';

    fputcsv($output, [
        $sr_no++,
        $lead['id'],
        $entryDate,
        $entryTime,
        $lead['company_name'] ?? '',
        $lead['person_name'] ?? '',
        "'" . ($lead['mobile'] ?? ''),
        $lead['email'] ?? '',
        $lead['status'] ?? 'Pending',
        $lead['call_status'] ?? 'Call Not Received',
        $lead['meeting_status'] ?? 'Pending',
        $followupDate,
        $meetingDate,
        $isDuplicate,
        $lead['assigned_user'] ?? 'N/A',
        $lead['creator_name'] ?? 'N/A',
        $lead['quotation_count'] ?? 0,
        $lead['note'] ?? ''
    ]);
}

fclose($output);
exit;