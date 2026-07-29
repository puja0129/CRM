<?php
require 'config.php';
require 'functions.php';
requireLogin();

$username = $_SESSION['username'];
$user_id = $_SESSION['id'];
$role = getUserRole();

// Redirect Tech role as they don't have a Dashboard view
if ($role === 'tech') {
    header('Location: tasks.php');
    exit;
}

$techStats = ['total' => 0, 'pending' => 0, 'users' => 0];
if ($role === 'tm') {
    try {
        $techStats['total'] = $pdo->query("SELECT COUNT(*) FROM tasks WHERE assigned_to IN (SELECT id FROM users WHERE role = 'tech')")->fetchColumn();
        $techStats['pending'] = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status != 'Done' AND assigned_to IN (SELECT id FROM users WHERE role = 'tech')")->fetchColumn();
        $techStats['users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'tech'")->fetchColumn();
    } catch (Exception $e) {
    }
}

$hrStats = ['employees' => 0, 'candidates' => 0];
if ($role === 'admin' || $role === 'hr') {
    try {
        $hrStats['employees'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() ?: 0;
        $hrStats['candidates'] = $pdo->query("SELECT COUNT(*) FROM hr_candidates")->fetchColumn() ?: 0;
    } catch (Exception $e) {
    }
}

$counts = ['total' => 0, 'running' => 0, 'confirm' => 0, 'pending' => 0, 'dead' => 0];
$tCounts = ['total' => 0, 'running' => 0, 'completed' => 0, 'pending' => 0];

$salesRange = $_GET['sales_range'] ?? '1m';

if ($role !== 'hr') {
    // Dynamic Filter specifically for the dashboard components
    $interval = '30 DAY'; // default
    if ($salesRange === '6m') {
        $interval = '6 MONTH';
    } elseif ($salesRange === '1y') {
        $interval = '1 YEAR';
    }

    if ($role === 'admin' || $role === 'manager') {
        // Lifetime Total
        $totalLifetime = $pdo->query("SELECT COUNT(DISTINCT id) FROM leads")->fetchColumn();

        $stmtCounts = $pdo->query("SELECT COUNT(DISTINCT id) as total_range, 
            SUM(CASE WHEN LOWER(status) = 'confirm' THEN 1 ELSE 0 END) as confirm, 
            SUM(CASE WHEN LOWER(status) = 'running' THEN 1 ELSE 0 END) as running, 
            SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) as pending, 
            SUM(CASE WHEN LOWER(status) = 'dead' THEN 1 ELSE 0 END) as dead 
            FROM leads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL $interval)");
        $counts = $stmtCounts->fetch(PDO::FETCH_ASSOC);
        $counts['total'] = $totalLifetime; // Use lifetime total for the 'Total' box
    } else {
        // Lifetime Total for this salesperson
        $stmtLifetime = $pdo->prepare("SELECT COUNT(DISTINCT id) FROM leads WHERE assigned_to = ?");
        $stmtLifetime->execute([$user_id]);
        $totalLifetime = $stmtLifetime->fetchColumn();

        $stmtCounts = $pdo->prepare("SELECT COUNT(DISTINCT id) as total_range, 
            SUM(CASE WHEN LOWER(status) = 'confirm' THEN 1 ELSE 0 END) as confirm, 
            SUM(CASE WHEN LOWER(status) = 'running' THEN 1 ELSE 0 END) as running, 
            SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) as pending, 
            SUM(CASE WHEN LOWER(status) = 'dead' THEN 1 ELSE 0 END) as dead 
            FROM leads WHERE assigned_to = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL $interval)");
        $stmtCounts->execute([$user_id]);
        $counts = $stmtCounts->fetch(PDO::FETCH_ASSOC);
        $counts['total'] = $totalLifetime; // Use lifetime total for the 'Total' box
    }

    // Count regular tasks
    if ($role === 'admin' || $role === 'manager') {
        $regularSql = "SELECT status FROM tasks WHERE DATE(created_at) = CURDATE()";
        $regularStmt = $pdo->query($regularSql);
    } else {
        $regularSql = "SELECT status FROM tasks WHERE assigned_to = ? AND DATE(created_at) = CURDATE()";
        $regularStmt = $pdo->prepare($regularSql);
        $regularStmt->execute([$user_id]);
    }
    $regularTasks = $regularStmt->fetchAll(PDO::FETCH_COLUMN);

    // Count automation tasks (task_master) for today
    if ($role === 'admin' || $role === 'manager') {
        $autoSql = "SELECT IFNULL(td.status, 'Not started') as status
                    FROM task_master tm
                    LEFT JOIN task_daily td ON tm.tid = td.tid AND td.completed_date = CURDATE() AND td.sid = tm.sid
                    WHERE tm.active = 1";
        $autoStmt = $pdo->query($autoSql);
    } else {
        $autoSql = "SELECT IFNULL(td.status, 'Not started') as status
                    FROM task_master tm
                    LEFT JOIN task_daily td ON tm.tid = td.tid AND td.completed_date = CURDATE() AND td.sid = tm.sid
                    WHERE tm.active = 1 AND tm.sid = ?";
        $autoStmt = $pdo->prepare($autoSql);
        $autoStmt->execute([$user_id]);
    }
    $autoTasks = $autoStmt->fetchAll(PDO::FETCH_COLUMN);

    // Merge and count
    $allStatuses = array_merge($regularTasks, $autoTasks);
    $tCounts = [
        'total' => count($allStatuses),
        'running' => count(array_filter($allStatuses, fn($s) => strtolower($s) === 'in progress')),
        'completed' => count(array_filter($allStatuses, fn($s) => strtolower($s) === 'done')),
        'pending' => count(array_filter($allStatuses, fn($s) => strtolower($s) === 'not started')),
    ];

    // Quotation stats
    try {
        if ($role === 'admin' || $role === 'manager') {
            $quotationTotal = $pdo->query("SELECT COUNT(*) FROM quotadetail")->fetchColumn();
        } else {
            $stmtQuo = $pdo->prepare("SELECT COUNT(*) FROM quotadetail WHERE created_by = ?");
            $stmtQuo->execute([$user_id]);
            $quotationTotal = $stmtQuo->fetchColumn();
        }
    } catch (Exception $e) {
        $quotationTotal = 0;
    }

    // 5. Fetch HR Stats (Admin/HR Only)
    $hrStats = ['employees' => 0, 'present' => 0, 'leaves' => 0, 'candidates' => 0];
    if ($role === 'admin' || $role === 'hr') {
        try {
            $hrStats['employees'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

            // Check if attendance table exists
            $checkAtt = $pdo->query("SHOW TABLES LIKE 'attendance'")->fetch();
            if ($checkAtt) {
                $hrStats['present'] = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date = CURDATE()")->fetchColumn();
            }

            // Check if leaves table exists
            $checkL = $pdo->query("SHOW TABLES LIKE 'leaves'")->fetch();
            if ($checkL) {
                $hrStats['leaves'] = $pdo->query("SELECT COUNT(*) FROM leaves WHERE status = 'Pending'")->fetchColumn();
            }

            // Check if candidates table exists
            $checkC = $pdo->query("SHOW TABLES LIKE 'hr_candidates'")->fetch();
            if ($checkC) {
                $hrStats['candidates'] = $pdo->query("SELECT COUNT(*) FROM hr_candidates")->fetchColumn();
            }
        } catch (Exception $e) {
        }
    }

    // Fetch meeting statistics
    $meetingStats = ['today' => 0, 'upcoming' => 0, 'ongoing' => 0, 'completed' => 0, 'cancelled' => 0];
    try {
        $mBase = "SELECT 
            SUM(CASE WHEN DATE(meeting_start) = CURDATE() AND meeting_status NOT IN ('Completed', 'Cancelled') THEN 1 ELSE 0 END) as today,
            SUM(CASE WHEN meeting_start > NOW() AND meeting_status NOT IN ('Completed', 'Cancelled', 'No Show') THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN meeting_status = 'Ongoing' OR (NOW() BETWEEN meeting_start AND meeting_end) THEN 1 ELSE 0 END) as ongoing,
            SUM(CASE WHEN meeting_status = 'Completed' THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN meeting_status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled
            FROM meetings";
            
        if ($role === 'sales') {
            $mStmt = $pdo->prepare($mBase . " WHERE assigned_to = ? OR created_by = ?");
            $mStmt->execute([$user_id, $user_id]);
        } else {
            $mStmt = $pdo->query($mBase);
        }
        $mRow = $mStmt->fetch(PDO::FETCH_ASSOC);
        if ($mRow) {
            $meetingStats = [
                'today' => (int)($mRow['today'] ?? 0),
                'upcoming' => (int)($mRow['upcoming'] ?? 0),
                'ongoing' => (int)($mRow['ongoing'] ?? 0),
                'completed' => (int)($mRow['completed'] ?? 0),
                'cancelled' => (int)($mRow['cancelled'] ?? 0)
            ];
        }
    } catch (Exception $e) {}
}

if ($role === 'admin' || $role === 'manager') {
    $sqlRecent = "SELECT t.*, u.username as assigned_to_name FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id WHERE DATE(t.created_at) = CURDATE() ORDER BY t.id DESC";
    $stmtRecent = $pdo->query($sqlRecent);
} else {
    $sqlRecent = "SELECT t.*, u.username as assigned_to_name FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id WHERE t.assigned_to = ? AND DATE(t.created_at) = CURDATE() ORDER BY t.id DESC";
    $stmtRecent = $pdo->prepare($sqlRecent);
    $stmtRecent->execute([$user_id]);
}
$recentTasks = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

$salesLabels = [];
$pendingData = [];
$runningData = [];
$confirmData = [];
$deadData = [];
$dateRangeMap = [];
$salesFilterTitle = 'Last 30 Days';

if ($role === 'admin' || $role === 'manager') {
    if ($salesRange === '6m') {
        $interval = '6 MONTH';
        $salesFilterTitle = 'Last 6 Months';
        // Generate last 6 months
        for ($i = 5; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $dateRangeMap[$month] = ['pending' => 0, 'running' => 0, 'confirm' => 0, 'dead' => 0];
        }
    } elseif ($salesRange === '1y') {
        $interval = '1 YEAR';
        $salesFilterTitle = 'Last 1 Year';
        // Generate last 12 months
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-$i months"));
            $dateRangeMap[$month] = ['pending' => 0, 'running' => 0, 'confirm' => 0, 'dead' => 0];
        }
    } else {
        // Default 1 month (30 days)
        for ($i = 29; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $dateRangeMap[$day] = ['pending' => 0, 'running' => 0, 'confirm' => 0, 'dead' => 0];
        }
    }

    $dateFormat = ($salesRange === '1m') ? '%Y-%m-%d' : '%Y-%m';
    $displayFormat = ($salesRange === '1m') ? 'M d' : 'M Y';

    $stmtSales = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, ?) AS label,
               SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) AS pending_count,
               SUM(CASE WHEN LOWER(status) = 'running' THEN 1 ELSE 0 END) AS running_count,
               SUM(CASE WHEN LOWER(status) = 'confirm' THEN 1 ELSE 0 END) AS confirm_count,
               SUM(CASE WHEN LOWER(status) = 'dead' THEN 1 ELSE 0 END) AS dead_count
        FROM leads
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL $interval)
        GROUP BY DATE_FORMAT(created_at, ?)
    ");
    $stmtSales->execute([$dateFormat, $dateFormat]);
    $salesRows = $stmtSales->fetchAll(PDO::FETCH_ASSOC);

    // Merge DB results into full date map
    foreach ($salesRows as $row) {
        if (isset($dateRangeMap[$row['label']])) {
            $dateRangeMap[$row['label']]['pending'] = (int) $row['pending_count'];
            $dateRangeMap[$row['label']]['running'] = (int) $row['running_count'];
            $dateRangeMap[$row['label']]['confirm'] = (int) $row['confirm_count'];
            $dateRangeMap[$row['label']]['dead'] = (int) $row['dead_count'];
        }
    }

    // Extract arrays for chart
    foreach ($dateRangeMap as $rawDate => $dayCounts) {
        $displayLabel = date($displayFormat, strtotime($rawDate . ($salesRange !== '1m' ? '-01' : '')));
        $salesLabels[] = $displayLabel;
        $pendingData[] = $dayCounts['pending'];
        $runningData[] = $dayCounts['running'];
        $confirmData[] = $dayCounts['confirm'];
        $deadData[] = $dayCounts['dead'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Dashboard | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        /* 1. Global SaaS Design System */
        :root {
            --glass-bg: rgba(255, 255, 255, 0.9);
            --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.04), 0 4px 6px -2px rgba(0, 0, 0, 0.02);
            --card-hover-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.06), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
            --transition-smooth: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* 2. Modern Section Headers */
        .section-header {
            font-size: 11px;
            font-weight: 800;
            color: #64748b;
            margin: 45px 0 20px 0;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-header::after {
            content: "";
            height: 1px;
            flex-grow: 1;
            background: linear-gradient(to right, #e2e8f0, transparent);
        }

        /* 3. Premium Card Design */
        .card-stat {
            border: 1px solid #f1f5f9;
            border-radius: 20px;
            background: #fff;
            padding: 1.25rem;
            transition: var(--transition-smooth);
            box-shadow: var(--card-shadow);
            display: flex;
            align-items: center;
            height: 100%;
            text-decoration: none !important;
            position: relative;
            overflow: hidden;
            animation: cardFadeUp 0.6s ease backwards;
        }

        @keyframes cardFadeUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-stat:hover {
            transform: translateY(-6px);
            box-shadow: var(--card-hover-shadow);
        }

        /* Accent strip for Total card */
        .card-stat.total-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: #4361ee;
        }

        /* 4. Enhanced Iconography */
        .icon-round {
            min-width: 52px;
            height: 52px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-right: 18px;
            transition: transform 0.3s ease;
        }

        .card-stat:hover .icon-round {
            transform: scale(1.15) rotate(-5deg);
        }

        /* 5. Typography Hierarchy */
        .stat-value {
            font-size: 1.7rem;
            font-weight: 800;
            color: #1e293b;
            line-height: 1.1;
            margin-bottom: 2px;
        }

        .stat-label {
            font-size: 10px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: block;
        }

        /* 6. Chart & Layout Polishing */
        .chart-card {
            background: #fff;
            border-radius: 24px;
            border: 1px solid #f1f5f9;
            padding: 25px;
            box-shadow: var(--card-shadow);
            height: 100%;
        }

        @media (max-width: 576px) {
            .card-stat {
                padding: 1.1rem;
                border-radius: 18px;
            }

            .icon-round {
                min-width: 44px;
                height: 44px;
                margin-right: 12px;
                font-size: 1.1rem;
                border-radius: 12px;
            }

            .stat-value {
                font-size: 1.3rem;
            }

            .section-header {
                font-size: 10px;
                margin: 30px 0 15px 0;
            }
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php';
    include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">

            <div class="mb-4 px-2">
                <h2 class="fw-bolder h3 mb-1">Dashboard</h2>
                <p class="text-muted small">Welcome back, <?= htmlspecialchars($username) ?></p>
            </div>

            <?php if ($role === 'admin' || $role === 'sales'): ?>
            <div class="section-header px-2">Sales Leads Status</div>
            <div class="row g-3 mb-4">
                <?php
                $leadsItems = [
                    ['TOTAL', $counts['total'] ?? 0, 'bi-people-fill', '#eef2ff', '#4361ee', 'leads.php', 'total-card'],
                    ['CONFIRM', $counts['confirm'] ?? 0, 'bi-check-circle-fill', '#ecfdf5', '#10b981', 'leads.php?status=Confirm', ''],
                    ['RUNNING', $counts['running'] ?? 0, 'bi-play-fill', '#cfe2ff', '#084298', 'leads.php?status=Running', ''],
                    ['PENDING', $counts['pending'] ?? 0, 'bi-clock-history', '#fffbeb', '#f59e0b', 'leads.php?status=Pending', ''],
                    ['DEAD', $counts['dead'] ?? 0, 'bi-x-octagon-fill', '#fef2f2', '#ef4444', 'leads.php?status=Dead', ''],
                    ['QUOTATIONS', $quotationTotal ?? 0, 'bi-receipt', '#f3e8ff', '#7e22ce', 'quotation-list.php', '']
                ];
                $delay = 0;
                foreach ($leadsItems as $li): ?>
                    <div class="col-6 col-md-4 col-lg">
                        <a href="<?= $li[5] ?>" class="card-stat <?= $li[6] ?>" style="animation-delay: <?= $delay ?>s">
                            <div class="icon-round" style="background: <?= $li[3] ?>; color: <?= $li[4] ?>;">
                                <i class="bi <?= $li[2] ?>"></i>
                            </div>
                            <div class="overflow-hidden">
                                <div class="stat-value counter" data-target="<?= $li[1] ?>">0</div>
                                <span class="stat-label"><?= $li[0] ?></span>
                            </div>
                        </a>
                    </div>
                    <?php $delay += 0.1; endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if ($role === 'admin' || $role === 'manager' || $role === 'sales'): ?>
            <div class="section-header px-2">Meetings Overview</div>
            <div class="row g-3 mb-4">
                <?php
                $meetingItems = [
                    ['TODAY', $meetingStats['today'] ?? 0, 'bi-calendar-event-fill', '#e0f2fe', '#0284c7', 'meetings.php?filter=today'],
                    ['UPCOMING', $meetingStats['upcoming'] ?? 0, 'bi-calendar-plus-fill', '#e0e7ff', '#4f46e5', 'meetings.php?filter=upcoming'],
                    ['ONGOING', $meetingStats['ongoing'] ?? 0, 'bi-arrow-repeat', '#ecfeff', '#0891b2', 'meetings.php?filter=ongoing'],
                    ['COMPLETED', $meetingStats['completed'] ?? 0, 'bi-calendar-check-fill', '#d1e7dd', '#198754', 'meetings.php?filter=completed'],
                    ['CANCELLED', $meetingStats['cancelled'] ?? 0, 'bi-calendar-x-fill', '#f8d7da', '#dc3545', 'meetings.php?filter=cancelled']
                ];
                $delay = 0;
                foreach ($meetingItems as $mi): ?>
                    <div class="col-6 col-md-4 col-lg">
                        <a href="<?= $mi[5] ?>" class="card-stat" style="animation-delay: <?= $delay ?>s">
                            <div class="icon-round" style="background: <?= $mi[3] ?>; color: <?= $mi[4] ?>;">
                                <i class="bi <?= $mi[2] ?>"></i>
                            </div>
                            <div class="overflow-hidden">
                                <div class="stat-value counter" data-target="<?= $mi[1] ?>">0</div>
                                <span class="stat-label"><?= $mi[0] ?></span>
                            </div>
                        </a>
                    </div>
                    <?php $delay += 0.1; endforeach; ?>
            </div>
            <?php endif; ?>



            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    const counters = document.querySelectorAll('.counter');
                    counters.forEach(counter => {
                        const target = +counter.getAttribute('data-target');
                        const speed = 200; // lower is slower

                        const updateCount = () => {
                            const count = +counter.innerText;
                            const inc = Math.ceil(target / speed);
                            if (count < target) {
                                counter.innerText = count + inc;
                                setTimeout(updateCount, 1);
                            } else {
                                counter.innerText = target;
                            }
                        };
                        updateCount();
                    });
                });
            </script>

            <div class="section-header px-2">Internal Communications</div>
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <a href="chat-system/index.php" class="card-stat" id="dash-chat-widget">
                        <div class="icon-round bg-soft-primary text-primary">
                            <i class="bi bi-chat-dots-fill"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h4 class="fw-bold mb-0" id="dash-chat-count"><?= $chatNotifyCount ?></h4>
                                <span class="badge bg-success rounded-pill" id="dash-chat-badge" style="font-size: 8px; <?= ($chatNotifyCount > 0) ? '' : 'display:none;' ?>">New Messages</span>
                            </div>
                            <div id="dash-chat-data" style="display:none;">
                                <div class="text-dark fw-bold small text-truncate" id="dash-chat-sender">No messages
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 10px;" id="dash-chat-preview">
                                    Wait for notifications...</div>
                            </div>
                            <div id="dash-chat-empty">
                                <small class="text-muted fw-bold d-block" style="font-size:10px;">Recent
                                    Messages</small>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <?php if ($role === 'admin' || $role === 'hr'): ?>
                <div class="section-header px-2">HR Management Overview</div>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4">
                        <a href="hr/employees.php" class="card-stat">
                            <div class="icon-round" style="background: #eef2ff; color: #4361ee;"><i
                                    class="bi bi-people"></i></div>
                            <div>
                                <div class="stat-value"><?= number_format($hrStats['employees']) ?></div>
                                <span class="stat-label">Total Staff</span>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-4">
                        <a href="hr/candidates.php" class="card-stat">
                            <div class="icon-round" style="background: #ecfdf5; color: #10b981;"><i
                                    class="bi bi-person-plus"></i></div>
                            <div>
                                <div class="stat-value"><?= number_format($hrStats['candidates']) ?></div>
                                <span class="stat-label">New Candidates</span>
                            </div>
                        </a>
                    </div>

                </div>
            <?php endif; ?>

            <?php if ($role === 'tm'): ?>
                <div class="section-header px-2">Tech Management Overview</div>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4">
                        <a href="tasks.php" class="card-stat">
                            <div class="icon-round" style="background: #eff6ff; color: #3b82f6;"><i
                                    class="bi bi-list-task"></i></div>
                            <div>
                                <div class="stat-value"><?= number_format($techStats['total']) ?></div>
                                <span class="stat-label">Total Tech Tasks</span>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-4">
                        <a href="tasks.php?status=not%20started" class="card-stat">
                            <div class="icon-round" style="background: #fffbeb; color: #f59e0b;"><i
                                    class="bi bi-hourglass-split"></i></div>
                            <div>
                                <div class="stat-value"><?= number_format($techStats['pending']) ?></div>
                                <span class="stat-label">Pending Tasks</span>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 col-12">
                        <a href="user-module/index.php" class="card-stat">
                            <div class="icon-round" style="background: #ecfdf5; color: #10b981;"><i class="bi bi-cpu"></i>
                            </div>
                            <div>
                                <div class="stat-value"><?= number_format($techStats['users']) ?></div>
                                <span class="stat-label">Tech Team Size</span>
                            </div>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="section-header px-2">Today's Tasks Summary</div>
            <div class="row g-3 mb-4">
                <?php
                $taskStats = [
                    ['Total', $tCounts['total'] ?? 0, 'bi-list-task', '#f8fafc', '#64748b', 'tasks.php'],
                    ['Done', $tCounts['completed'] ?? 0, 'bi-check2-all', '#f0fdf4', '#10b981', 'tasks.php?status=Done'],
                    ['Pending', $tCounts['running'] ?? 0, 'bi-hourglass-split', '#fffbeb', '#f59e0b', 'tasks.php?status=In Progress'],
                    ['New', $tCounts['pending'] ?? 0, 'bi-pause-circle', '#fef2f2', '#ef4444', 'tasks.php?status=Not Started']
                ];
                foreach ($taskStats as $ts): ?>
                    <div class="col-6 col-md-3">
                        <a href="<?= $ts[5] ?>" class="card-stat">
                            <div class="icon-round" style="background: <?= $ts[3] ?>; color: <?= $ts[4] ?>;"><i
                                    class="bi <?= $ts[2] ?>"></i></div>
                            <div class="overflow-hidden">
                                <div class="stat-value"><?= number_format($ts[1]) ?></div>
                                <span class="stat-label"><?= $ts[0] ?></span>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($role === 'admin' || $role === 'sales'): ?>
                <div class="row mb-4 px-2">
                    <div class="col-lg-8 mb-4 mb-lg-0">
                        <div class="d-flex align-items-center justify-content-between mt-0 mb-3 section-header"
                            style="text-transform: none;">
                            <span class="text-uppercase">Leads Trend Report (<?= $salesFilterTitle ?>)</span>
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="?sales_range=1m"
                                    class="btn <?= $salesRange === '1m' ? 'btn-primary' : 'btn-outline-primary' ?>">1
                                    Month</a>
                                <a href="?sales_range=6m"
                                    class="btn <?= $salesRange === '6m' ? 'btn-primary' : 'btn-outline-primary' ?>">6
                                    Months</a>
                                <a href="?sales_range=1y"
                                    class="btn <?= $salesRange === '1y' ? 'btn-primary' : 'btn-outline-primary' ?>">1
                                    Year</a>
                            </div>
                        </div>
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-body">
                                <div style="height: 300px;">
                                    <canvas id="dashboardSalesChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="d-flex align-items-center justify-content-between mt-0 mb-3 section-header"
                            style="text-transform: none;">
                            <span class="text-uppercase">Leads Overview</span>
                        </div>
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-body d-flex align-items-center justify-content-center">
                                <div style="height: 300px; width: 100%;">
                                    <canvas id="leadsCircleChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($recentTasks)): ?>
                <div class="section-header px-2">Recent Activity</div>
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mx-2 mb-5">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="bg-light">
                                <tr style="font-size: 10px; text-transform: uppercase;">
                                    <th class="ps-4 py-3">Task Details</th>
                                    <th class="hide-mobile">User</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentTasks as $task):
                                    $st = strtolower($task['status']);
                                    $badgeColor = ($st == 'done') ? 'bg-success' : (($st == 'in progress') ? 'bg-warning text-dark' : 'bg-secondary');
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark small text-truncate" style="max-width: 150px;">
                                                <?= htmlspecialchars($task['task_title']) ?>
                                            </div>
                                            <small class="text-muted">ID: #<?= $task['id'] ?></small>
                                        </td>
                                        <td class="hide-mobile">
                                            <span
                                                class="badge bg-soft-primary text-primary"><?= htmlspecialchars($task['assigned_to_name'] ?? 'N/A') ?></span>
                                        </td>
                                        <td><span class="badge <?= $badgeColor ?> rounded-pill"
                                                style="font-size: 9px;"><?= strtoupper($task['status']) ?></span></td>
                                        <td class="text-end pe-4 small text-muted">
                                            <?= date('h:i A', strtotime($task['created_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <?php include 'footer.php'; ?>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if ($role === 'admin' || $role === 'sales'): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                <?php if (!empty($salesLabels)): ?>
                    const labels = <?= json_encode($salesLabels, JSON_UNESCAPED_SLASHES) ?>;
                    const pendingData = <?= json_encode($pendingData, JSON_UNESCAPED_SLASHES) ?>;
                    const runningData = <?= json_encode($runningData, JSON_UNESCAPED_SLASHES) ?>;
                    const confirmData = <?= json_encode($confirmData, JSON_UNESCAPED_SLASHES) ?>;
                    const deadData = <?= json_encode($deadData, JSON_UNESCAPED_SLASHES) ?>;

                    const ctx = document.getElementById('dashboardSalesChart');
                    if (ctx) {
                        new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels,
                                datasets: [
                                    {
                                        label: 'Pending',
                                        data: pendingData,
                                        borderColor: '#f59e0b',
                                        backgroundColor: 'rgba(245, 158, 11, 0.1)',
                                        fill: true,
                                        tension: 0.35,
                                        pointRadius: 3,
                                        pointHoverRadius: 6,
                                        borderWidth: 2
                                    },
                                    {
                                        label: 'Running',
                                        data: runningData,
                                        borderColor: '#084298',
                                        backgroundColor: 'rgba(8, 66, 152, 0.1)',
                                        fill: true,
                                        tension: 0.35,
                                        pointRadius: 3,
                                        pointHoverRadius: 6,
                                        borderWidth: 2
                                    },
                                    {
                                        label: 'Confirmed',
                                        data: confirmData,
                                        borderColor: '#10b981',
                                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                        fill: true,
                                        tension: 0.35,
                                        pointRadius: 3,
                                        pointHoverRadius: 6,
                                        borderWidth: 2
                                    },
                                    {
                                        label: 'Dead',
                                        data: deadData,
                                        borderColor: '#ef4444',
                                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                                        fill: true,
                                        tension: 0.35,
                                        pointRadius: 3,
                                        pointHoverRadius: 6,
                                        borderWidth: 2
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        display: true,
                                        position: 'top',
                                        labels: { usePointStyle: true, padding: 15, boxWidth: 8 }
                                    },
                                    tooltip: { mode: 'index', intersect: false }
                                },
                                interaction: { mode: 'index', intersect: false },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            stepSize: 1,
                                            callback: (v) => Number(v)
                                        }
                                    }
                                }
                            }
                        });
                    }
                <?php endif; ?>

                // Circle Chart implementation
                const circleCtx = document.getElementById('leadsCircleChart');
                if (circleCtx) {
                    new Chart(circleCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Pending', 'Running', 'Confirm', 'Dead'],
                            datasets: [{
                                data: [
                                    <?= (int) ($counts['pending'] ?? 0) ?>,
                                    <?= (int) ($counts['running'] ?? 0) ?>,
                                    <?= (int) ($counts['confirm'] ?? 0) ?>,
                                    <?= (int) ($counts['dead'] ?? 0) ?>
                                ],
                                backgroundColor: ['#f59e0b', '#084298', '#10b981', '#ef4444'],
                                borderWidth: 0,
                                hoverOffset: 4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '70%',
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { usePointStyle: true, padding: 20 }
                                }
                            }
                        }
                    });
                }
            });
        </script>
    <?php endif; ?>
</body>

</html>