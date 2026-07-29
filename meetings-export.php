<?php
// meetings-export.php
// Export all meeting details to Excel (CSV) with filter support.

require_once 'config.php';
require_once 'functions.php';
requireLogin();

$user_id = $_SESSION['id'];
$role = getUserRole();

$search_q = isset($_GET['search_q']) ? trim($_GET['search_q']) : '';
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : '';
$assigned_filter = isset($_GET['assigned_user']) ? trim($_GET['assigned_user']) : '';
$type_filter = isset($_GET['meeting_type']) ? trim($_GET['meeting_type']) : '';

$where = " WHERE 1=1";
$params = [];

if ($role === 'sales') {
    $where .= " AND (m.assigned_to = ? OR m.created_by = ?)";
    $params[] = $user_id;
    $params[] = $user_id;
} elseif (!empty($assigned_filter)) {
    $where .= " AND m.assigned_to = ?";
    $params[] = $assigned_filter;
}

if (!empty($search_q)) {
    $where .= " AND (l.company_name LIKE ? OR l.person_name LIKE ? OR m.meeting_title LIKE ? OR l.mobile LIKE ?)";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
}

if (!empty($type_filter)) {
    $where .= " AND m.meeting_type = ?";
    $params[] = $type_filter;
}

$today = date('Y-m-d');
if ($filter === 'today') {
    $where .= " AND DATE(m.meeting_start) = ?";
    $params[] = $today;
} elseif ($filter === 'tomorrow') {
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $where .= " AND DATE(m.meeting_start) = ?";
    $params[] = $tomorrow;
} elseif ($filter === 'this_week') {
    $startOfWeek = date('Y-m-d', strtotime('monday this week'));
    $endOfWeek = date('Y-m-d', strtotime('sunday this week'));
    $where .= " AND DATE(m.meeting_start) BETWEEN ? AND ?";
    $params[] = $startOfWeek;
    $params[] = $endOfWeek;
} elseif ($filter === 'completed') {
    $where .= " AND LOWER(TRIM(m.meeting_status)) = 'completed'";
} elseif ($filter === 'cancelled') {
    $where .= " AND LOWER(TRIM(m.meeting_status)) = 'cancelled'";
} elseif ($filter === 'ongoing') {
    $where .= " AND (LOWER(TRIM(m.meeting_status)) = 'ongoing' OR (NOW() BETWEEN m.meeting_start AND m.meeting_end))";
} elseif ($filter === 'upcoming') {
    $where .= " AND m.meeting_start > NOW() AND LOWER(TRIM(m.meeting_status)) NOT IN ('completed', 'cancelled')";
}

// Fetch all matching data without LIMIT for complete Excel export
$query = "SELECT m.*, l.company_name, l.person_name, l.mobile, l.email, 
                 u1.username AS assigned_user_name, 
                 u2.username AS creator_name
          FROM meetings m
          LEFT JOIN leads l ON m.lead_id = l.id
          LEFT JOIN users u1 ON m.assigned_to = u1.id
          LEFT JOIN users u2 ON m.created_by = u2.id
          $where
          ORDER BY m.meeting_start DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output CSV headers for direct Excel download
$filename = "Meetings_Export_" . date('Y-m-d_H-i') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// Insert UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

// CSV Header Row
fputcsv($output, [
    'Sr. No.',
    'Meeting ID',
    'Meeting Title',
    'Meeting Type',
    'Start Date',
    'Start Time',
    'End Date',
    'End Time',
    'Meeting Status',
    'Company Name',
    'Person Name',
    'Mobile Number',
    'Email',
    'Location / Address',
    'Assigned Staff',
    'Created By',
    'Meeting Notes'
]);

// Write Rows
$sr_no = 1;
foreach ($meetings as $m) {
    $startTs = !empty($m['meeting_start']) ? strtotime($m['meeting_start']) : null;
    $endTs = !empty($m['meeting_end']) ? strtotime($m['meeting_end']) : null;

    $startDate = $startTs ? date('d-M-Y', $startTs) : 'N/A';
    $startTime = $startTs ? date('h:i A', $startTs) : 'N/A';
    $endDate = $endTs ? date('d-M-Y', $endTs) : 'N/A';
    $endTime = $endTs ? date('h:i A', $endTs) : 'N/A';

    fputcsv($output, [
        $sr_no++,
        $m['id'],
        $m['meeting_title'] ?? '',
        $m['meeting_type'] ?? '',
        $startDate,
        $startTime,
        $endDate,
        $endTime,
        $m['meeting_status'] ?? 'Pending',
        $m['company_name'] ?? '',
        $m['person_name'] ?? '',
        $m['mobile'] ?? '',
        $m['email'] ?? '',
        $m['meeting_address'] ?? '',
        $m['assigned_user_name'] ?? 'N/A',
        $m['creator_name'] ?? 'N/A',
        $m['meeting_notes'] ?? ''
    ]);
}

fclose($output);
exit;
