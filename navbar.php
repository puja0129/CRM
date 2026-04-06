<?php
require_once 'config.php';

$today = date('Y-m-d');
$role = $_SESSION['role'] ?? 'sales';
$user_id = $_SESSION['id'] ?? 0;

$where_status = " AND l.status NOT IN ('confirm', 'rejected', 'completed')";
$notifications = [];
$notifyCount = 0;

if ($user_id > 0) {
    if ($role === 'admin') {
        $sql = "SELECT l.id, l.company_name, l.person_name, l.mobile, 'Meeting' as type, l.meeting_datetime as time, u.username as staff 
                FROM leads l LEFT JOIN users u ON l.assigned_to = u.id 
                WHERE DATE(l.meeting_datetime) = ? $where_status
                UNION 
                SELECT l.id, l.company_name, l.person_name, l.mobile, 'Follow-up' as type, l.followup as time, u.username as staff 
                FROM leads l LEFT JOIN users u ON l.assigned_to = u.id 
                WHERE DATE(l.followup) = ? $where_status
                UNION
                SELECT t.id, t.task_title as company_name, 'Task' as person_name, '' as mobile, 'Daily Task' as type, t.task_date as time, u.username as staff
                FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id
                WHERE DATE(t.task_date) = ? AND t.status != 'Done'
                ORDER BY time ASC";
        $notif_stmt = $pdo->prepare($sql);
        $notif_stmt->execute([$today, $today, $today]);
    } else {
        $sql = "SELECT l.id, l.company_name, l.person_name, l.mobile, 'Meeting' as type, l.meeting_datetime as time, 'You' as staff 
                FROM leads l 
                WHERE DATE(l.meeting_datetime) = ? AND l.assigned_to = ? $where_status
                UNION 
                SELECT l.id, l.company_name, l.person_name, l.mobile, 'Follow-up' as type, l.followup as time, 'You' as staff 
                FROM leads l 
                WHERE DATE(l.followup) = ? AND l.assigned_to = ? $where_status
                UNION
                SELECT t.id, t.task_title as company_name, 'Task' as person_name, '' as mobile, 'Daily Task' as type, t.task_date as time, 'You' as staff
                FROM tasks t 
                WHERE DATE(t.task_date) = ? AND t.assigned_to = ? AND t.status != 'Done'
                ORDER BY time ASC";
        $notif_stmt = $pdo->prepare($sql);
        $notif_stmt->execute([$today, $user_id, $today, $user_id, $today, $user_id]);
    }
    $notifications = $notif_stmt->fetchAll();
    $notifyCount = count($notifications);
}
?>

<style>
    .nxl-header {
        position: fixed;
        top: 0;
        right: 0;
        left: 260px;
        height: 80px;
        z-index: 1040; /* Ensure it stays above main content but allows sidebar dropdowns */
        background: #fff;
        border-bottom: 1px solid #f1f3f9;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        padding: 0 25px;
    }

    .header-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
    }

    @media (max-width: 991px) {
        .nxl-header {
            left: 0 !important;
            width: 100% !important;
        }
    }

    body.sidebar-hidden .nxl-header {
        left: 0 !important;
    }

    .bg-soft-primary { background-color: rgba(67, 97, 238, 0.1); color: #4361ee; }
    .bg-soft-danger { background-color: rgba(239, 68, 68, 0.1); color: #ef4444; }
    .fs-10 { font-size: 10px; }
    .fs-11 { font-size: 11px; }
    .fs-12 { font-size: 12px; }

    /* Higher z-index for dropdowns so they aren't blocked in mobile view */
    .dropdown-menu {
        border: none;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1) !important;
        z-index: 3000 !important;
    }
</style>

<header class="nxl-header">
    <div class="header-wrapper">
        <div class="header-left d-flex align-items-center gap-3">
            <a href="javascript:void(0);" id="sidebar-toggle-btn" class="text-decoration-none">
                <i class="bi bi-list fs-4 text-dark"></i>
            </a>
        </div>

        <div class="header-right ms-auto">
            <div class="d-flex align-items-center">
                
                <div class="dropdown nxl-h-item">
                    <a class="nxl-head-link me-3 position-relative" data-bs-toggle="dropdown" href="#" role="button" data-bs-auto-close="outside" style="padding: 5px;">
                        <i class="bi bi-bell fs-5 text-dark"></i>
                        <?php if ($notifyCount > 0): ?>
                            <span class="position-absolute badge rounded-pill bg-danger" 
                                  style="top: -2px; right: -2px; font-size: 8px; padding: 2px 4px; min-width: 14px; height: 14px; display: flex; align-items: center; justify-content: center; border: 1px solid white;">
                                <?= $notifyCount ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    
                    <div class="dropdown-menu dropdown-menu-end nxl-h-dropdown shadow-lg border-0" style="width: 350px !important;">
                        <div class="dropdown-header d-flex align-items-center justify-content-between border-bottom py-3">
                            <h6 class="mb-0 text-dark fw-bold">Today's Reminders</h6>
                            <span class="badge bg-soft-primary text-primary px-2"><?= $notifyCount ?> Items</span>
                        </div>
                        
                        <div class="dropdown-body p-0" style="max-height: 450px; overflow-y: auto;">
                            <?php if ($notifyCount > 0): ?>
                                <?php foreach ($notifications as $n): ?>
                                    <div class="dropdown-item px-3 py-3 border-bottom">
                                        <div class="d-flex align-items-start">
                                            <?php
                                                // Dynamic colors and icons based on type
                                                if($n['type'] == 'Meeting') {
                                                    $bg = 'success'; $icon = 'calendar-check'; $link = "view-lead.php?id=" . $n['id'];
                                                } elseif($n['type'] == 'Follow-up') {
                                                    $bg = 'warning'; $icon = 'telephone-outbound'; $link = "view-lead.php?id=" . $n['id'];
                                                } else {
                                                    $bg = 'info'; $icon = 'check2-square'; $link = "tasks.php";
                                                }
                                            ?>
                                            <div class="avatar-text bg-soft-<?= $bg ?> text-<?= $bg ?> me-3 flex-shrink-0" style="width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 8px;">
                                                <i class="bi bi-<?= $icon ?>" style="font-size: 16px;"></i>
                                            </div>
                                            
                                            <div class="flex-grow-1" style="min-width: 0;">
                                                <div class="text-dark fw-bold fs-12 text-truncate"><?= htmlspecialchars($n['company_name']) ?></div>
                                                <div class="fs-11 text-muted text-truncate"><?= htmlspecialchars($n['person_name']) ?></div>
                                                
                                                <?php if(!empty($n['mobile'])): ?>
                                                    <div class="fs-11 fw-bold text-primary mt-1">
                                                        <i class="bi bi-telephone me-1"></i> <?= htmlspecialchars($n['mobile']) ?>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="d-flex align-items-center mt-1 flex-wrap">
                                                    <span class="badge bg-light text-dark border fs-10 py-0 px-1 me-2"><?= $n['type'] ?></span>
                                                    <span class="fs-11 text-muted"><i class="bi bi-clock me-1"></i><?= date('h:i A', strtotime($n['time'])) ?></span>
                                                    
                                                    <?php if($role === 'admin'): ?>
                                                        <span class="fs-11 text-primary fw-bold ms-2"> | <i class="bi bi-person ms-1"></i> <?= htmlspecialchars($n['staff'] ?? 'User') ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <a href="<?= $link ?>" class="btn btn-sm btn-icon btn-light border ms-2" title="View Details">
                                                <i class="bi bi-eye fs-11 text-primary"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="py-5 text-center">
                                    <i class="bi bi-bell-slash text-muted mb-2" style="font-size: 24px;"></i>
                                    <div class="fs-12 text-muted">No reminders for today.</div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="dropdown-footer text-center p-2 border-top">
                            <a href="leads.php" class="fs-12 fw-bold text-primary text-decoration-none">View All Leads <i class="bi bi-chevron-right ms-1"></i></a>
                        </div>
                    </div>
                </div>

                <div class="dropdown nxl-h-item ms-2">
                    <a href="javascript:void(0);" class="nxl-head-link d-flex align-items-center gap-2 p-1" data-bs-toggle="dropdown" role="button">
                        <div class="position-relative">
                            <img src="assets/images/avatar/1.png" alt="user" class="img-fluid rounded-circle border border-2 border-white shadow-sm" style="width: 35px; height: 35px; object-fit: cover;" />
                            <span class="position-absolute bottom-0 end-0 p-1 bg-success border border-2 border-white rounded-circle" style="width: 10px; height: 10px;"></span>
                        </div>
                        <div class="d-none d-sm-block text-start">
                            <p class="mb-0 text-dark fw-bold fs-12" style="line-height: 1;"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></p>
                            <span class="text-muted fs-10 text-uppercase fw-semibold" style="letter-spacing: 0.5px;"><?= strtoupper($role) ?></span>
                        </div>
                        <i class="bi bi-chevron-down fs-10 text-muted ms-1"></i>
                    </a>
                    
                    <div class="dropdown-menu dropdown-menu-end nxl-h-dropdown nxl-user-dropdown border-0 shadow-lg p-0 mt-2" style="min-width: 250px; border-radius: 12px; overflow: hidden;">
                        <div class="p-4 text-center bg-light border-bottom">
                            <div class="position-relative d-inline-block mb-2">
                                <img src="assets/images/avatar/1.png" alt="user" class="img-fluid rounded-circle border border-3 border-white shadow-sm" style="width: 65px; height: 65px;" />
                            </div>
                            <h6 class="text-dark fw-bold mb-0 mt-2"><?= htmlspecialchars($_SESSION['username'] ?? 'User Account') ?></h6>
                            <p class="text-muted fs-11 mb-2"><?= htmlspecialchars($_SESSION['email'] ?? 'VTL CRM Member') ?></p>
                            <span class="badge bg-soft-primary text-primary fs-9 fw-bold px-3 py-1 text-uppercase rounded-pill">
                                <i class="bi bi-shield-check me-1"></i> <?= $role ?> Access
                            </span>
                        </div>

                        <div class="p-2">
                            <div class="dropdown-divider opacity-50 my-2"></div>
                            <a href="logout.php" class="dropdown-item d-flex align-items-center rounded-2 py-2 px-3 text-danger transition-all bg-soft-danger-hover">
                                <div class="bg-soft-danger text-danger rounded-2 me-3 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                    <i class="bi bi-box-arrow-right fs-14"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="fs-12 fw-bold text-uppercase" style="letter-spacing: 0.5px;">Sign Out</span>
                                    <p class="fs-10 text-muted mb-0" style="line-height: 1;">End your session</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>