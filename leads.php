<?php
require 'config.php';
require 'functions.php';
require_once 'lead_duplicate_helper.php';
requireLogin();

// Auto-fix DB Schema for quotadetail (ensures features work without manual migration)
try {
    $pdo->exec("ALTER TABLE quotadetail ADD COLUMN lead_id INT NULL AFTER qid");
} catch (Exception $e) {
}
try {
    $pdo->exec("ALTER TABLE quotadetail ADD COLUMN created_by INT NULL AFTER lead_id");
} catch (Exception $e) {
}

$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) {
    die("Access denied.");
}

$user_id = $_SESSION['id'];
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$meeting_status_filter = isset($_GET['meeting_status_filter']) ? $_GET['meeting_status_filter'] : '';
$call_status_filter = isset($_GET['call_status_filter']) ? $_GET['call_status_filter'] : '';
$search_company = isset($_GET['search_company']) ? trim($_GET['search_company']) : '';
$search_mobile = isset($_GET['search_mobile']) ? trim($_GET['search_mobile']) : '';
$dup_filter = isset($_GET['dup_filter']) ? $_GET['dup_filter'] : 'all';

$today_date = date('Y-m-d');
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$assigned_filter = isset($_GET['assigned_user']) ? $_GET['assigned_user'] : '';

// Duplicate detection scan
$dupScan = scanDuplicateLeads($pdo);
$duplicate_ids = $dupScan['duplicate_ids'];

if ($role === 'admin' || $role === 'manager') {
    $usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username ASC");
} else {
    $usersStmt = $pdo->query("SELECT id, username FROM users WHERE id = " . (int) $user_id);
}
$usersList = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

$limit = isset($_GET['limit']) && in_array((int) $_GET['limit'], [10, 25, 50, 100]) ? (int) $_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1)
    $page = 1;
$offset = ($page - 1) * $limit;

function formatDate($date, $format = "d-M-Y h:i A")
{
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00')
        return 'N/A';
    return date($format, strtotime($date));
}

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
    $params[] = strtolower(trim($status_filter));
}

if ($meeting_status_filter) {
    $where .= " AND LOWER(TRIM(leads.meeting_status)) = ?";
    $params[] = strtolower(trim($meeting_status_filter));
}

if ($call_status_filter) {
    $where .= " AND LOWER(TRIM(leads.call_status)) = ?";
    $params[] = strtolower(trim($call_status_filter));
}

if ($search_company !== '') {
    $where .= " AND (leads.company_name LIKE ? OR leads.mobile LIKE ?)";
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

$count_query = "SELECT COUNT(*) FROM leads" . $where;
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query = "SELECT leads.*, 
                 u1.username AS assigned_user, 
                 COALESCE(u2.username, u1.username, 'Admin') AS creator_name,
                 (SELECT COUNT(DISTINCT qid) FROM quotadetail WHERE quotadetail.lead_id = leads.id OR quotadetail.mobile = leads.mobile) as quotation_count
          FROM leads 
          LEFT JOIN users u1 ON leads.assigned_to = u1.id 
          LEFT JOIN users u2 ON leads.created_by = u2.id 
          $where 
          ORDER BY leads.created_at DESC 
          LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$leads = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads Management | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function scanAndRemoveDuplicates() {
            if (!confirm("Are you sure you want to remove duplicate leads?")) {
                return;
            }

            fetch('lead-duplicate-ajax.php?action=scan_duplicates')
                .then(response => response.json())
                .then(res => {
                    if (!res || !res.success) {
                        alert((res && res.message) ? res.message : 'Failed to scan duplicates.');
                        return;
                    }

                    if (res.total_duplicates === 0) {
                        alert('No Duplicates Found!\nAll lead records in your database are unique.');
                        return;
                    }

                    // Default PHP / Browser Confirmation Box
                    const confirmMsg = "Duplicate Leads Found: " + res.total_duplicates + "\nKeep oldest record and delete duplicate records?";
                    if (confirm(confirmMsg)) {
                        fetch('lead-duplicate-ajax.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'action=remove_duplicates'
                        })
                            .then(r => r.json())
                            .then(rRes => {
                                if (rRes && rRes.success) {
                                    alert("Duplicate Cleanup Completed.\nTotal Duplicate Records Removed: " + rRes.removed_count + "\nRemaining Unique Leads: " + Number(rRes.remaining_unique).toLocaleString());
                                    location.reload();
                                } else {
                                    alert((rRes && rRes.message) ? rRes.message : 'Failed to remove duplicates.');
                                }
                            })
                            .catch(() => {
                                alert('Server error while removing duplicates.');
                            });
                    }
                })
                .catch(() => {
                    alert('Failed to scan leads table.');
                });
        }
    </script>
    <style>
        .status-dropdown {
            appearance: none;
            -webkit-appearance: none;
            text-align: center;
            padding: 4px 12px;
            border-radius: 50px;
            font-weight: 800;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .search-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        }

        .bg-pending {
            background-color: #fffbeb !important;
            color: #f59e0b !important;
            border: 1px solid #f59e0b !important;
        }

        .bg-running {
            background-color: #eef2ff !important;
            color: #4361ee !important;
            border: 1px solid #4361ee !important;
        }

        .bg-completed {
            background-color: #ecfdf5 !important;
            color: #10b981 !important;
            border: 1px solid #10b981 !important;
        }

        .bg-dead {
            background-color: #fef2f2 !important;
            color: #ef4444 !important;
            border: 1px solid #ef4444 !important;
        }

        .bg-call-received {
            background-color: #ecfdf5 !important;
            color: #10b981 !important;
            border: 1px solid #10b981 !important;
        }

        .bg-call-not-received {
            background-color: #fef2f2 !important;
            color: #ef4444 !important;
            border: 1px solid #ef4444 !important;
        }

        .bg-meeting-pending {
            background-color: #fffbeb !important;
            color: #f59e0b !important;
            border: 1px solid #f59e0b !important;
        }

        .bg-meeting-scheduled {
            background-color: #e0f2fe !important;
            color: #0284c7 !important;
            border: 1px solid #0284c7 !important;
        }

        .bg-meeting-ongoing {
            background-color: #fffbeb !important;
            color: #f59e0b !important;
            border: 1px solid #f59e0b !important;
        }

        .bg-meeting-completed {
            background-color: #ecfdf5 !important;
            color: #10b981 !important;
            border: 1px solid #10b981 !important;
        }

        .bg-meeting-postponed {
            background-color: #f3e8ff !important;
            color: #9333ea !important;
            border: 1px solid #9333ea !important;
        }

        .bg-meeting-cancelled {
            background-color: #fef2f2 !important;
            color: #ef4444 !important;
            border: 1px solid #ef4444 !important;
        }

        .bg-meeting-noshow {
            background-color: #f1f5f9 !important;
            color: #64748b !important;
            border: 1px solid #64748b !important;
        }

        .table-responsive {
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch;
        }

        .table th,
        .table td {
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h5 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Leads Directory</h5>
                <div class="d-flex gap-2 flex-wrap align-items-center">
                    <!-- View Mode Toggle -->
                    <div class="btn-group bg-white p-1 rounded-3 shadow-sm border">
                        <a href="leads.php" class="btn btn-sm fw-semibold" style="background:#4361ee;color:#fff;border-radius:7px;">
                            <i class="bi bi-list-ul me-1"></i> Table View
                        </a>
                        <a href="leads-kanban.php" class="btn btn-sm btn-light fw-semibold" style="border-radius:7px;">
                            <i class="bi bi-kanban me-1"></i> Kanban Board
                        </a>
                    </div>
                    <a href="lead-add.php" class="btn btn-primary px-4 fw-bold shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> ADD LEAD
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
                <div class="card-body p-3 p-md-4">
                    <form method="GET" action="leads.php" id="filterForm">
                        <div class="row g-3 align-items-end">
                            <!-- Row 1: Search Lead & Status Filters -->
                            <div class="col-12 col-md-4 col-lg-4">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">Search Lead</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-0"><i
                                            class="bi bi-search text-muted"></i></span>
                                    <input type="text" name="search_company"
                                        class="form-control border-0 bg-light fw-bold"
                                        placeholder="Search Company, Person, Mobile..."
                                        value="<?= htmlspecialchars($search_company) ?>">
                                </div>
                            </div>

                            <div class="col-6 col-md-2 col-lg-2">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">Lead Status</label>
                                <select name="status" class="form-select form-select-sm border-0 bg-light fw-bold"
                                    onchange="this.form.submit()">
                                    <option value="">All Status</option>
                                    <option value="Pending" <?= $status_filter == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Running" <?= $status_filter == 'Running' ? 'selected' : '' ?>>Running</option>
                                    <option value="Confirm" <?= $status_filter == 'Confirm' ? 'selected' : '' ?>>Confirm</option>
                                    <option value="Dead" <?= $status_filter == 'Dead' ? 'selected' : '' ?>>Dead</option>
                                </select>
                            </div>

                            <div class="col-6 col-md-2 col-lg-2">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">Call Status</label>
                                <select name="call_status_filter"
                                    class="form-select form-select-sm border-0 bg-light fw-bold"
                                    onchange="this.form.submit()">
                                    <option value="">All Call Status</option>
                                    <option value="Call Received" <?= strcasecmp($call_status_filter, 'Call Received') === 0 ? 'selected' : '' ?>>Received</option>
                                    <option value="Call Not Received" <?= strcasecmp($call_status_filter, 'Call Not Received') === 0 ? 'selected' : '' ?>>Not Received</option>
                                </select>
                            </div>

                            <div class="col-6 col-md-2 col-lg-2">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">Meeting Status</label>
                                <select name="meeting_status_filter"
                                    class="form-select form-select-sm border-0 bg-light fw-bold"
                                    onchange="this.form.submit()">
                                    <option value="">All Meeting Status</option>
                                    <option value="Pending" <?= strcasecmp($meeting_status_filter, 'Pending') === 0 ? 'selected' : '' ?>>Pending</option>
                                    <option value="Scheduled" <?= strcasecmp($meeting_status_filter, 'Scheduled') === 0 ? 'selected' : '' ?>>Scheduled</option>
                                    <option value="Ongoing" <?= strcasecmp($meeting_status_filter, 'Ongoing') === 0 ? 'selected' : '' ?>>Ongoing</option>
                                    <option value="Completed" <?= strcasecmp($meeting_status_filter, 'Completed') === 0 ? 'selected' : '' ?>>Completed</option>
                                    <option value="Postponed" <?= strcasecmp($meeting_status_filter, 'Postponed') === 0 ? 'selected' : '' ?>>Postponed</option>
                                    <option value="Cancelled" <?= strcasecmp($meeting_status_filter, 'Cancelled') === 0 ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </div>

                            <div class="col-6 col-md-2 col-lg-2">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">Assigned Staff</label>
                                <select name="assigned_user"
                                    class="form-select form-select-sm border-0 bg-light fw-bold"
                                    onchange="this.form.submit()">
                                    <option value="">All Staff</option>
                                    <?php foreach ($usersList as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= $assigned_filter == $u['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($u['username']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Row 2: Dates, Show Count & Action Buttons -->
                            <div class="col-6 col-md-2 col-lg-2">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">From Date</label>
                                <input type="date" name="date_from" id="date_from"
                                    class="form-control form-control-sm border-0 bg-light fw-bold"
                                    value="<?= htmlspecialchars($date_from) ?>" onchange="this.form.submit()">
                            </div>

                            <div class="col-6 col-md-2 col-lg-2">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">To Date</label>
                                <input type="date" name="date_to" id="date_to"
                                    class="form-control form-control-sm border-0 bg-light fw-bold"
                                    value="<?= htmlspecialchars($date_to) ?>" onchange="this.form.submit()">
                            </div>

                            <div class="col-6 col-md-1 col-lg-1">
                                <label class="form-label text-uppercase fw-bold text-muted"
                                    style="font-size: 10px; letter-spacing: 0.5px;">Show</label>
                                <select name="limit" class="form-select form-select-sm border-0 bg-light fw-bold"
                                    onchange="this.form.submit()">
                                    <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                                    <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25</option>
                                    <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                                    <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
                                </select>
                            </div>

                            <div
                                class="col-12 col-md-7 col-lg-7 d-flex align-items-center justify-content-start gap-2 pt-2 pt-md-0 flex-wrap">
                                <button type="button" class="btn btn-sm btn-warning text-white fw-bold px-3 shadow-sm" id="btnRemoveDuplicates"
                                    onclick="scanAndRemoveDuplicates()">
                                    <i class="bi bi-shield-slash me-1"></i> REMOVE DUPLICATES
                                </button>
                                <button type="button" onclick="setToday()"
                                    class="btn btn-sm btn-info text-white fw-bold px-3 shadow-sm">
                                    <i class="bi bi-calendar-day me-1"></i> TODAY
                                </button>
                                <button type="submit" class="btn btn-sm btn-primary px-3 shadow-sm fw-bold">
                                    <i class="bi bi-funnel me-1"></i> FILTER
                                </button>
                                <button type="button" onclick="exportExcel()"
                                    class="btn btn-sm btn-success px-3 shadow-sm fw-bold">
                                    <i class="bi bi-file-earmark-excel me-1"></i> EXCEL
                                </button>
                                <a href="leads.php" class="btn btn-sm btn-light border px-3 fw-bold shadow-sm">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> RESET
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase" style="font-size: 11px;">
                            <tr>
                                <th class="ps-4">Sr. No.</th>
                                <th class="text-center">Actions</th>
                                <th>Entry Date</th>
                                <th>Company & Person</th>
                                <th>Contact</th>
                                <th>Timeline</th>
                                <th>Status</th>
                                <th>Call Status</th>
                                <th>Meeting Status</th>
                                <th>Dup Status</th>
                                <th>Assigned To</th>
                                <th>Created By</th>
                                <th>Quotations</th>
                                <th class="text-center">Quotation</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sr_no = $offset + 1;
                            foreach ($leads as $lead):
                                $st = strtolower(trim($lead['status'] ?? 'pending'));
                                switch ($st) {
                                    case 'pending':
                                        $currentClass = 'bg-pending';
                                        break;
                                    case 'running':
                                        $currentClass = 'bg-running';
                                        break;
                                    case 'confirm':
                                    case 'completed':
                                        $currentClass = 'bg-completed';
                                        break;
                                    case 'dead':
                                        $currentClass = 'bg-dead';
                                        break;
                                    default:
                                        $currentClass = 'bg-pending';
                                        break;
                                }

                                $cst = strtolower(trim($lead['call_status'] ?? 'call not received'));
                                if (in_array($cst, ['call received', 'call_received', 'received call', 'received_call', 'received'])) {
                                    $cClass = 'bg-call-received';
                                } else {
                                    $cClass = 'bg-call-not-received';
                                }

                                $mst = strtolower(trim($lead['meeting_status'] ?? 'pending'));
                                switch ($mst) {
                                    case 'pending':
                                        $mClass = 'bg-meeting-pending';
                                        break;
                                    case 'scheduled':
                                        $mClass = 'bg-meeting-scheduled';
                                        break;
                                    case 'ongoing':
                                        $mClass = 'bg-meeting-ongoing';
                                        break;
                                    case 'completed':
                                        $mClass = 'bg-meeting-completed';
                                        break;
                                    case 'postponed':
                                        $mClass = 'bg-meeting-postponed';
                                        break;
                                    case 'cancelled':
                                        $mClass = 'bg-meeting-cancelled';
                                        break;
                                    case 'no show':
                                    case 'noshow':
                                        $mClass = 'bg-meeting-noshow';
                                        break;
                                    default:
                                        $mClass = 'bg-meeting-pending';
                                        break;
                                }
                                ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-muted small"><?= $sr_no++; ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button type="button"
                                                class="btn btn-sm btn-light border btn-action btn-quick-view"
                                                data-id="<?= $lead['id']; ?>"
                                                data-company="<?= htmlspecialchars($lead['company_name']); ?>"
                                                data-person="<?= htmlspecialchars($lead['person_name']); ?>"
                                                data-mobile="<?= $lead['mobile']; ?>"
                                                data-email="<?= $lead['email'] ?: 'N/A'; ?>"
                                                data-status="<?= $lead['status']; ?>"
                                                data-followup="<?= formatDate($lead['followup'], "d M, Y"); ?>"
                                                data-meeting="<?= formatDate($lead['meeting_datetime'], "d M, Y"); ?>"
                                                data-assigned="<?= htmlspecialchars($lead['assigned_user'] ?? 'N/A'); ?>"
                                                data-created="<?= date("d M, Y", strtotime($lead['created_at'])); ?>">
                                                <i class="bi bi-eye-fill text-info"></i>
                                            </button>
                                            <button type="button"
                                                class="btn btn-sm btn-light border btn-action btn-schedule-meeting"
                                                data-lead-id="<?= $lead['id']; ?>"
                                                data-company="<?= htmlspecialchars($lead['company_name']); ?>"
                                                data-person="<?= htmlspecialchars($lead['person_name']); ?>"
                                                data-mobile="<?= htmlspecialchars($lead['mobile']); ?>"
                                                data-email="<?= htmlspecialchars($lead['email'] ?: ''); ?>"
                                                title="Schedule Meeting">
                                                <i class="bi bi-calendar-plus text-danger"></i>
                                            </button>
                                            <a href="lead-edit.php?id=<?= $lead['id']; ?>"
                                                class="btn btn-sm btn-light border btn-action"><i
                                                    class="bi bi-pencil-fill text-success"></i></a>
                                            <?php if ($role !== 'sales'): ?>
                                                <button type="button"
                                                    class="btn btn-sm btn-light border btn-action btn-delete-single-lead"
                                                    data-id="<?= $lead['id']; ?>"
                                                    data-company="<?= htmlspecialchars($lead['company_name']); ?>"
                                                    title="Delete Lead">
                                                    <i class="bi bi-trash-fill text-danger"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="font-size: 11px;">
                                        <div class="fw-bold text-dark text-nowrap"><i
                                                class="bi bi-calendar-plus me-1 text-primary"></i><?= date("d M, Y", strtotime($lead['created_at'])); ?>
                                        </div>
                                        <div class="text-muted small mb-1"><i
                                                class="bi bi-clock me-1"></i><?= date("h:i A", strtotime($lead['created_at'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark small"><?= htmlspecialchars($lead['company_name']); ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 11px;"><i
                                                class="bi bi-person me-1 text-primary"></i><?= htmlspecialchars($lead['person_name']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small fw-bold"><i
                                                class="bi bi-telephone-fill text-primary me-2"></i><?= $lead['mobile']; ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 11px;"><i
                                                class="bi bi-envelope-at me-2 text-primary"></i><?= $lead['email'] ?: 'N/A'; ?>
                                        </div>
                                    </td>
                                    <td style="font-size: 11px;">
                                        <div class="text-nowrap"><i
                                                class="bi bi-calendar-check me-1 text-danger"></i><strong>F:</strong>
                                            <?= formatDate($lead['followup'], "d M, Y"); ?></div>
                                        <div class="text-nowrap"><i
                                                class="bi bi-clock-history me-1 text-success"></i><strong>M:</strong>
                                            <?= formatDate($lead['meeting_datetime'], "d M, Y"); ?></div>
                                    </td>
                                    <td>
                                        <select class="status-dropdown change-lead-status <?= $currentClass ?>"
                                            data-id="<?= $lead['id'] ?>">
                                            <option value="Pending" <?= $st == 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="Running" <?= $st == 'running' ? 'selected' : '' ?>>Running</option>
                                            <option value="Confirm" <?= ($st == 'confirm' || $st == 'completed') ? 'selected' : '' ?>>Confirm</option>
                                            <option value="Dead" <?= $st == 'dead' ? 'selected' : '' ?>>Dead</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="status-dropdown change-call-status <?= $cClass ?>"
                                            data-id="<?= $lead['id'] ?>">
                                            <option value="Call Not Received" <?= (!in_array($cst, ['call received', 'call_received', 'received call', 'received_call', 'received'])) ? 'selected' : '' ?>>Not Received</option>
                                            <option value="Call Received" <?= (in_array($cst, ['call received', 'call_received', 'received call', 'received_call', 'received'])) ? 'selected' : '' ?>>Received</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="status-dropdown change-meeting-status <?= $mClass ?>"
                                            data-id="<?= $lead['id'] ?>">
                                            <option value="Pending" <?= ($mst == 'pending' || empty($mst)) ? 'selected' : '' ?>>Pending</option>
                                            <option value="Scheduled" <?= $mst == 'scheduled' ? 'selected' : '' ?>>Scheduled
                                            </option>
                                            <option value="Ongoing" <?= $mst == 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
                                            <option value="Completed" <?= $mst == 'completed' ? 'selected' : '' ?>>Completed
                                            </option>
                                            <option value="Postponed" <?= $mst == 'postponed' ? 'selected' : '' ?>>Postponed
                                            </option>
                                            <option value="Cancelled" <?= $mst == 'cancelled' ? 'selected' : '' ?>>Cancelled
                                            </option>
                                        </select>
                                    </td>
                                    <td>
                                        <?php if (in_array((int) $lead['id'], $duplicate_ids)): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning px-2 py-1"
                                                style="font-size: 10px;" title="Duplicate lead detected">
                                                <i class="bi bi-exclamation-triangle me-1"></i>Duplicate
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success px-2 py-1"
                                                style="font-size: 10px;">
                                                <i class="bi bi-check-circle me-1"></i>Unique
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-success border fw-normal" style="font-size: 10px;">
                                            <i
                                                class="bi bi-person-check me-1 text-primary"></i><?= htmlspecialchars($lead['assigned_user'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-primary border fw-normal" style="font-size: 10px;">
                                            <i
                                                class="bi bi-person-plus me-1"></i><?= htmlspecialchars($lead['creator_name'] ?? 'System'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span
                                            class="badge rounded-pill <?php echo ($lead['quotation_count'] > 0) ? 'bg-primary' : 'bg-light text-muted border'; ?>"
                                            style="font-size: 11px;">
                                            <i
                                                class="bi bi-file-earmark-text me-1"></i><?php echo $lead['quotation_count']; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm shadow-sm">
                                            <a href="quotation-detail.php?id=<?= $lead['id']; ?>"
                                                class="btn btn-white border border-success text-success"><i
                                                    class="bi bi-magic"></i> Auto</a>
                                            <a href="quotation-create.php?id=<?= $lead['id']; ?>"
                                                class="btn btn-white border border-primary text-primary"><i
                                                    class="bi bi-pencil-square"></i> Manual</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="d-flex justify-content-center py-3 border-top">
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php
                                $queryParams = $_GET;
                                unset($queryParams['page']);
                                $qs = http_build_query($queryParams);
                                $qs = $qs ? $qs . '&' : '';
                                ?>
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="leads.php?<?= $qs ?>page=1">&laquo;&laquo; First</a>
                                </li>
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="leads.php?<?= $qs ?>page=<?= $page - 1 ?>">&laquo; Prev</a>
                                </li>
                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);
                                if ($start_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="leads.php?' . $qs . 'page=1">1</a></li>';
                                    if ($start_page > 2)
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                                for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="leads.php?<?= $qs ?>page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor;
                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1)
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    echo '<li class="page-item"><a class="page-link" href="leads.php?' . $qs . 'page=' . $total_pages . '">' . $total_pages . '</a></li>';
                                }
                                ?>
                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="leads.php?<?= $qs ?>page=<?= $page + 1 ?>">Next &raquo;</a>
                                </li>
                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="leads.php?<?= $qs ?>page=<?= $total_pages ?>">Last
                                        &raquo;&raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php include './footer.php'; ?>
    </main>

    <!-- Schedule Meeting Modal -->
    <div class="modal fade" id="addMeetingModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form id="addMeetingForm" method="POST" class="modal-content border-0 shadow" style="border-radius: 15px;">
                <div class="modal-header bg-danger text-white" style="border-radius: 15px 15px 0 0;">
                    <h6 class="modal-title fw-bold text-white"><i
                            class="bi bi-calendar-plus me-2 text-white"></i>Schedule Meeting</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="lead_id" id="m-lead-id">
                <div class="modal-body p-4">
                    <!-- Lead Details (Read-only) -->
                    <div class="bg-light p-3 rounded-4 mb-4">
                        <h6 class="fw-bold mb-3 text-muted text-uppercase" style="font-size:11px;">Lead Details
                            (Read-only)</h6>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:9px;">Company Name
                                </div>
                                <input type="text" id="m-company"
                                    class="form-control form-control-sm border-0 bg-white fw-bold" readonly>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:9px;">Person Name
                                </div>
                                <input type="text" id="m-person"
                                    class="form-control form-control-sm border-0 bg-white fw-bold" readonly>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:9px;">Mobile</div>
                                <input type="text" id="m-mobile"
                                    class="form-control form-control-sm border-0 bg-white fw-bold" readonly>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:9px;">Email</div>
                                <input type="text" id="m-email"
                                    class="form-control form-control-sm border-0 bg-white fw-bold" readonly>
                            </div>
                        </div>
                    </div>

                    <!-- Meeting Details -->
                    <h6 class="fw-bold mb-3 text-muted text-uppercase" style="font-size:11px;">Meeting Schedule</h6>
                    <div class="row g-3">
                        <div class="col-sm-12 col-md-6">
                            <label class="form-label small fw-bold">Meeting Title <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="meeting_title" class="form-control rounded-3"
                                placeholder="e.g. Project Discussion" required>
                        </div>
                        <div class="col-sm-12 col-md-6">
                            <label class="form-label small fw-bold">Meeting Type <span
                                    class="text-danger">*</span></label>
                            <select name="meeting_type" class="form-select rounded-3" required>
                                <option value="Online">Online</option>
                                <option value="Offline">Offline</option>
                                <option value="Video Call">Video Call</option>
                                <option value="Phone Call">Phone Call</option>
                                <option value="Client Visit">Client Visit</option>
                                <option value="Office Meeting">Office Meeting</option>
                            </select>
                        </div>
                        <div class="col-sm-12 col-md-6">
                            <label class="form-label small fw-bold">Start Date & Time <span
                                    class="text-danger">*</span></label>
                            <input type="datetime-local" name="meeting_start" class="form-control rounded-3" required>
                        </div>
                        <div class="col-sm-12 col-md-6">
                            <label class="form-label small fw-bold">End Date & Time <span
                                    class="text-danger">*</span></label>
                            <input type="datetime-local" name="meeting_end" class="form-control rounded-3" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Meeting Address (For Offline / Visits)</label>
                            <textarea name="meeting_address" class="form-control rounded-3" rows="2"
                                placeholder="Enter physical location or video link"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Meeting Description / Notes</label>
                            <textarea name="meeting_notes" class="form-control rounded-3" rows="2"
                                placeholder="Key topics to discuss..."></textarea>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Meeting Status <span
                                    class="text-danger">*</span></label>
                            <select name="meeting_status" class="form-select rounded-3" required>
                                <option value="Pending" selected>Pending</option>
                                <option value="Scheduled">Scheduled</option>
                                <option value="Ongoing">Ongoing</option>
                                <option value="Completed">Completed</option>
                                <option value="Postponed">Postponed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold">Assigned To <span
                                    class="text-danger">*</span></label>
                            <select name="assigned_to" class="form-select rounded-3" required>
                                <?php foreach ($usersList as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $u['id'] == $_SESSION['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['username']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 fw-bold">Save Meeting</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="quickViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow" style="border-radius: 15px;">
                <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                    <h6 class="modal-title fw-bold text-white" id="quickViewModalLabel" style="color:#fff !important;">
                        <i class="bi bi-eye-fill me-2"></i>Lead Details
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="qv-loading" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="text-muted mt-2 small">Loading lead details...</p>
                    </div>
                    <div id="qv-content" style="display:none;">
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <div class="rounded-4 bg-primary text-white fw-bold fs-4 me-3 d-flex align-items-center justify-content-center"
                                style="width:55px; height:55px;" id="qv-avatar"></div>
                            <div>
                                <h5 class="fw-bold mb-1" id="qv-company"></h5>
                                <span class="badge rounded-pill px-3 py-1" id="qv-status"></span>
                                <small class="text-muted ms-2" id="qv-created"></small>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;">Person Name
                                </div>
                                <div class="fw-bold"><i class="bi bi-person me-1 text-primary"></i><span
                                        id="qv-person"></span></div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;">Mobile
                                </div>
                                <div class="fw-bold"><i class="bi bi-telephone me-1 text-success"></i><span
                                        id="qv-mobile"></span></div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;">Email</div>
                                <div class="fw-bold"><i class="bi bi-envelope me-1 text-info"></i><span
                                        id="qv-email"></span></div>
                            </div>
                        </div>
                        <div id="qv-notes-section" class="mt-3 pt-3 border-top" style="display:none;">
                            <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;"><i
                                    class="bi bi-journal-text me-1"></i>Notes</div>
                            <p class="mb-0 mt-1 small text-dark" id="qv-notes"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <a href="#" id="qv-edit" class="btn btn-sm btn-primary rounded-pill px-3"><i
                            class="bi bi-pencil-square me-1"></i>Edit Lead</a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function () {
            // Quick View Logic
            $('.btn-quick-view').on('click', function () {
                var btn = $(this);
                var leadId = btn.data('id');
                var companyName = btn.data('company');
                var personName = btn.data('person');

                $('#quickViewModalLabel').html('<i class="bi bi-eye-fill me-2"></i>' + companyName + ' (' + personName + ')');
                $('#qv-avatar').text(companyName.charAt(0).toUpperCase());
                $('#qv-company').text(companyName);
                $('#qv-person').text(personName);
                $('#qv-mobile').text(btn.data('mobile'));
                $('#qv-email').text(btn.data('email'));
                $('#qv-status').text(btn.data('status'));
                $('#qv-created').html('<i class="bi bi-calendar-event me-1"></i>' + btn.data('created'));
                $('#qv-edit').attr('href', 'lead-edit.php?id=' + leadId);

                var statusLower = (btn.data('status') || 'pending').toLowerCase();
                var statusClass = 'bg-secondary text-white';
                if (statusLower === 'pending') statusClass = 'bg-warning text-dark';
                else if (statusLower === 'running') statusClass = 'bg-info text-white';
                else if (statusLower === 'confirm' || statusLower === 'completed') statusClass = 'bg-success text-white';
                else if (statusLower === 'dead') statusClass = 'bg-danger text-white';
                $('#qv-status').attr('class', 'badge rounded-pill px-3 py-1 ' + statusClass);

                $('#qv-loading').hide();
                $('#qv-content').show();

                var modal = new bootstrap.Modal(document.getElementById('quickViewModal'));
                modal.show();

                $.getJSON('lead-get-details.php?id=' + leadId, function (data) {
                    if (data.error) return;
                    if (data.note && data.note !== 'N/A') {
                        $('#qv-notes').html(data.note.replace(/\n/g, '<br>'));
                        $('#qv-notes-section').show();
                    }
                });
            });

            $('.change-lead-status').on('change', function () {
                var select = $(this);
                $.post('update-lead-status.php', {
                    id: select.data('id'),
                    status: select.val()
                }, function (res) {
                    if (res.trim() === "success") {
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Updated',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Error', res, 'error');
                    }
                });
            });

            $('.change-call-status').on('change', function () {
                var select = $(this);
                $.post('update-lead-status.php', {
                    id: select.data('id'),
                    call_status: select.val()
                }, function (res) {
                    if (res.trim() === "success") {
                        Swal.fire({
                            icon: 'success',
                            title: 'Call Status Updated',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Error', res, 'error');
                    }
                });
            });

            $('.change-meeting-status').on('change', function () {
                var select = $(this);
                $.post('update-lead-status.php', {
                    id: select.data('id'),
                    meeting_status: select.val()
                }, function (res) {
                    if (res.trim() === "success") {
                        Swal.fire({
                            icon: 'success',
                            title: 'Meeting Status Updated',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Error', res, 'error');
                    }
                });
            });
            // Schedule Meeting Modal Logic
            $('.btn-schedule-meeting').on('click', function () {
                var btn = $(this);
                $('#m-lead-id').val(btn.data('lead-id'));
                $('#m-company').val(btn.data('company'));
                $('#m-person').val(btn.data('person'));
                $('#m-mobile').val(btn.data('mobile'));
                $('#m-email').val(btn.data('email') || 'N/A');

                // Clear previous custom inputs in the form
                $('#addMeetingForm')[0].reset();
                $('#m-lead-id').val(btn.data('lead-id'));
                $('#m-company').val(btn.data('company'));
                $('#m-person').val(btn.data('person'));
                $('#m-mobile').val(btn.data('mobile'));
                $('#m-email').val(btn.data('email') || 'N/A');

                var modal = new bootstrap.Modal(document.getElementById('addMeetingModal'));
                modal.show();
            });

            $('#addMeetingForm').on('submit', function (e) {
                e.preventDefault();
                var form = $(this);

                // Simple validation
                var startVal = form.find('input[name="meeting_start"]').val();
                var endVal = form.find('input[name="meeting_end"]').val();

                if (new Date(endVal) < new Date(startVal)) {
                    Swal.fire('Validation Error', 'End date/time cannot be earlier than start date/time.', 'error');
                    return;
                }

                $.ajax({
                    url: 'meeting-ajax.php',
                    type: 'POST',
                    data: form.serialize(),
                    success: function (res) {
                        if (res.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                var mEl = document.getElementById('addMeetingModal');
                                var inst = bootstrap.Modal.getInstance(mEl);
                                if (inst) inst.hide();
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    },
                    error: function () {
                        Swal.fire('Error', 'Network or server error occurred.', 'error');
                    }
                });
            });

            // Single Lead Delete with SweetAlert2
            $(document).on('click', '.btn-delete-single-lead', function () {
                var leadId = $(this).data('id');
                var companyName = $(this).data('company') || 'this lead';

                Swal.fire({
                    title: 'Delete Lead?',
                    html: 'Are you sure you want to delete <b>' + companyName + '</b>?<br>This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="bi bi-trash me-1"></i> Yes, Delete',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Deleting Lead...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        $.post('lead-delete.php', {
                            lead_id: leadId,
                            csrf_token: '<?= generateCsrfToken(); ?>',
                            ajax: 1
                        }, function (res) {
                            if (res.status === 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Lead Deleted',
                                    text: res.message || 'Lead has been deleted successfully.',
                                    confirmButtonColor: '#28c76f',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire('Error', res.message || 'Failed to delete lead.', 'error');
                            }
                        }, 'json').fail(function () {
                            Swal.fire('Error', 'Server error while deleting lead.', 'error');
                        });
                    }
                });
            });

        });

        function setToday() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('date_from').value = today;
            document.getElementById('date_to').value = today;
            document.getElementById('filterForm').submit();
        }

        function exportExcel() {
            const form = document.getElementById('filterForm');
            const params = new URLSearchParams(new FormData(form)).toString();
            window.location.href = 'leads-export.php?' + params;
        }
    </script>
</body>

</html>