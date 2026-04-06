<?php
require 'config.php';
require 'functions.php';
requireLogin();

$username = $_SESSION['username'];
$user_id  = $_SESSION['id'];
$role     = getUserRole();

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

    if ($role === 'admin') {
        // Lifetime Total
        $totalLifetime = $pdo->query("SELECT COUNT(*) FROM leads")->fetchColumn();
        
        $stmtCounts = $pdo->query("SELECT COUNT(*) as total_range, 
            SUM(CASE WHEN LOWER(status) = 'confirm' THEN 1 ELSE 0 END) as confirm, 
            SUM(CASE WHEN LOWER(status) = 'running' THEN 1 ELSE 0 END) as running, 
            SUM(CASE WHEN LOWER(status) = 'pending' THEN 1 ELSE 0 END) as pending, 
            SUM(CASE WHEN LOWER(status) = 'dead' THEN 1 ELSE 0 END) as dead 
            FROM leads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL $interval)");
        $counts = $stmtCounts->fetch(PDO::FETCH_ASSOC);
        $counts['total'] = $totalLifetime; // Use lifetime total for the 'Total' box
    } else {
        // Lifetime Total for this salesperson
        $stmtLifetime = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE assigned_to = ?");
        $stmtLifetime->execute([$user_id]);
        $totalLifetime = $stmtLifetime->fetchColumn();

        $stmtCounts = $pdo->prepare("SELECT COUNT(*) as total_range, 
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
    if ($role === 'admin') {
        $regularSql = "SELECT status FROM tasks WHERE DATE(created_at) = CURDATE()";
        $regularStmt = $pdo->query($regularSql);
    } else {
        $regularSql = "SELECT status FROM tasks WHERE assigned_to = ? AND DATE(created_at) = CURDATE()";
        $regularStmt = $pdo->prepare($regularSql);
        $regularStmt->execute([$user_id]);
    }
    $regularTasks = $regularStmt->fetchAll(PDO::FETCH_COLUMN);

    // Count automation tasks (task_master) for today
    if ($role === 'admin') {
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
        'total'     => count($allStatuses),
        'running'   => count(array_filter($allStatuses, fn($s) => strtolower($s) === 'in progress')),
        'completed' => count(array_filter($allStatuses, fn($s) => strtolower($s) === 'done')),
        'pending'   => count(array_filter($allStatuses, fn($s) => strtolower($s) === 'not started')),
    ];
}

if ($role === 'admin') {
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

if ($role === 'admin') {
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
            $dateRangeMap[$row['label']]['pending'] = (int)$row['pending_count'];
            $dateRangeMap[$row['label']]['running'] = (int)$row['running_count'];
            $dateRangeMap[$row['label']]['confirm'] = (int)$row['confirm_count'];
            $dateRangeMap[$row['label']]['dead']    = (int)$row['dead_count'];
        }
    }

    // Extract arrays for chart
    foreach ($dateRangeMap as $rawDate => $dayCounts) {
        $displayLabel = date($displayFormat, strtotime($rawDate . ($salesRange !== '1m' ? '-01' : '')));
        $salesLabels[] = $displayLabel;
        $pendingData[] = $dayCounts['pending'];
        $runningData[] = $dayCounts['running'];
        $confirmData[] = $dayCounts['confirm'];
        $deadData[]    = $dayCounts['dead'];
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
        :root {
            --crm-primary: #4361ee;
            --crm-bg: #f4f7fe;
            --text-main: #2b3674;
            --sidebar-width: 260px;
            --footer-height: 60px;
        }

        body { background-color: var(--crm-bg); font-family: 'Inter', sans-serif; color: var(--text-main); }

        .nxl-container {
    margin-left: 260px;
    transition: all 0.3s ease;
}

        .nxl-content { flex: 1 0 auto; padding-bottom: 80px; }

        /* Fixed Responsive Footer */
        .footer {
            position: fixed;
            bottom: 0;
            right: 0;
            left: var(--sidebar-width);
            height: var(--footer-height);
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        /* Card Styles */
        .card-stat {
            border: none;
            border-radius: 15px;
            background: #fff;
            padding: 1.25rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            display: flex;
            align-items: center;
            height: 100%;
            text-decoration: none !important;
        }

        .icon-round {
            min-width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-right: 15px;
        }

        /* Responsive Breakpoints */
@media (max-width: 991px) {
    .nxl-container {
        margin-left: 0 !important;
    }
    .footer {
        left: 0 !important;
    }
}

        @media (max-width: 576px) {
            .card-stat { padding: 1rem; }
            .icon-round { min-width: 40px; height: 40px; margin-right: 10px; font-size: 1rem; }
            h4 { font-size: 1.1rem; }
            .section-header { font-size: 10px; }
        }

        .section-header {
            font-size: 11px;
            font-weight: 800;
            color: #a3aed0;
            margin: 25px 0 15px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
        }
        .section-header::after { content: ""; height: 1px; flex-grow: 1; background: #e2e8f0; margin-left: 15px; }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            
            <div class="mb-4 px-2">
                <h2 class="fw-bolder h3 mb-1">Dashboard</h2>
                <p class="text-muted small">Welcome back, <?= htmlspecialchars($username) ?></p>
            </div>

            <div class="section-header px-2">Sales Leads Status</div>
            <div class="row g-3 mb-4">
                <?php
                $leadsItems = [
                    ['Total', $counts['total'] ?? 0, 'bi-people-fill', '#eef2ff', '#4361ee', 'leads.php'],
                    ['Confirm', $counts['confirm'] ?? 0, 'bi-check-circle-fill', '#ecfdf5', '#10b981', 'leads.php?status=Confirm'],
                    ['Running', $counts['running'] ?? 0, 'bi-play-fill', '#cfe2ff', '#084298', 'leads.php?status=Running'],
                    ['Pending', $counts['pending'] ?? 0, 'bi-clock-history', '#fffbeb', '#f59e0b', 'leads.php?status=Pending'],
                    ['Dead', $counts['dead'] ?? 0, 'bi-x-octagon-fill', '#fef2f2', '#ef4444', 'leads.php?status=Dead']
                ];
                foreach ($leadsItems as $l): ?>
                    <div class="col-6 col-md-4 col-lg">
                        <a href="<?= $l[5] ?>" class="card-stat">
                            <div class="icon-round" style="background: <?= $l[3] ?>; color: <?= $l[4] ?>;"><i class="bi <?= $l[2] ?>"></i></div>
                            <div class="overflow-hidden">
                                <h4 class="fw-bold mb-0"><?= number_format($l[1]) ?></h4>
                                <small class="text-muted fw-bold d-block text-truncate" style="font-size:10px;"><?= $l[0] ?></small>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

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
                            <div class="icon-round" style="background: <?= $ts[3] ?>; color: <?= $ts[4] ?>;"><i class="bi <?= $ts[2] ?>"></i></div>
                            <div class="overflow-hidden">
                                <h4 class="fw-bold mb-0"><?= number_format($ts[1]) ?></h4>
                                <small class="text-muted fw-bold d-block text-truncate" style="font-size:10px;"><?= $ts[0] ?></small>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($role === 'admin'): ?>
            <div class="row mb-4 px-2">
                <div class="col-lg-8 mb-4 mb-lg-0">
                    <div class="d-flex align-items-center justify-content-between mt-0 mb-3 section-header" style="text-transform: none;">
                        <span class="text-uppercase">Leads Trend Report (<?= $salesFilterTitle ?>)</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="?sales_range=1m" class="btn <?= $salesRange === '1m' ? 'btn-primary' : 'btn-outline-primary' ?>">1 Month</a>
                            <a href="?sales_range=6m" class="btn <?= $salesRange === '6m' ? 'btn-primary' : 'btn-outline-primary' ?>">6 Months</a>
                            <a href="?sales_range=1y" class="btn <?= $salesRange === '1y' ? 'btn-primary' : 'btn-outline-primary' ?>">1 Year</a>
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
                    <div class="d-flex align-items-center justify-content-between mt-0 mb-3 section-header" style="text-transform: none;">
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
                                    <div class="fw-bold text-dark small text-truncate" style="max-width: 150px;"><?= htmlspecialchars($task['task_title']) ?></div>
                                    <small class="text-muted">ID: #<?= $task['id'] ?></small>
                                </td>
                                <td class="hide-mobile">
                                    <span class="badge bg-soft-primary text-primary"><?= htmlspecialchars($task['assigned_to_name'] ?? 'N/A') ?></span>
                                </td>
                                <td><span class="badge <?= $badgeColor ?> rounded-pill" style="font-size: 9px;"><?= strtoupper($task['status']) ?></span></td>
                                <td class="text-end pe-4 small text-muted"><?= date('h:i A', strtotime($task['created_at'])) ?></td>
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
    <?php if ($role === 'admin'): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!empty($salesLabels)): ?>
            const labels = <?= json_encode($salesLabels, JSON_UNESCAPED_SLASHES) ?>;
            const pendingData = <?= json_encode($pendingData, JSON_UNESCAPED_SLASHES) ?>;
            const runningData = <?= json_encode($runningData, JSON_UNESCAPED_SLASHES) ?>;
            const confirmData = <?= json_encode($confirmData, JSON_UNESCAPED_SLASHES) ?>;
            const deadData    = <?= json_encode($deadData, JSON_UNESCAPED_SLASHES) ?>;
            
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
                                <?= (int)($counts['pending'] ?? 0) ?>, 
                                <?= (int)($counts['running'] ?? 0) ?>, 
                                <?= (int)($counts['confirm'] ?? 0) ?>, 
                                <?= (int)($counts['dead'] ?? 0) ?>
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