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
$search_mobile = isset($_GET['search_mobile']) ? trim($_GET['search_mobile']) : '';

$today_date = date('Y-m-d');
$date_from  = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to    = isset($_GET['date_to']) ? $_GET['date_to'] : '';

$assigned_filter = isset($_GET['assigned_user']) ? $_GET['assigned_user'] : '';

if ($role === 'admin') {
    $usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username ASC");
} else {
    $usersStmt = $pdo->query("SELECT id, username FROM users WHERE id = " . (int)$user_id);
}
$usersList = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

function formatDate($date, $format = "d-M-Y h:i A")
{
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') return 'N/A';
    return date($format, strtotime($date));
}

$where = " WHERE 1=1";
$params = [];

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

if ($date_from) {
    $where .= " AND DATE(leads.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $where .= " AND DATE(leads.created_at) <= ?";
    $params[] = $date_to;
}

$count_query = "SELECT COUNT(*) FROM leads" . $where;
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query = "SELECT leads.*, u1.username AS assigned_user, u2.username AS creator_name 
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
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root {
            --sidebar-width: 260px;
            --footer-height: 60px;
            --crm-bg: #f4f7fe;
            --text-main: #2b3674;
        }

        body {
            background-color: var(--crm-bg);
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            margin: 0;
        }

        .nxl-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-bottom: var(--footer-height) !important;
        }

        .nxl-content {
            flex: 1 0 auto;
        }

        .footer {
            position: fixed;
            bottom: 0;
            right: 0;
            width: calc(100% - var(--sidebar-width));
            height: var(--footer-height);
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            transition: all 0.3s ease-in-out;
        }

        @media (max-width: 991px) {
            .nxl-container {
                margin-left: 0 !important;
            }

            .footer {
                left: 0 !important;
            }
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
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Leads Directory</h5>
                <a href="lead-add.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Lead</a>
            </div>

            <div class="search-card shadow-sm mb-4">
                <div class="card-body p-3">
                    <form method="GET" action="leads.php" id="filterForm" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted text-uppercase">Search</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search_company" class="form-control" placeholder="Company/Phone..." value="<?= htmlspecialchars($search_company) ?>">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                            </div>
                        </div>

                        <div class="col-md-1">
                            <label class="form-label small fw-bold text-muted text-uppercase">Status</label>
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All</option>
                                <option value="Pending" <?= $status_filter == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="Running" <?= $status_filter == 'Running' ? 'selected' : '' ?>>Running</option>
                                <option value="Confirm" <?= $status_filter == 'Confirm' ? 'selected' : '' ?>>Confirm</option>
                                <option value="Dead" <?= $status_filter == 'Dead' ? 'selected' : '' ?>>Dead</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted text-uppercase">From</label>
                            <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($date_from) ?>" onchange="this.form.submit()">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted text-uppercase">To</label>
                            <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($date_to) ?>" onchange="this.form.submit()">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted text-uppercase">Assigned To</label>
                            <select name="assigned_user" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All Users</option>
                                <?php foreach ($usersList as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $assigned_filter == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-2 d-flex gap-1">
                            <button type="button" onclick="setToday()" class="btn btn-sm btn-info text-white flex-grow-1">Today</button>
                            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i></button>
                            <button type="button" onclick="exportExcel()" class="btn btn-sm btn-success px-2" title="Export to Excel">
                                <i class="bi bi-file-earmark-excel"></i>
                            </button>
                            <a href="leads.php" class="btn btn-sm btn-light border px-2">Reset</a>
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
                                <th>Assigned To</th>
                                <th>Created By</th>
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
                                        $currentClass = 'bg-light';
                                        break;
                                }
                            ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-muted small"><?= $sr_no++; ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <button type="button" class="btn btn-sm btn-light border btn-action btn-quick-view"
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
                                            <a href="lead-edit.php?id=<?= $lead['id']; ?>" class="btn btn-sm btn-light border btn-action"><i class="bi bi-pencil-fill text-success"></i></a>
                                            <form action="lead-delete.php" method="post" class="m-0" onsubmit="return confirm('Delete?');">
                                                <input type="hidden" name="lead_id" value="<?= $lead['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light border btn-action"><i class="bi bi-trash-fill text-danger"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                    <td style="font-size: 11px;">
                                        <div class="fw-bold text-dark text-nowrap"><i class="bi bi-calendar-plus me-1 text-primary"></i><?= date("d M, Y", strtotime($lead['created_at'])); ?></div>
                                        <div class="text-muted small mb-1"><i class="bi bi-clock me-1"></i><?= date("h:i A", strtotime($lead['created_at'])); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark small"><?= htmlspecialchars($lead['company_name']); ?></div>
                                        <div class="text-muted" style="font-size: 11px;"><i class="bi bi-person me-1 text-primary"></i><?= htmlspecialchars($lead['person_name']); ?></div>
                                    </td>
                                    <td>
                                        <div class="small fw-bold"><i class="bi bi-telephone-fill text-primary me-2"></i><?= $lead['mobile']; ?></div>
                                        <div class="text-muted" style="font-size: 11px;"><i class="bi bi-envelope-at me-2 text-primary"></i><?= $lead['email'] ?: 'N/A'; ?></div>
                                    </td>
                                    <td style="font-size: 11px;">
                                        <div class="text-nowrap"><i class="bi bi-calendar-check me-1 text-danger"></i><strong>F:</strong> <?= formatDate($lead['followup'], "d M, Y"); ?></div>
                                        <div class="text-nowrap"><i class="bi bi-clock-history me-1 text-success"></i><strong>M:</strong> <?= formatDate($lead['meeting_datetime'], "d M, Y"); ?></div>
                                    </td>
                                    <td>
                                        <select class="status-dropdown change-lead-status <?= $currentClass ?>" data-id="<?= $lead['id'] ?>">
                                            <option value="Pending" <?= $st == 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="Running" <?= $st == 'running' ? 'selected' : '' ?>>Running</option>
                                            <option value="Confirm" <?= ($st == 'confirm' || $st == 'completed') ? 'selected' : '' ?>>Confirm</option>
                                            <option value="Dead" <?= $st == 'dead' ? 'selected' : '' ?>>Dead</option>
                                        </select>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-success border fw-normal" style="font-size: 10px;">
                                            <i class="bi bi-person-check me-1 text-primary"></i><?= htmlspecialchars($lead['assigned_user'] ?? 'N/A'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-primary border fw-normal" style="font-size: 10px;">
                                            <i class="bi bi-person-plus me-1"></i><?= htmlspecialchars($lead['creator_name'] ?? 'System'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm shadow-sm">
                                            <a href="quotation-detail.php?id=<?= $lead['id']; ?>" class="btn btn-white border border-success text-success"><i class="bi bi-magic"></i> Auto</a>
                                            <a href="quotation-create.php?id=<?= $lead['id']; ?>" class="btn btn-white border border-primary text-primary"><i class="bi bi-pencil-square"></i> Manual</a>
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
                                    if ($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                }
                                for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="leads.php?<?= $qs ?>page=<?= $i ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor;
                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    echo '<li class="page-item"><a class="page-link" href="leads.php?' . $qs . 'page=' . $total_pages . '">' . $total_pages . '</a></li>';
                                }
                                ?>
                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="leads.php?<?= $qs ?>page=<?= $page + 1 ?>">Next &raquo;</a>
                                </li>
                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="leads.php?<?= $qs ?>page=<?= $total_pages ?>">Last &raquo;&raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php include './footer.php'; ?>
    </main>

    <div class="modal fade" id="quickViewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow" style="border-radius: 15px;">
                <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                    <h6 class="modal-title fw-bold text-white" id="quickViewModalLabel" style="color:#fff !important;"><i class="bi bi-eye-fill me-2"></i>Lead Details</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="qv-loading" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="text-muted mt-2 small">Loading lead details...</p>
                    </div>
                    <div id="qv-content" style="display:none;">
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <div class="rounded-4 bg-primary text-white fw-bold fs-4 me-3 d-flex align-items-center justify-content-center" style="width:55px; height:55px;" id="qv-avatar"></div>
                            <div>
                                <h5 class="fw-bold mb-1" id="qv-company"></h5>
                                <span class="badge rounded-pill px-3 py-1" id="qv-status"></span>
                                <small class="text-muted ms-2" id="qv-created"></small>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;">Person Name</div>
                                <div class="fw-bold"><i class="bi bi-person me-1 text-primary"></i><span id="qv-person"></span></div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;">Mobile</div>
                                <div class="fw-bold"><i class="bi bi-telephone me-1 text-success"></i><span id="qv-mobile"></span></div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;">Email</div>
                                <div class="fw-bold"><i class="bi bi-envelope me-1 text-info"></i><span id="qv-email"></span></div>
                            </div>
                        </div>
                        <div id="qv-notes-section" class="mt-3 pt-3 border-top" style="display:none;">
                            <div class="text-muted small fw-bold text-uppercase" style="font-size:10px;"><i class="bi bi-journal-text me-1"></i>Notes</div>
                            <p class="mb-0 mt-1 small text-dark" id="qv-notes"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <a href="#" id="qv-edit" class="btn btn-sm btn-primary rounded-pill px-3"><i class="bi bi-pencil-square me-1"></i>Edit Lead</a>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Quick View Logic
            $('.btn-quick-view').on('click', function() {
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

                $.getJSON('lead-get-details.php?id=' + leadId, function(data) {
                    if (data.error) return;
                    if (data.note && data.note !== 'N/A') {
                        $('#qv-notes').html(data.note.replace(/\n/g, '<br>'));
                        $('#qv-notes-section').show();
                    }
                });
            });

            $('.change-lead-status').on('change', function() {
                var select = $(this);
                $.post('update-lead-status.php', {
                    id: select.data('id'),
                    status: select.val()
                }, function(res) {
                    if (res.trim() === "success") {
                        location.reload();
                    } else {
                        alert("Failed: " + res);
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