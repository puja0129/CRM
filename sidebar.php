<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Path prefix is now handled globally in functions.php
if (!isset($path_prefix)) {
    $path_prefix = '';
}

if (function_exists('getUserRole')) {
    $user_role = strtolower(getUserRole() ?? '');
} else {
    $user_role = strtolower($_SESSION['role'] ?? 'sales');
}

$current_page = basename($_SERVER['PHP_SELF']);
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

<style>
    :root {
        --crm-primary: #4361ee;
        --crm-primary-light: #eef2ff;
        --sidebar-bg: #ffffff;
        --text-muted: #64748b;
        --sidebar-width: 260px;
    }

    /* 1. Sidebar Base - High Z-Index & Interactive */
    .nxl-navigation {
        background: var(--sidebar-bg) !important;
        box-shadow: 4px 0 10px rgba(0, 0, 0, 0.05);
        border-right: 1px solid #f1f3f9;
        height: 100vh;
        width: var(--sidebar-width) !important;
        position: fixed;
        left: 0;
        top: 0;
        z-index: 2005 !important;
        overflow-x: hidden;
        overflow-y: auto;
        transition: all 0.3s ease-in-out;
        pointer-events: auto !important;
    }

    /* FIX: Force submenu visibility when active in any mode (Inspect/Mobile) */
    .nxl-item.active>.nxl-submenu {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }

    html.minimenu .nxl-navigation,
    .nxl-navigation {
        width: var(--sidebar-width) !important;
    }

    html.minimenu .nxl-navigation .nxl-mtext,
    html.minimenu .nxl-navigation .nxl-arrow,
    html.minimenu .nxl-navigation .nxl-caption,
    html.minimenu .nxl-navigation .logo-lg {
        display: inline-block !important;
        opacity: 1 !important;
        visibility: visible !important;
    }

    html.minimenu .nxl-navigation .logo-sm {
        display: none !important;
    }

    /* Desktop Toggle Logic */
    @media (min-width: 992px) {
        body.sidebar-hidden .nxl-navigation {
            left: calc(-1 * var(--sidebar-width)) !important;
        }

        body.sidebar-hidden .nxl-header {
            left: 0 !important;
        }

        body.sidebar-hidden .nxl-container {
            margin-left: 0 !important;
        }
    }

    /* 2. Mobile Slide-in Logic */
    @media (max-width: 991px) {
        .nxl-navigation {
            left: calc(-1 * var(--sidebar-width)) !important;
        }

        .nxl-navigation.active {
            left: 0 !important;
            box-shadow: 10px 0 30px rgba(0, 0, 0, 0.15) !important;
        }

        .nxl-container {
            margin-left: 0 !important;
        }
    }

    #sidebar-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.4);
        z-index: 2000;
        backdrop-filter: blur(2px);
    }

    #sidebar-overlay.active {
        display: block;
    }

    .m-header {
        background: #fff;
        border-bottom: 1px solid #f1f5f9;
        height: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 10px;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .logo-lg {
        width: auto;
        max-width: 220px;
        height: auto;
        display: block;
    }

    .nxl-navbar {
        padding: 15px 0;
        list-style: none;
        margin: 0;
    }

    .nxl-item {
        margin: 2px 15px;
        position: relative;
    }

    .nxl-link {
        border-radius: 8px;
        padding: 12px 15px;
        color: var(--text-muted) !important;
        font-weight: 500;
        display: flex;
        align-items: center;
        text-decoration: none !important;
        font-size: 14px;
        transition: 0.2s;
        white-space: nowrap;
        cursor: pointer !important;
        position: relative;
        z-index: 2010;
    }

    .nxl-item:hover>.nxl-link,
    .nxl-item.active>.nxl-link {
        background: var(--crm-primary-light) !important;
        color: var(--crm-primary) !important;
    }

    .nxl-micon {
        min-width: 30px;
        font-size: 1.2rem;
    }

    .nxl-arrow {
        margin-left: auto;
        font-size: 0.8rem;
        transition: transform 0.3s;
    }

    .nxl-submenu {
        list-style: none;
        padding-left: 0;
        display: none;
        background: #fafbff;
        border-radius: 0 0 8px 8px;
    }

    .nxl-submenu .nxl-link {
        padding: 10px 15px 10px 50px;
    }

    .nxl-item.active .nxl-arrow {
        transform: rotate(90deg);
    }

    .support-card {
        background: #f8faff;
        margin: 20px 15px;
        border: none;
        border-radius: 12px;
    }
</style>

<nav class="nxl-navigation" id="main-navigation">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="<?php echo $path_prefix; ?>dashboard.php" class="b-brand">
                <img src="<?php echo $path_prefix; ?>img/logo1.jpg" alt="Logo" class="logo-lg" />
            </a>
        </div>

        <div class="navbar-content">
            <ul class="nxl-navbar">
                <!-- Dashboard -->
                <?php if ($user_role !== 'tech'): ?>
                    <li class="nxl-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>dashboard.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-speedometer2"></i></span>
                            <span class="nxl-mtext">Dashboard</span>
                        </a>
                    </li>
                <?php endif; ?>

                <!-- SALES MODULE: Admin, Sales & Manager -->
                <?php if ($user_role === 'admin' || $user_role === 'sales' || $user_role === 'manager'): ?>
                    <?php $is_lead_active = in_array($current_page, ['leads.php', 'lead-add.php', 'view-lead.php', 'leads-kanban.php']); ?>
                    <li class="nxl-item nxl-hasmenu <?php echo $is_lead_active ? 'active' : ''; ?>" <?php if ($is_lead_active)
                               echo 'style="display:block;"'; ?>>
                        <a href="javascript:void(0);" class="nxl-link" onclick="toggleSub(this)">
                            <span class="nxl-micon"><i class="bi bi-person-badge"></i></span>
                            <span class="nxl-mtext">Leads</span>
                            <span class="nxl-arrow"><i class="bi bi-chevron-right"></i></span>
                        </a>
                        <ul class="nxl-submenu" <?php if ($is_lead_active)
                            echo 'style="display:block;"'; ?>>
                            <li><a class="nxl-link <?php echo ($current_page == 'leads.php') ? 'fw-bold text-primary' : ''; ?>" href="<?php echo $path_prefix; ?>leads.php"><i
                                        class="bi bi-list-ul me-2"></i>Leads List</a></li>
                            <li><a class="nxl-link <?php echo ($current_page == 'leads-kanban.php') ? 'fw-bold text-primary' : ''; ?>" href="<?php echo $path_prefix; ?>leads-kanban.php"><i
                                        class="bi bi-kanban me-2 text-primary"></i>Kanban Board</a></li>
                            <li><a class="nxl-link" href="<?php echo $path_prefix; ?>lead-add.php"><i
                                        class="bi bi-plus-circle me-2"></i>Create New</a></li>
                        </ul>
                    </li>

                    <?php $is_pkg_active = in_array($current_page, ['package.php', 'package-add.php']); ?>
                    <li class="nxl-item nxl-hasmenu <?php echo $is_pkg_active ? 'active' : ''; ?>">
                        <a href="javascript:void(0);" class="nxl-link" onclick="toggleSub(this)">
                            <span class="nxl-micon"><i class="bi bi-archive"></i></span>
                            <span class="nxl-mtext">Packages</span>
                            <span class="nxl-arrow"><i class="bi bi-chevron-right"></i></span>
                        </a>
                        <ul class="nxl-submenu" <?php if ($is_pkg_active)
                            echo 'style="display:block;"'; ?>>
                            <li><a class="nxl-link" href="<?php echo $path_prefix; ?>package.php"><i
                                        class="bi bi-box-seam me-2"></i>All Packages</a></li>
                            <li><a class="nxl-link" href="<?php echo $path_prefix; ?>package-add.php"><i
                                        class="bi bi-plus-square me-2"></i>Add New</a></li>
                        </ul>
                    </li>

                    <li class="nxl-item <?php echo ($current_page == 'quotation-list.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>quotation-list.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-receipt"></i></span>
                            <span class="nxl-mtext">Quotations</span>
                        </a>
                    </li>

                    <li class="nxl-item <?php echo ($current_page == 'task-daily.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>task-daily.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-calendar-check text-success"></i></span>
                            <span class="nxl-mtext">Task Daily</span>
                        </a>
                    </li>
                <?php endif; ?>

                <!-- TECH MODULE: Tech Manager, Tech -->
                <?php if ($user_role === 'tech' || $user_role === 'tm'): ?>
                    <li class="nxl-item <?php echo ($current_page == 'task-daily.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>task-daily.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-calendar-check text-success"></i></span>
                            <span class="nxl-mtext">Task Daily</span>
                        </a>
                    </li>
                <?php endif; ?>

                <!-- TECH MODULE: Admin, Tech Manager, Tech, Sales, Manager -->
                <?php if ($user_role !== 'hr'): ?>
                    <?php $is_task_active = in_array($current_page, ['tasks.php', 'tasks-add.php']); ?>
                    <li class="nxl-item nxl-hasmenu <?php echo $is_task_active ? 'active' : ''; ?>">
                        <a href="javascript:void(0);" class="nxl-link" onclick="toggleSub(this)">
                            <span class="nxl-micon"><i class="bi bi-check2-circle"></i></span>
                            <span class="nxl-mtext">Task Pipeline</span>
                            <span class="nxl-arrow"><i class="bi bi-chevron-right"></i></span>
                        </a>
                        <ul class="nxl-submenu" <?php if ($is_task_active)
                            echo 'style="display:block;"'; ?>>
                            <li><a class="nxl-link" href="<?php echo $path_prefix; ?>tasks.php"><i
                                        class="bi bi-list-task me-2"></i>Tasks List</a></li>
                            <li><a class="nxl-link" href="<?php echo $path_prefix; ?>tasks-add.php"><i
                                        class="bi bi-plus-circle-dotted me-2"></i>Create Task</a></li>
                        </ul>
                    </li>
                <?php endif; ?>


                <!-- SYSTEM DATA: Admin, Sales & Manager -->
                <?php if ($user_role === 'admin' || $user_role === 'sales' || $user_role === 'manager'): ?>
                    <li class="nxl-item <?php echo ($current_page == 'data.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>data.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-database-gear"></i></span>
                            <span class="nxl-mtext">System Data</span>
                        </a>
                    </li>
                <?php endif; ?>

                <!-- USERS: Admin, Tech Manager & Manager -->
                <?php if ($user_role === 'admin' || $user_role === 'tm' || $user_role === 'manager'): ?>
                    <li
                        class="nxl-item <?php echo in_array($current_page, ['user-index.php', 'user-view.php', 'user-edit.php', 'user-delete.php']) ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>user-index.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-people-fill"></i></span>
                            <span class="nxl-mtext">Users</span>
                        </a>
                    </li>
                <?php endif; ?>
 
                <!-- MEETINGS: Admin, Manager, Sales -->
                <?php if ($user_role === 'admin' || $user_role === 'manager' || $user_role === 'sales'): ?>
                    <?php $is_meeting_active = (strpos($_SERVER['REQUEST_URI'], 'meetings.php') !== false || strpos($_SERVER['REQUEST_URI'], 'meeting-calendar.php') !== false); ?>
                    <li class="nxl-item nxl-hasmenu <?php echo $is_meeting_active ? 'active' : ''; ?>">
                        <a href="javascript:void(0);" class="nxl-link" onclick="toggleSub(this)">
                            <span class="nxl-micon"><i class="bi bi-calendar-event text-danger"></i></span>
                            <span class="nxl-mtext">Meetings</span>
                            <span class="nxl-arrow"><i class="bi bi-chevron-right"></i></span>
                        </a>
                        <ul class="nxl-submenu" <?php if ($is_meeting_active) echo 'style="display:block;"'; ?>>
                            <li><a class="nxl-link" href="<?php echo $path_prefix; ?>meetings.php"><i class="bi bi-list-ul me-2"></i>Meetings List</a></li>
                            <li><a class="nxl-link" href="<?php echo $path_prefix; ?>meeting-calendar.php"><i class="bi bi-calendar3 me-2"></i>Calendar View</a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- INTERNAL CHAT: Everyone -->
                <li
                    class="nxl-item <?php echo (strpos($_SERVER['REQUEST_URI'], '/chat-system/') !== false) ? 'active' : ''; ?>">
                    <a href="<?php echo $path_prefix; ?>chat-system/index.php" class="nxl-link">
                        <span class="nxl-micon"><i class="bi bi-chat-dots-fill text-primary"></i></span>
                        <span class="nxl-mtext">Internal Chat</span>
                    </a>
                </li>


                <!-- HR MODULE: Admin & HR -->
                <?php if ($user_role === 'admin' || $user_role === 'hr'): ?>
                    <li class="px-4 text-muted text-uppercase fw-bold"
                        style="font-size: 0.75rem; margin-top: 15px; margin-bottom: 5px; letter-spacing: 1px;">HR Module
                    </li>

                    <li class="nxl-item <?php echo ($current_page == 'employees.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>hr/employees.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-people"></i></span>
                            <span class="nxl-mtext">Employees</span>
                        </a>
                    </li>
                    <li class="nxl-item <?php echo ($current_page == 'hr-view.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>hr/hr-view.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-person-lines-fill"></i></span>
                            <span class="nxl-mtext">Staff Directory</span>
                        </a>
                    </li>
                    <li class="nxl-item <?php echo ($current_page == 'candidates.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>hr/candidates.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-briefcase"></i></span>
                            <span class="nxl-mtext">Candidates</span>
                        </a>
                    </li>
                    <li class="nxl-item <?php echo ($current_page == 'hr-email.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>hr/hr-email.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-envelope"></i></span>
                            <span class="nxl-mtext">Communications</span>
                        </a>
                    </li>
                    <li
                        class="nxl-item <?php echo (strpos($_SERVER['REQUEST_URI'], 'payslips') !== false) ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>hr/payslips/index.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-file-earmark-spreadsheet"></i></span>
                            <span class="nxl-mtext">Pay Slips</span>
                        </a>
                    </li>
                    <li class="nxl-item <?php echo ($current_page == 'hr-templates.php') ? 'active' : ''; ?>">
                        <a href="<?php echo $path_prefix; ?>hr/hr-templates.php" class="nxl-link">
                            <span class="nxl-micon"><i class="bi bi-file-earmark-text"></i></span>
                            <span class="nxl-mtext">Email Formats</span>
                        </a>
                    </li>
                <?php endif; ?>


                <div class="card text-center support-card shadow-sm">
                    <div class="card-body p-3">
                        <i class="bi bi-lightning-charge-fill text-warning fs-2 mb-2"></i>
                        <h6 class="mb-1">VTL CRM</h6>
                        <a href="https://vibetechlabs.com/" target="_blank"
                            class="btn btn-sm btn-primary w-100">Support</a>
                    </div>
                </div>
        </div>
    </div>
</nav>

<div id="sidebar-overlay"></div>

<script>
    // FIX: Updated logic to explicitly set display style for Mobile/Inspect mode
    function toggleSub(element) {
        const parent = element.parentElement;
        const submenu = parent.querySelector('.nxl-submenu');

        // Toggle active class
        const isActive = parent.classList.toggle('active');

        if (submenu) {
            // Explicitly handle display to override theme-level hidden states
            submenu.style.display = isActive ? 'block' : 'none';
        }

        // Close other open menus
        document.querySelectorAll('.nxl-hasmenu').forEach(item => {
            if (item !== parent) {
                item.classList.remove('active');
                const otherSub = item.querySelector('.nxl-submenu');
                if (otherSub) otherSub.style.display = 'none';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.querySelector('.nxl-navigation');
        const toggleBtn = document.getElementById('sidebar-toggle-btn');
        const overlay = document.getElementById('sidebar-overlay');
        const htmlTag = document.documentElement;

        function forceFullSidebar() {
            if (htmlTag.classList.contains('minimenu')) {
                htmlTag.classList.remove('minimenu');
            }
        }

        forceFullSidebar();
        window.addEventListener('resize', forceFullSidebar);

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const isMobile = window.innerWidth < 992;
                if (isMobile) {
                    sidebar.classList.toggle('active');
                    if (overlay) overlay.classList.toggle('active', sidebar.classList.contains('active'));
                } else {
                    document.body.classList.toggle('sidebar-hidden');
                }
            });
        }

        if (overlay) {
            overlay.addEventListener('click', function () {
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
        }
    });
</script>