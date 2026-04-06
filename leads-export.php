<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales'])) {
    die("Access denied.");
}

$user_id = $_SESSION['id'];
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_company = isset($_GET['search_company']) ? trim($_GET['search_company']) : '';

// Filters
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$current_date_filter = isset($_GET['current_date']) ? $_GET['current_date'] : '';
$assigned_filter = isset($_GET['assigned_user']) ? $_GET['assigned_user'] : '';

// Base Query - Added leads. prefix to ALL filter columns
$where = " WHERE 1=1";
$params = [];

// Access Control
if ($role !== 'admin') {
    $where .= " AND leads.assigned_to = ?";
    $params[] = $user_id;
} elseif (!empty($assigned_filter)) {
    $where .= " AND leads.assigned_to = ?";
    $params[] = $assigned_filter;
}

if ($status_filter) {
    $where .= " AND leads.status = ?";
    $params[] = $status_filter;
}

if ($search_company !== '') {
    $where .= " AND (leads.company_name LIKE ? OR leads.mobile LIKE ?)";
    $params[] = "%$search_company%";
    $params[] = "%$search_company%";
}

// Fixed Ambiguous error by adding leads. prefix
if ($current_date_filter) {
    $where .= " AND DATE(leads.created_at) = ?";
    $params[] = $current_date_filter;
}

if ($date_from) {
    $where .= " AND DATE(leads.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $where .= " AND DATE(leads.created_at) <= ?";
    $params[] = $date_to;
}

// Data Query for Export
$query = "SELECT leads.*, u1.username AS assigned_user_name 
          FROM leads 
          LEFT JOIN users u1 ON leads.assigned_to = u1.id 
          $where 
          ORDER BY leads.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Excel Headers
$filename = "Leads_Export_" . date('Y-m-d') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Table Header for Excel
echo "Sr.No\tEntry Date\tCompany Name\tPerson Name\tMobile\tEmail\tFollowup\tStatus\tAssigned To\n";

$sr = 1;
foreach ($leads as $row) {
    echo $sr++ . "\t";
    echo date('d-M-Y H:i', strtotime($row['created_at'])) . "\t";
    echo str_replace("\t", " ", $row['company_name']) . "\t";
    echo str_replace("\t", " ", $row['person_name']) . "\t";
    echo $row['mobile'] . "\t";
    echo $row['email'] . "\t";
    echo ($row['followup'] ? date('d-M-Y', strtotime($row['followup'])) : 'N/A') . "\t";
    echo $row['status'] . "\t";
    echo ($row['assigned_user_name'] ?? 'N/A') . "\n";
}
exit;