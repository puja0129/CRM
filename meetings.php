<?php
// meetings.php
// Meetings Directory and Management Panel.

require_once 'config.php';
require_once 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) {
    die("Access denied.");
}

$user_id = $_SESSION['id'];
$search_q = isset($_GET['search_q']) ? trim($_GET['search_q']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$assigned_filter = isset($_GET['assigned_user']) ? $_GET['assigned_user'] : '';
$type_filter = isset($_GET['meeting_type']) ? $_GET['meeting_type'] : '';

// Handle pagination
$limit = isset($_GET['limit']) && in_array((int)$_GET['limit'], [10, 25, 50, 100]) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Fetch users for dropdown filter and assigned to fields
if ($role === 'admin' || $role === 'manager') {
    $usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username ASC");
} else {
    $usersStmt = $pdo->query("SELECT id, username FROM users WHERE id = " . (int)$user_id);
}
$usersList = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

// Build SQL Query
$where = " WHERE 1=1";
$params = [];

// Role restrictions
if ($role === 'sales') {
    $where .= " AND (m.assigned_to = ? OR m.created_by = ?)";
    $params[] = $user_id;
    $params[] = $user_id;
} elseif (!empty($assigned_filter)) {
    $where .= " AND m.assigned_to = ?";
    $params[] = $assigned_filter;
}

// Search filter (company, person, title, mobile)
if (!empty($search_q)) {
    $where .= " AND (l.company_name LIKE ? OR l.person_name LIKE ? OR m.meeting_title LIKE ? OR l.mobile LIKE ?)";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
    $params[] = "%$search_q%";
}

// Type filter
if (!empty($type_filter)) {
    $where .= " AND m.meeting_type = ?";
    $params[] = $type_filter;
}

// Time filter (Today, Tomorrow, This Week, Completed, Cancelled)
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
    $where .= " AND m.meeting_status = 'Completed'";
} elseif ($filter === 'cancelled') {
    $where .= " AND m.meeting_status = 'Cancelled'";
} elseif ($filter === 'ongoing') {
    $where .= " AND (m.meeting_status = 'Ongoing' OR (NOW() BETWEEN m.meeting_start AND m.meeting_end))";
} elseif ($filter === 'upcoming') {
    $where .= " AND m.meeting_start > NOW() AND m.meeting_status NOT IN ('Completed', 'Cancelled', 'No Show')";
}

// Total rows count
$count_query = "SELECT COUNT(*) FROM meetings m 
                LEFT JOIN leads l ON m.lead_id = l.id" . $where;
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Fetch data
$query = "SELECT m.*, l.company_name, l.person_name, l.mobile, l.email, 
                 u1.username AS assigned_user_name, 
                 u2.username AS creator_name
          FROM meetings m
          LEFT JOIN leads l ON m.lead_id = l.id
          LEFT JOIN users u1 ON m.assigned_to = u1.id
          LEFT JOIN users u2 ON m.created_by = u2.id
          $where
          ORDER BY m.meeting_start DESC
          LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$meetings = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getStatusBadgeClass($status) {
    $st = strtolower(str_replace(' ', '', $status));
    $map = [
        'pending'   => 'ss-pending',
        'scheduled' => 'ss-scheduled',
        'ongoing'   => 'ss-ongoing',
        'completed' => 'ss-completed',
        'postponed' => 'ss-postponed',
        'cancelled' => 'ss-cancelled',
    ];
    return $map[$st] ?? 'ss-pending';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meeting Directory | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .meeting-card {
            border: 1px solid #f1f5f9;
            border-radius: 15px;
            background: #fff;
            padding: 1.25rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .meeting-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
        }
        .status-select {
            padding: 4px 12px;
            font-size: 0.82rem;
            border-radius: 50px;
            font-weight: 700;
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            text-align: center;
            transition: all 0.2s ease;
            outline: none;
        }
        /* Soft transparent background with colored border and colored text */
        .status-select.ss-pending   { background: #fffbeb !important; border: 1px solid #f59e0b !important; color: #d97706 !important; }
        .status-select.ss-scheduled { background: #eff6ff !important; border: 1px solid #3b82f6 !important; color: #2563eb !important; }
        .status-select.ss-ongoing   { background: #f0f9ff !important; border: 1px solid #0ea5e9 !important; color: #0284c7 !important; }
        .status-select.ss-completed { background: #f0fdf4 !important; border: 1px solid #22c55e !important; color: #16a34a !important; }
        .status-select.ss-postponed { background: #fefce8 !important; border: 1px solid #eab308 !important; color: #ca8a04 !important; }
        .status-select.ss-cancelled { background: #fef2f2 !important; border: 1px solid #ef4444 !important; color: #dc2626 !important; }
        .status-select.ss-default   { background: #fffbeb !important; border: 1px solid #f59e0b !important; color: #d97706 !important; }
        .status-select option {
            background: #fff;
            color: #1e293b;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
                <h5 class="fw-bold mb-0"><i class="bi bi-calendar-event me-2 text-danger"></i>Meeting Directory</h5>
                <a href="meeting-calendar.php" class="btn btn-primary px-4 fw-bold shadow-sm btn-sm"><i class="bi bi-calendar3 me-1"></i> CALENDAR VIEW</a>
            </div>

            <!-- Filter & Search Bar -->
            <div class="card shadow-sm border-0 rounded-4 mb-4">
                <div class="card-body p-3">
                    <form method="GET" action="meetings.php" id="filterForm" class="row g-2 align-items-end">
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-bold text-muted text-uppercase">Search</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search_q" class="form-control border-0 bg-light" placeholder="Company, person, title..." value="<?= htmlspecialchars($search_q) ?>">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                            </div>
                        </div>

                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold text-muted text-uppercase">Schedule</label>
                            <select name="filter" class="form-select form-select-sm border-0 bg-light" onchange="this.form.submit()">
                                <option value="">All Dates</option>
                                <option value="today" <?= $filter === 'today' ? 'selected' : '' ?>>Today</option>
                                <option value="tomorrow" <?= $filter === 'tomorrow' ? 'selected' : '' ?>>Tomorrow</option>
                                <option value="this_week" <?= $filter === 'this_week' ? 'selected' : '' ?>>This Week</option>
                                <option value="ongoing" <?= $filter === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
                                <option value="upcoming" <?= $filter === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                                <option value="completed" <?= $filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="cancelled" <?= $filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold text-muted text-uppercase">Assigned To</label>
                            <select name="assigned_user" class="form-select form-select-sm border-0 bg-light" onchange="this.form.submit()">
                                <option value="">All Users</option>
                                <?php foreach ($usersList as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $assigned_filter == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-bold text-muted text-uppercase">Meeting Type</label>
                            <select name="meeting_type" class="form-select form-select-sm border-0 bg-light" onchange="this.form.submit()">
                                <option value="">All Types</option>
                                <option value="Online" <?= $type_filter === 'Online' ? 'selected' : '' ?>>Online</option>
                                <option value="Offline" <?= $type_filter === 'Offline' ? 'selected' : '' ?>>Offline</option>
                                <option value="Video Call" <?= $type_filter === 'Video Call' ? 'selected' : '' ?>>Video Call</option>
                                <option value="Phone Call" <?= $type_filter === 'Phone Call' ? 'selected' : '' ?>>Phone Call</option>
                                <option value="Client Visit" <?= $type_filter === 'Client Visit' ? 'selected' : '' ?>>Client Visit</option>
                                <option value="Office Meeting" <?= $type_filter === 'Office Meeting' ? 'selected' : '' ?>>Office Meeting</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-3 d-flex gap-1 justify-content-end align-items-center">
                            <select name="limit" class="form-select form-select-sm border-0 bg-light" style="width: auto;" onchange="this.form.submit()">
                                <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10 / page</option>
                                <option value="25" <?= $limit == 25 ? 'selected' : '' ?>>25 / page</option>
                                <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50 / page</option>
                            </select>
                            <button type="button" onclick="exportMeetingsExcel()" class="btn btn-sm btn-success px-3 fw-bold shadow-sm" title="Export Meetings to Excel">
                                <i class="bi bi-file-earmark-excel me-1"></i> EXCEL
                            </button>
                            <a href="meetings.php" class="btn btn-sm btn-light border px-3 fw-bold shadow-sm">RESET</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- List Section -->
            <div class="card shadow-sm border-0 rounded-4 overflow-hidden mb-4">
                <!-- Desktop Table View -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase" style="font-size: 11px;">
                            <tr>
                                <th class="ps-4">Sr. No.</th>
                                <th class="text-center">Actions</th>
                                <th>Company & Person</th>
                                <th>Meeting Title</th>
                                <th>Type</th>
                                <th>Schedule</th>
                                <th class="text-center">Status</th>
                                <th>Assigned To</th>
                                <th>Meeting Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($meetings)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">No meetings found matching the filters.</td>
                                </tr>
                            <?php else: ?>
                                <?php 
                                $sr_no = $offset + 1;
                                foreach ($meetings as $m): 
                                ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-muted small"><?= $sr_no++; ?></td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <button class="btn btn-sm btn-light border btn-view-meeting" data-meeting='<?= json_encode($m, JSON_HEX_APOS|JSON_HEX_QUOT) ?>' title="View Info"><i class="bi bi-eye text-info"></i></button>
                                                <button class="btn btn-sm btn-light border btn-edit-meeting" data-meeting='<?= json_encode($m, JSON_HEX_APOS|JSON_HEX_QUOT) ?>' title="Edit"><i class="bi bi-pencil text-success"></i></button>
                                                <button class="btn btn-sm btn-light border" onclick="deleteMeeting(<?= $m['id'] ?>)" title="Delete"><i class="bi bi-trash text-danger"></i></button>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark small"><?= htmlspecialchars($m['company_name']) ?></div>
                                            <div class="text-muted small"><i class="bi bi-person me-1"></i><?= htmlspecialchars($m['person_name']) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold small"><?= htmlspecialchars($m['meeting_title']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($m['meeting_type']) ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-bold small text-nowrap"><i class="bi bi-calendar me-1"></i><?= date('d M, Y', strtotime($m['meeting_start'])) ?></div>
                                            <div class="text-muted small text-nowrap"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($m['meeting_start'])) ?> - <?= date('h:i A', strtotime($m['meeting_end'])) ?></div>
                                        </td>
                                        <td class="text-center">
                                            <select class="status-select change-status-select <?= getStatusBadgeClass($m['meeting_status']) ?>" data-id="<?= $m['id'] ?>">
                                                <option value="Pending" <?= $m['meeting_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="Scheduled" <?= $m['meeting_status'] === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                                <option value="Ongoing" <?= $m['meeting_status'] === 'Ongoing' ? 'selected' : '' ?>>Ongoing</option>
                                                <option value="Completed" <?= $m['meeting_status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                <option value="Postponed" <?= $m['meeting_status'] === 'Postponed' ? 'selected' : '' ?>>Postponed</option>
                                                <option value="Cancelled" <?= $m['meeting_status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                        </td>
                                        <td class="small">
                                            <i class="bi bi-person-check me-1 text-primary"></i><?= htmlspecialchars($m['assigned_user_name'] ?: 'N/A') ?>
                                        </td>
                                        <td>
                                            <div class="small text-muted text-wrap" style="max-width: 220px; font-size: 11px;">
                                                <?= htmlspecialchars($m['meeting_notes'] ?: 'N/A') ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Cards View -->
                <div class="d-md-none p-3">
                    <?php if (empty($meetings)): ?>
                        <div class="text-center py-4 text-muted small">No meetings found.</div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($meetings as $m): ?>
                                <div class="col-12">
                                    <div class="meeting-card">
                                        <div class="d-flex justify-content-between align-items-start mb-3 pb-2 border-bottom">
                                            <div>
                                                <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($m['company_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($m['person_name']) ?></small>
                                            </div>
                                            <span class="badge bg-light text-dark border"><?= htmlspecialchars($m['meeting_type']) ?></span>
                                        </div>
                                        <div class="mb-3">
                                            <h6 class="fw-bold small mb-1"><?= htmlspecialchars($m['meeting_title']) ?></h6>
                                            <div class="small mb-1"><i class="bi bi-calendar me-2 text-primary"></i><?= date('d M, Y', strtotime($m['meeting_start'])) ?></div>
                                            <div class="small"><i class="bi bi-clock me-2 text-primary"></i><?= date('h:i A', strtotime($m['meeting_start'])) ?> - <?= date('h:i A', strtotime($m['meeting_end'])) ?></div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div class="small text-muted"><i class="bi bi-person me-1"></i><?= htmlspecialchars($m['assigned_user_name'] ?: 'N/A') ?></div>
                                            <select class="status-select change-status-select <?= getStatusBadgeClass($m['meeting_status']) ?>" data-id="<?= $m['id'] ?>">
                                                <option value="Scheduled" <?= $m['meeting_status'] === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                                <option value="Ongoing" <?= $m['meeting_status'] === 'Ongoing' ? 'selected' : '' ?>>Ongoing</option>
                                                <option value="Completed" <?= $m['meeting_status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                <option value="Postponed" <?= $m['meeting_status'] === 'Postponed' ? 'selected' : '' ?>>Postponed</option>
                                                <option value="Cancelled" <?= $m['meeting_status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                        </div>
                                        <div class="d-flex gap-1 justify-content-end">
                                            <button class="btn btn-xs btn-outline-info btn-view-meeting" data-meeting='<?= json_encode($m, JSON_HEX_APOS|JSON_HEX_QUOT) ?>'><i class="bi bi-eye"></i> View</button>
                                            <button class="btn btn-xs btn-outline-success btn-edit-meeting" data-meeting='<?= json_encode($m, JSON_HEX_APOS|JSON_HEX_QUOT) ?>'><i class="bi bi-pencil"></i> Edit</button>
                                            <button class="btn btn-xs btn-outline-danger" onclick="deleteMeeting(<?= $m['id'] ?>)"><i class="bi bi-trash"></i> Delete</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="d-flex justify-content-center py-3 border-top bg-light">
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php
                                $queryParams = $_GET;
                                unset($queryParams['page']);
                                $qs = http_build_query($queryParams);
                                $qs = $qs ? $qs . '&' : '';
                                ?>
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="meetings.php?<?= $qs ?>page=1">&laquo;</a>
                                </li>
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="meetings.php?<?= $qs ?>page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="meetings.php?<?= $qs ?>page=<?= $total_pages ?>">&raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>

        </div>
        <?php include 'footer.php'; ?>
    </main>

    <!-- VIEW MEETING MODAL -->
    <div class="modal fade" id="viewMeetingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 15px;">
                <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                    <h6 class="modal-title fw-bold text-white"><i class="bi bi-eye-fill me-2"></i>Meeting Details</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                        <div class="rounded-4 bg-primary text-white fw-bold fs-4 me-3 d-flex align-items-center justify-content-center" style="width:50px; height:50px;" id="v-avatar">M</div>
                        <div>
                            <h5 class="fw-bold mb-1" id="v-title"></h5>
                            <span class="badge rounded-pill px-3 py-1" id="v-status-badge"></span>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Company</div>
                            <div class="fw-bold" id="v-company"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Person</div>
                            <div class="fw-bold" id="v-person"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Mobile</div>
                            <div class="fw-bold" id="v-mobile"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Email</div>
                            <div class="fw-bold" id="v-email"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Start Time</div>
                            <div class="fw-bold text-primary" id="v-start"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">End Time</div>
                            <div class="fw-bold text-primary" id="v-end"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Meeting Type</div>
                            <div class="fw-bold" id="v-type"></div>
                        </div>
                        <div class="col-sm-6">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Assigned Staff</div>
                            <div class="fw-bold" id="v-assigned"></div>
                        </div>
                        <div class="col-12" id="v-address-sec">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Meeting Location/Link</div>
                            <p class="mb-0 small text-dark fw-semibold" id="v-address"></p>
                        </div>
                        <div class="col-12" id="v-notes-sec">
                            <div class="info-label text-muted small fw-bold text-uppercase" style="font-size:10px;">Description/Notes</div>
                            <p class="mb-0 small text-dark fw-semibold" id="v-notes"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- EDIT MEETING MODAL -->
    <div class="modal fade" id="editMeetingModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form id="editMeetingForm" method="POST" class="modal-content border-0 shadow" style="border-radius: 15px;">
                <div class="modal-header bg-success text-white" style="border-radius: 15px 15px 0 0;">
                    <h6 class="modal-title fw-bold text-white"><i class="bi bi-pencil-square me-2"></i>Edit Meeting Schedule</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="meeting_id" id="e-meeting-id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold">Meeting Title <span class="text-danger">*</span></label>
                                <input type="text" name="meeting_title" id="e-title" class="form-control rounded-3" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Type <span class="text-danger">*</span></label>
                                <select name="meeting_type" id="e-type" class="form-select rounded-3" required>
                                    <option value="Online">Online</option>
                                    <option value="Offline">Offline</option>
                                    <option value="Video Call">Video Call</option>
                                    <option value="Phone Call">Phone Call</option>
                                    <option value="Client Visit">Client Visit</option>
                                    <option value="Office Meeting">Office Meeting</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Status <span class="text-danger">*</span></label>
                                <select name="meeting_status" id="e-status" class="form-select rounded-3" required>
                                    <option value="Pending">Pending</option>
                                    <option value="Scheduled">Scheduled</option>
                                    <option value="Ongoing">Ongoing</option>
                                    <option value="Completed">Completed</option>
                                    <option value="Postponed">Postponed</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">Start Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="meeting_start" id="e-start" class="form-control rounded-3" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold">End Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="meeting_end" id="e-end" class="form-control rounded-3" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Assigned Staff <span class="text-danger">*</span></label>
                                <select name="assigned_to" id="e-assigned" class="form-select rounded-3" required>
                                    <?php foreach ($usersList as $u): ?>
                                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Meeting Location/Link</label>
                                <textarea name="meeting_address" id="e-address" class="form-control rounded-3" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Description/Notes</label>
                                <textarea name="meeting_notes" id="e-notes" class="form-control rounded-3" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-4 fw-bold">Save Changes</button>
                    </div>
                </form>
        </div>
    </div>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // View Meeting Click
            $('.btn-view-meeting').on('click', function() {
                var m = $(this).data('meeting');
                $('#v-title').text(m.meeting_title);
                $('#v-company').text(m.company_name);
                $('#v-person').text(m.person_name);
                $('#v-mobile').text(m.mobile);
                $('#v-email').text(m.email || 'N/A');
                $('#v-start').text(m.meeting_start);
                $('#v-end').text(m.meeting_end);
                $('#v-type').text(m.meeting_type);
                $('#v-assigned').text(m.assigned_user_name || 'N/A');
                $('#v-status-badge').text(m.meeting_status).attr('class', 'badge rounded-pill px-3 py-1 ' + getBadgeStyleClass(m.meeting_status));

                if(m.meeting_address) {
                    $('#v-address').html(m.meeting_address.replace(/\n/g, '<br>'));
                    $('#v-address-sec').show();
                } else {
                    $('#v-address-sec').hide();
                }

                if(m.meeting_notes) {
                    $('#v-notes').html(m.meeting_notes.replace(/\n/g, '<br>'));
                    $('#v-notes-sec').show();
                } else {
                    $('#v-notes-sec').hide();
                }

                var modal = new bootstrap.Modal(document.getElementById('viewMeetingModal'));
                modal.show();
            });

            // Edit Meeting Click
            $('.btn-edit-meeting').on('click', function() {
                var m = $(this).data('meeting');
                $('#e-meeting-id').val(m.id);
                $('#e-title').val(m.meeting_title);
                $('#e-type').val(m.meeting_type);
                $('#e-status').val(m.meeting_status);
                var startFormatted = m.meeting_start.replace(' ', 'T').substring(0, 16);
                var endFormatted   = m.meeting_end.replace(' ', 'T').substring(0, 16);
                $('#e-start').val(startFormatted);
                $('#e-end').val(endFormatted);
                $('#e-assigned').val(m.assigned_to);
                $('#e-address').val(m.meeting_address);
                $('#e-notes').val(m.meeting_notes);
                var modal = new bootstrap.Modal(document.getElementById('editMeetingModal'));
                modal.show();
            });

            // Form Submit for Update
            $('#editMeetingForm').on('submit', function(e) {
                e.preventDefault();
                var form = $(this);
                var startVal = form.find('input[name="meeting_start"]').val();
                var endVal   = form.find('input[name="meeting_end"]').val();
                if (new Date(endVal) < new Date(startVal)) {
                    Swal.fire('Validation Error', 'End date/time cannot be earlier than start date/time.', 'error');
                    return;
                }
                $.ajax({
                    url: 'meeting-ajax.php',
                    type: 'POST',
                    data: form.serialize(),
                    success: function(res) {
                        if (res.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'Updated', text: res.message, timer: 1500, showConfirmButton: false })
                                .then(() => {
                                    bootstrap.Modal.getInstance(document.getElementById('editMeetingModal')).hide();
                                    location.reload();
                                });
                        } else {
                            Swal.fire('Error', res.message, 'error');
                        }
                    },
                    error: function() { Swal.fire('Error', 'Server error occurred.', 'error'); }
                });
            });

            // Inline status dropdown change
            $('.change-status-select').on('change', function() {
                var select = $(this);
                var id     = select.data('id');
                var status = select.val();
                updateMeetingStatus(id, status, function(res) {
                    if (res.status === 'success') {
                        colorizeSelect(select[0]);
                        Swal.fire({
                            icon: 'success', title: 'Status Updated',
                            text: 'Changed to ' + status,
                            toast: true, position: 'top-end',
                            showConfirmButton: false, timer: 2000
                        });
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                });
            });

            // Colorize all selects on page load
            document.querySelectorAll('.status-select').forEach(colorizeSelect);
        });


        // Delete Meeting handler — native confirm(), then fires immediately
        function deleteMeeting(id) {
            if (!confirm('Are you sure you want to delete this meeting?')) return;

            const btn = document.querySelector(`button[onclick="deleteMeeting(${id})"]`);
            const row = btn ? btn.closest('tr') : null;

            $.ajax({
                url: 'meeting-ajax.php',
                type: 'POST',
                data: {
                    action: 'delete',
                    meeting_id: id,
                    csrf_token: '<?= generateCsrfToken() ?>'
                },
                success: function(res) {
                    if (res.status === 'success') {
                        // Remove the row from DOM immediately
                        if (row) {
                            row.style.transition = 'opacity 0.3s ease';
                            row.style.opacity = '0';
                            setTimeout(function() { row.remove(); }, 300);
                        }
                        Swal.fire({
                            icon: 'success',
                            title: 'Meeting Deleted',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2500,
                            timerProgressBar: true
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Delete Failed',
                            text: res.message,
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 4000
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Server or network error. Please try again.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 4000
                    });
                }
            });
        }

        // Common status update AJAX trigger
        function updateMeetingStatus(id, status, callback) {
            $.ajax({
                url: 'meeting-ajax.php',
                type: 'POST',
                data: {
                    action: 'update-status',
                    meeting_id: id,
                    meeting_status: status,
                    csrf_token: '<?= generateCsrfToken() ?>'
                },
                success: callback,
                error: function() {
                    Swal.fire('Error', 'Failed to submit status update.', 'error');
                }
            });
        }

        function colorizeSelect(el) {
            var st = (el.value || '').toLowerCase().replace(/\s/g, '');
            var map = {
                'pending':   'ss-pending',
                'scheduled': 'ss-scheduled',
                'ongoing':   'ss-ongoing',
                'completed': 'ss-completed',
                'postponed': 'ss-postponed',
                'cancelled': 'ss-cancelled'
            };
            el.className = el.className.replace(/\bss-\S+/g, '').trim();
            el.classList.add(map[st] || 'ss-pending');
        }

        function getBadgeStyleClass(status) {
            var st = status.toLowerCase();
            if (st === 'pending')   return 'border-warning text-warning';
            if (st === 'scheduled') return 'border-primary text-primary';
            if (st === 'ongoing')   return 'border-info text-info';
            if (st === 'completed') return 'border-success text-success';
            if (st === 'postponed') return 'border-warning text-warning';
            if (st === 'cancelled') return 'border-danger text-danger';
            return 'border-warning text-warning';
        }

        function exportMeetingsExcel() {
            const form = document.getElementById('filterForm');
            const params = new URLSearchParams(new FormData(form)).toString();
            window.location.href = 'meetings-export.php?' + params;
        }
    </script>
</body>
</html>
