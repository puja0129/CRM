<?php
require 'config.php';
require 'functions.php';
require_once 'lead_duplicate_helper.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) {
    die("Access denied.");
}

$user_id = $_SESSION['id'];

// Filter Parameters
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$assigned_filter = isset($_GET['assigned_user']) ? $_GET['assigned_user'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// User dropdown list for filters
if ($role === 'admin' || $role === 'manager') {
    $usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username ASC");
} else {
    $usersStmt = $pdo->query("SELECT id, username FROM users WHERE id = " . (int) $user_id);
}
$usersList = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

// Where clause builder
$where = " WHERE 1=1";
$params = [];

if ($role !== 'admin' && $role !== 'manager') {
    $where .= " AND leads.assigned_to = ?";
    $params[] = $user_id;
} elseif (!empty($assigned_filter)) {
    $where .= " AND leads.assigned_to = ?";
    $params[] = $assigned_filter;
}

if ($search_query !== '') {
    $where .= " AND (leads.company_name LIKE ? OR leads.person_name LIKE ? OR leads.mobile LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

if ($date_from) {
    $where .= " AND DATE(leads.created_at) >= ?";
    $params[] = $date_from;
}
if ($date_to) {
    $where .= " AND DATE(leads.created_at) <= ?";
    $params[] = $date_to;
}

// Fetch all filtered leads
$query = "SELECT leads.*, 
                 u1.username AS assigned_user, 
                 COALESCE(u2.username, u1.username, 'Admin') AS creator_name
          FROM leads 
          LEFT JOIN users u1 ON leads.assigned_to = u1.id 
          LEFT JOIN users u2 ON leads.created_by = u2.id 
          $where 
          ORDER BY leads.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group leads by status
$kanban_columns = [
    'pending' => ['title' => 'Pending Leads', 'bg' => 'bg-warning', 'badge' => 'bg-amber-100 text-amber-800', 'border' => '#f59e0b', 'icon' => 'bi-clock-history', 'leads' => []],
    'running' => ['title' => 'In Progress / Running', 'bg' => 'bg-primary', 'badge' => 'bg-indigo-100 text-indigo-800', 'border' => '#4361ee', 'icon' => 'bi-arrow-repeat', 'leads' => []],
    'confirm' => ['title' => 'Confirmed / Won', 'bg' => 'bg-success', 'badge' => 'bg-emerald-100 text-emerald-800', 'border' => '#10b981', 'icon' => 'bi-check-circle-fill', 'leads' => []],
    'dead'    => ['title' => 'Dead / Closed', 'bg' => 'bg-danger', 'badge' => 'bg-rose-100 text-rose-800', 'border' => '#ef4444', 'icon' => 'bi-x-circle-fill', 'leads' => []],
];

foreach ($all_leads as $lead) {
    $status_key = strtolower(trim($lead['status']));
    if (!isset($kanban_columns[$status_key])) {
        $status_key = 'pending'; // Fallback
    }
    $kanban_columns[$status_key]['leads'][] = $lead;
}

function formatDateFormatted($date) {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return null;
    }
    return date('d M, Y h:i A', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads Kanban Board | CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        .kanban-board-container {
            display: flex;
            gap: 1.25rem;
            overflow-x: auto;
            padding-bottom: 1.5rem;
            min-height: calc(100vh - 260px);
            align-items: flex-start;
        }

        .kanban-column {
            flex: 1;
            min-width: 310px;
            max-width: 360px;
            background: #f8fafc;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            max-height: calc(100vh - 240px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .kanban-column-header {
            padding: 1rem 1.25rem;
            border-bottom: 2px solid transparent;
            background: #ffffff;
            border-top-left-radius: 14px;
            border-top-right-radius: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .kanban-cards-wrapper {
            padding: 1rem;
            overflow-y: auto;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            min-height: 150px;
            transition: background 0.2s ease;
        }

        .kanban-cards-wrapper.drag-over {
            background: #eef2ff !important;
            border: 2px dashed #4361ee;
            border-radius: 0 0 14px 14px;
        }

        .kanban-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 1rem;
            cursor: grab;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            position: relative;
        }

        .kanban-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            border-color: #cbd5e1;
        }

        .kanban-card.dragging {
            opacity: 0.4;
            transform: scale(0.95);
            cursor: grabbing;
        }

        .kanban-card-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.25rem;
        }

        .kanban-card-sub {
            font-size: 0.825rem;
            color: #64748b;
        }

        .meta-badge {
            font-size: 0.73rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .view-mode-btn {
            border-radius: 8px;
            padding: 0.45rem 0.9rem;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.2s;
        }

        .view-mode-btn.active {
            background: #4361ee !important;
            color: #ffffff !important;
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.3);
        }

        .empty-column-placeholder {
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            padding: 2rem 1rem;
            text-align: center;
            color: #94a3b8;
            font-size: 0.85rem;
        }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <!-- Page Header & View Toggle -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1"><i class="bi bi-kanban me-2 text-primary"></i>Leads Pipeline Kanban</h5>
                    <p class="text-muted small mb-0">Drag and drop leads across stages to instantly update lead progress.</p>
                </div>
                
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <!-- View Toggle -->
                    <div class="btn-group bg-white p-1 rounded-3 shadow-sm border">
                        <a href="leads.php" class="btn btn-light view-mode-btn">
                            <i class="bi bi-list-ul me-1"></i> Table View
                        </a>
                        <a href="leads-kanban.php" class="btn btn-light view-mode-btn active">
                            <i class="bi bi-kanban me-1"></i> Kanban View
                        </a>
                    </div>

                    <a href="lead-add.php" class="btn btn-primary px-3 fw-bold shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> Add Lead
                    </a>
                </div>
            </div>

            <!-- Filters Bar -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
                <div class="card-body p-3">
                    <form method="GET" action="leads-kanban.php" id="kanbanFilterForm" class="row g-2 align-items-center">
                        <div class="col-md-4 col-sm-6">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0 bg-light" placeholder="Search Company, Person, Mobile..." value="<?= htmlspecialchars($search_query); ?>">
                            </div>
                        </div>

                        <?php if ($role === 'admin' || $role === 'manager'): ?>
                        <div class="col-md-3 col-sm-6">
                            <select name="assigned_user" class="form-select bg-light">
                                <option value="">-- All Assigned Users --</option>
                                <?php foreach ($usersList as $u): ?>
                                    <option value="<?= $u['id']; ?>" <?= ($assigned_filter == $u['id']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($u['username']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="col-md-2 col-sm-6">
                            <input type="date" name="date_from" class="form-control bg-light" value="<?= htmlspecialchars($date_from); ?>" placeholder="From Date">
                        </div>

                        <div class="col-md-2 col-sm-6">
                            <input type="date" name="date_to" class="form-control bg-light" value="<?= htmlspecialchars($date_to); ?>" placeholder="To Date">
                        </div>

                        <div class="col-md-1 col-sm-12 text-end">
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i></button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Kanban Board Columns -->
            <div class="kanban-board-container">
                <?php foreach ($kanban_columns as $status_key => $col): ?>
                    <div class="kanban-column" style="border-top: 4px solid <?= $col['border']; ?>;">
                        <div class="kanban-column-header">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi <?= $col['icon']; ?>" style="color: <?= $col['border']; ?>; font-size: 1.1rem;"></i>
                                <span class="fw-bold text-dark" style="font-size: 0.95rem;"><?= $col['title']; ?></span>
                            </div>
                            <span class="badge rounded-pill bg-white border text-dark font-monospace px-2.5 py-1" id="count-<?= $status_key; ?>">
                                <?= count($col['leads']); ?>
                            </span>
                        </div>

                        <div class="kanban-cards-wrapper" data-status="<?= $status_key; ?>">
                            <?php if (empty($col['leads'])): ?>
                                <div class="empty-column-placeholder">
                                    <i class="bi bi-inbox d-block fs-3 mb-1 text-muted"></i>
                                    No leads in this stage
                                </div>
                            <?php else: ?>
                                <?php foreach ($col['leads'] as $lead): ?>
                                    <div class="kanban-card" 
                                         draggable="true" 
                                         data-lead-id="<?= $lead['id']; ?>"
                                         data-company="<?= htmlspecialchars($lead['company_name']); ?>">
                                        
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <span class="text-xs text-muted font-monospace">#LEAD-<?= $lead['id']; ?></span>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-link text-muted p-0 text-decoration-none" data-bs-toggle="dropdown">
                                                    <i class="bi bi-three-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 text-xs">
                                                    <li><a class="dropdown-item" href="view-lead.php?id=<?= $lead['id']; ?>"><i class="bi bi-eye text-primary me-2"></i>View Details</a></li>
                                                    <li><a class="dropdown-item" href="lead-edit.php?id=<?= $lead['id']; ?>"><i class="bi bi-pencil text-warning me-2"></i>Edit Lead</a></li>
                                                </ul>
                                            </div>
                                        </div>

                                        <div class="kanban-card-title"><?= htmlspecialchars($lead['company_name']); ?></div>
                                        
                                        <?php if (!empty($lead['person_name'])): ?>
                                            <div class="kanban-card-sub mb-2">
                                                <i class="bi bi-person me-1"></i><?= htmlspecialchars($lead['person_name']); ?>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Quick Communication Links -->
                                        <?php if (!empty($lead['mobile'])): ?>
                                            <?php 
                                                $clean_mobile = preg_replace('/[^0-9]/', '', $lead['mobile']);
                                                if (strlen($clean_mobile) == 10) $clean_mobile = '91' . $clean_mobile;
                                            ?>
                                            <div class="d-flex gap-2 mb-2">
                                                <a href="tel:<?= htmlspecialchars($lead['mobile']); ?>" class="btn btn-xs btn-outline-secondary py-0 px-2 text-xs" style="font-size: 0.75rem;">
                                                    <i class="bi bi-telephone me-1"></i><?= htmlspecialchars($lead['mobile']); ?>
                                                </a>
                                                <a href="https://wa.me/<?= $clean_mobile; ?>" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2 text-xs" style="font-size: 0.75rem;">
                                                    <i class="bi bi-whatsapp me-1"></i>Chat
                                                </a>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Dates & Assigned Rep -->
                                        <div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top">
                                            <?php if ($followupFormatted = formatDateFormatted($lead['followup'])): ?>
                                                <span class="meta-badge bg-light text-secondary border">
                                                    <i class="bi bi-bell me-0.5 text-warning"></i> Followup: <?= date('d M', strtotime($lead['followup'])); ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if ($meetingFormatted = formatDateFormatted($lead['meeting_datetime'])): ?>
                                                <span class="meta-badge bg-light text-primary border">
                                                    <i class="bi bi-calendar-event me-0.5"></i> Meet: <?= date('d M H:i', strtotime($lead['meeting_datetime'])); ?>
                                                </span>
                                            <?php endif; ?>

                                            <span class="meta-badge bg-light text-dark border ms-auto">
                                                <i class="bi bi-person-circle text-muted me-0.5"></i> <?= htmlspecialchars($lead['assigned_user'] ?? 'Unassigned'); ?>
                                            </span>
                                        </div>

                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </main>

    <script>
        $(document).ready(function () {
            let draggedCard = null;

            // Drag Start
            $('.kanban-card').on('dragstart', function (e) {
                draggedCard = this;
                $(this).addClass('dragging');
                e.originalEvent.dataTransfer.setData('text/plain', $(this).data('lead-id'));
            });

            // Drag End
            $('.kanban-card').on('dragend', function () {
                $(this).removeClass('dragging');
                draggedCard = null;
                $('.kanban-cards-wrapper').removeClass('drag-over');
            });

            // Drag Over Column Wrapper
            $('.kanban-cards-wrapper').on('dragover', function (e) {
                e.preventDefault();
                $(this).addClass('drag-over');
            });

            // Drag Leave Column Wrapper
            $('.kanban-cards-wrapper').on('dragleave', function () {
                $(this).removeClass('drag-over');
            });

            // Drop Card into Column
            $('.kanban-cards-wrapper').on('drop', function (e) {
                e.preventDefault();
                $(this).removeClass('drag-over');

                if (!draggedCard) return;

                const wrapper = $(this);
                const newStatus = wrapper.data('status');
                const leadId = $(draggedCard).data('lead-id');
                const companyName = $(draggedCard).data('company');
                const oldWrapper = $(draggedCard).closest('.kanban-cards-wrapper');
                const oldStatus = oldWrapper.data('status');

                // If dropped in the same column, do nothing
                if (oldStatus === newStatus) return;

                // Move Card DOM Element
                wrapper.find('.empty-column-placeholder').remove();
                wrapper.append(draggedCard);

                // Update Column Counters
                updateColumnCounters(oldStatus, newStatus);

                // Send AJAX request to update database
                $.post('update-lead-status.php', {
                    id: leadId,
                    status: newStatus
                }, function (res) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Lead Status Updated!',
                        text: `"${companyName}" moved to ${newStatus.toUpperCase()}`,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500
                    });
                }).fail(function () {
                    // Revert UI on failure
                    oldWrapper.append(draggedCard);
                    updateColumnCounters(newStatus, oldStatus);
                    Swal.fire('Error', 'Failed to update lead status on server.', 'error');
                });
            });

            function updateColumnCounters(oldStatus, newStatus) {
                const oldBadge = $(`#count-${oldStatus}`);
                const newBadge = $(`#count-${newStatus}`);

                let oldCount = parseInt(oldBadge.text()) || 0;
                let newCount = parseInt(newBadge.text()) || 0;

                oldBadge.text(Math.max(0, oldCount - 1));
                newBadge.text(newCount + 1);

                // Add placeholder if old column becomes empty
                const oldWrapper = $(`[data-status="${oldStatus}"]`);
                if (oldWrapper.children('.kanban-card').length === 0) {
                    oldWrapper.html(`
                        <div class="empty-column-placeholder">
                            <i class="bi bi-inbox d-block fs-3 mb-1 text-muted"></i>
                            No leads in this stage
                        </div>
                    `);
                }
            }
        });
    </script>
</body>
</html>
