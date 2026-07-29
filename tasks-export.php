<?php
error_reporting(0);
ini_set('display_errors', 0);

require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
$userId = $_SESSION['id'];

// Get Filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_query  = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_from     = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to       = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$current_date_filter = isset($_GET['current_date']) ? $_GET['current_date'] : '';
$type_filter         = isset($_GET['task_type']) ? $_GET['task_type'] : '';
$assigned_filter     = isset($_GET['assigned_user']) ? $_GET['assigned_user'] : '';

// --- Filename Logic Start ---
$date_range_label = "All_Dates";
if (!empty($date_from) && !empty($date_to)) {
    $date_range_label = $date_from . "_to_" . $date_to;
} elseif (!empty($date_from)) {
    $date_range_label = "from_" . $date_from;
} elseif (!empty($date_to)) {
    $date_range_label = "until_" . $date_to;
} elseif (!empty($current_date_filter)) {
    $date_range_label = $current_date_filter;
}

$filename = "Task_Report_" . $date_range_label . ".xls";
// --- Filename Logic End ---

// --- 1. Regular Tasks Query ---
$sql1 = "SELECT t.id, t.task_date, t.task_title, t.status, 
                u.username AS created_by, a.username AS assigned_to, 
                CAST('Regular' AS CHAR) COLLATE utf8mb4_unicode_ci as task_type, 
                t.created_at, t.description
         FROM tasks t
         LEFT JOIN users u ON t.created_by = u.id
         LEFT JOIN users a ON t.assigned_to = a.id";

$where1 = [];
$params1 = [];

if ($role !== 'admin' && $role !== 'manager') {
    $where1[] = "(t.created_by = ? OR t.assigned_to = ?)";
    $params1[] = $userId; $params1[] = $userId;
} elseif (!empty($assigned_filter)) {
    $where1[] = "t.assigned_to = ?";
    $params1[] = $assigned_filter;
}

if ($status_filter) { $where1[] = "t.status = ?"; $params1[] = $status_filter; }
if ($search_query) { $where1[] = "(t.task_title LIKE ? OR t.description LIKE ?)"; $params1[] = "%$search_query%"; $params1[] = "%$search_query%"; }
if ($current_date_filter) { $where1[] = "DATE(t.task_date) = ?"; $params1[] = $current_date_filter; }
if ($date_from) { $where1[] = "DATE(t.task_date) >= ?"; $params1[] = $date_from; }
if ($date_to) { $where1[] = "DATE(t.task_date) <= ?"; $params1[] = $date_to; }
if ($type_filter === 'automation') { $where1[] = "1=0"; }

if (!empty($where1)) $sql1 .= " WHERE " . implode(" AND ", $where1);

// --- 2. Automation Tasks Query ---
$sql2 = "SELECT tm.tid as id, CURDATE() as task_date, tm.name as task_title, 
                IFNULL(td.status, CAST('Not started' AS CHAR) COLLATE utf8mb4_unicode_ci) as status,
                CAST('System' AS CHAR) COLLATE utf8mb4_unicode_ci AS created_by, u.username AS assigned_to, 
                CAST('Daily Auto' AS CHAR) COLLATE utf8mb4_unicode_ci as task_type, 
                CURDATE() as created_at, tm.description
         FROM task_master tm
         LEFT JOIN users u ON tm.sid = u.id
         LEFT JOIN task_daily td ON tm.tid = td.tid AND td.completed_date = CURDATE() AND td.sid = tm.sid";

$where2 = ["tm.active = 1"];
$params2 = [];

if ($role !== 'admin' && $role !== 'manager') { $where2[] = "tm.sid = ?"; $params2[] = $userId; }
elseif (!empty($assigned_filter)) { $where2[] = "tm.sid = ?"; $params2[] = $assigned_filter; }

if ($status_filter) {
    if (strtolower($status_filter) == 'done') $where2[] = "td.status = 'Done'";
    else if (strtolower($status_filter) == 'not started') $where2[] = "td.status IS NULL";
    else $where2[] = "1=0";
}
if ($search_query) { $where2[] = "(tm.name LIKE ? OR tm.description LIKE ?)"; $params2[] = "%$search_query%"; $params2[] = "%$search_query%"; }
if ($current_date_filter && $current_date_filter !== date('Y-m-d')) { $where2[] = "1=0"; }
if ($type_filter === 'regular') { $where2[] = "1=0"; }

if (!empty($where2)) $sql2 .= " WHERE " . implode(" AND ", $where2);

// UNION and Execute
$finalSql = "($sql1) UNION ($sql2) ORDER BY created_at DESC";
$stmt = $pdo->prepare($finalSql);
$stmt->execute(array_merge($params1, $params2));
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- 3. Fetch Subtasks ---
$regularTaskIds = [];
foreach ($rows as $r) {
    if ($r['task_type'] === 'Regular') $regularTaskIds[] = $r['id'];
}

$allSubtasks = [];
if (!empty($regularTaskIds)) {
    $placeholders = implode(',', array_fill(0, count($regularTaskIds), '?'));
    $subStmt = $pdo->prepare("SELECT task_id, title, is_done FROM subtasks WHERE task_id IN ($placeholders)");
    $subStmt->execute($regularTaskIds);
    while ($sub = $subStmt->fetch(PDO::FETCH_ASSOC)) {
        $status_text = $sub['is_done'] ? "[DONE]" : "[PENDING]";
        $allSubtasks[$sub['task_id']][] = $status_text . " " . $sub['title'];
    }
}

// --- 4. Excel Generation ---
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");

// Headers
echo "Date\tTask Title\tCategory\tStatus\tCreated By\tAssigned To\tSubtasks / Checklist\n";

foreach ($rows as $row) {
    echo $row['task_date'] . "\t";
    echo str_replace(["\t", "\r", "\n"], " ", $row['task_title']) . "\t";
    echo $row['task_type'] . "\t";
    echo $row['status'] . "\t";
    echo $row['created_by'] . "\t";
    echo $row['assigned_to'] . "\t";

    $subtask_list = "";
    if ($row['task_type'] === 'Regular' && isset($allSubtasks[$row['id']])) {
        $subtask_list = implode(" | ", $allSubtasks[$row['id']]);
    } else {
        $desc_lines = array_filter(preg_split('/\r\n|\r|\n/', $row['description']), 'trim');
        $subtask_list = implode(" | ", $desc_lines);
    }

    echo str_replace("\t", " ", $subtask_list) . "\n";
}
exit;