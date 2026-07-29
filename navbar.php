<?php
require_once 'config.php';
?>
<!-- SweetAlert2 for Global Notifications -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- New Global CRM Responsive CSS -->
<link rel="stylesheet" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>assets/css/crm-responsive.css">
<?php

$today = date('Y-m-d');
$role = $_SESSION['role'] ?? 'sales';
$user_id = $_SESSION['id'] ?? 0;

// Path prefix is now handled globally in functions.php
if (!isset($path_prefix)) {
    $path_prefix = '';
}

// Centralized Notification Logic
include_once $path_prefix . 'notification_count.php';

$userAvatar = $_SESSION['avatar'] ?? '';
$hasCustomAvatar = false;

if (!empty($userAvatar)) {
    // 1. Check if the file exists directly relative to the root directory
    if (file_exists(__DIR__ . '/' . $userAvatar)) {
        $finalAvatar = $path_prefix . $userAvatar;
        $hasCustomAvatar = true;
    }
    // 2. Check if it's a chat-system upload and exists there
    elseif (strpos($userAvatar, 'uploads/') === 0 && file_exists(__DIR__ . '/chat-system/' . $userAvatar)) {
        $finalAvatar = $path_prefix . 'chat-system/' . $userAvatar;
        $hasCustomAvatar = true;
    }
}
$userInitial = strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1));
?>

<script>
    (function () {
        const savedTheme = localStorage.getItem('vtl_theme') || 'system';
        if (savedTheme === 'system') {
            const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        } else {
            document.documentElement.setAttribute('data-theme', savedTheme);
        }
    })();

    window.confirmAction = function(e, options) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        const title = options.title || 'Are you sure?';
        const text = options.text || "This action cannot be undone.";
        const icon = options.icon || 'warning';
        const confirmText = options.confirmText || 'Yes, proceed';
        const cancelText = options.cancelText || 'Cancel';
        const confirmColor = options.confirmColor || '#ef4444';
        const cancelColor = options.cancelColor || '#6c757d';

        Swal.fire({
            title: title,
            text: text,
            icon: icon,
            showCancelButton: true,
            confirmButtonColor: confirmColor,
            cancelButtonColor: cancelColor,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            background: '#fff',
            customClass: {
                popup: 'rounded-4 shadow-lg'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                if (typeof options.onConfirm === 'function') {
                    options.onConfirm();
                } else if (options.type === 'link') {
                    window.location.href = options.target;
                } else if (options.type === 'form') {
                    const form = typeof options.target === 'string' ? document.getElementById(options.target) : options.target;
                    if (form) {
                        form.submit();
                    }
                } else if (options.type === 'ajax') {
                    if (window.jQuery) {
                        window.jQuery.ajax({
                            url: options.target,
                            type: options.ajaxMethod || 'POST',
                            data: options.ajaxData || {},
                            success: function(res) {
                                const trimmed = typeof res === 'string' ? res.trim() : res;
                                if (trimmed === 'success' || (res && res.success)) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: options.successTitle || 'Success',
                                        text: options.successText || 'Action completed successfully.',
                                        showConfirmButton: false,
                                        timer: 1500
                                    }).then(() => {
                                        if (options.onSuccess) {
                                            options.onSuccess(res);
                                        } else {
                                            location.reload();
                                        }
                                    });
                                } else {
                                    Swal.fire('Error', res || 'Something went wrong', 'error');
                                }
                            },
                            error: function() {
                                Swal.fire('Error', 'Network or server error occurred.', 'error');
                            }
                        });
                    } else {
                        fetch(options.target, {
                            method: options.ajaxMethod || 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded'
                            },
                            body: new URLSearchParams(options.ajaxData || {})
                        })
                        .then(r => r.text())
                        .then(res => {
                            const trimmed = res.trim();
                            if (trimmed === 'success' || trimmed.includes('"success":true')) {
                                Swal.fire({
                                    icon: 'success',
                                    title: options.successTitle || 'Success',
                                    text: options.successText || 'Action completed successfully.',
                                    showConfirmButton: false,
                                    timer: 1500
                                }).then(() => {
                                    if (options.onSuccess) {
                                        options.onSuccess(res);
                                    } else {
                                        location.reload();
                                    }
                                });
                            } else {
                                Swal.fire('Error', res || 'Something went wrong', 'error');
                            }
                        })
                        .catch(() => {
                            Swal.fire('Error', 'Network or server error occurred.', 'error');
                        });
                    }
                }
            }
        });
    };
</script>

<header class="crm-top-navbar" id="crmTopNavbar">
    <?php
    $flash = getFlash();
    if ($flash):
        ?>
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                Swal.fire({
                    icon: '<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'success' ? 'success' : 'info') ?>',
                    title: '<?= addslashes($flash['msg']) ?>',
                    text: '<?= addslashes($flash['detail']) ?>',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true
                });
            });
        </script>
    <?php endif; ?>

    <!-- Navbar Left (Hamburger & Logo) -->
    <div class="navbar-left">
        <button type="button" class="hamburger-btn" id="crmSidebarToggle">
            <i class="bi bi-list"></i>
        </button>
        <!-- Optional brand in navbar, already in sidebar usually but good for mobile -->
        <a href="<?php echo $path_prefix; ?>dashboard.php" class="brand-wrap d-lg-none">

        </a>
    </div>



    <!-- Navbar Right (Actions) -->
    <div class="navbar-right">

        <!-- Leads Notification -->
        <?php if ($role !== 'tech'): ?>
            <div class="nav-item">
                <button type="button" class="nav-icon-btn crm-dropdown-toggle" data-target="leadsDropdown">
                    <i class="bi bi-person-vcard"></i>
                    <?php if ($leadNotifyCount > 0): ?>
                        <span class="nav-badge primary"><?= $leadNotifyCount ?></span>
                    <?php endif; ?>
                </button>
                <div class="crm-dropdown" id="leadsDropdown">
                    <div class="crm-dropdown-header">
                        <span class="crm-dropdown-title">Lead Reminders</span>
                    </div>
                    <div class="crm-dropdown-body">
                        <?php if (empty($leadDetails)): ?>
                            <div class="p-4 text-center text-muted" style="font-size:0.85rem;">No reminders for today</div>
                        <?php else: ?>
                            <?php foreach ($leadDetails as $ld):
                                $lTime = (!empty($ld['meeting_datetime']) && date('Y-m-d', strtotime($ld['meeting_datetime'])) == $today)
                                    ? date('h:i A', strtotime($ld['meeting_datetime']))
                                    : ((!empty($ld['followup']) && $ld['followup'] == $today) ? 'Follow-up' : 'Today');
                                $ldStatus = ucfirst($ld['status'] ?? '');
                                ?>
                                <button type="button" class="crm-dropdown-item w-100 text-start border-0 bg-transparent"
                                    onclick="openLeadReminderModal({
                                        id: <?= $ld['id'] ?>,
                                        company: '<?= addslashes(htmlspecialchars($ld['company_name'])) ?>',
                                        person: '<?= addslashes(htmlspecialchars($ld['person_name'])) ?>',
                                        mobile: '<?= addslashes(htmlspecialchars($ld['mobile'] ?? '')) ?>',
                                        status: '<?= addslashes($ldStatus) ?>',
                                        time: '<?= $lTime ?>',
                                        link: '<?= $path_prefix ?>view-lead.php?id=<?= $ld['id'] ?>'
                                    })">
                                    <div class="item-icon danger"><i class="bi bi-calendar-event"></i></div>
                                    <div class="item-content">
                                        <div class="item-title"><?= htmlspecialchars($ld['person_name'] ?: $ld['company_name']) ?></div>
                                        <div class="item-desc" style="display:flex;gap:8px;flex-wrap:wrap;">
                                            <span><i class="bi bi-building"></i> <?= htmlspecialchars($ld['company_name']) ?></span>
                                            <span><i class="bi bi-telephone"></i> <?= htmlspecialchars($ld['mobile'] ?? 'N/A') ?></span>
                                        </div>
                                        <div class="item-desc mt-1">
                                            <i class="bi bi-clock"></i> <?= $lTime ?>
                                            &nbsp;•&nbsp;
                                            <span class="badge rounded-pill" style="font-size:9px;background:#fee2e2;color:#dc2626;">#<?= $ld['id'] ?></span>
                                        </div>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="crm-dropdown-footer">
                        <a href="<?php echo $path_prefix; ?>leads.php">View All Leads</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Meetings Notification -->
        <?php if ($role !== 'tech'): ?>
            <div class="nav-item">
                <button type="button" class="nav-icon-btn crm-dropdown-toggle" data-target="meetingsDropdown">
                    <i class="bi bi-bell"></i>
                    <?php if ($meetingNotifyCount > 0): ?>
                        <span class="nav-badge danger"><?= $meetingNotifyCount ?></span>
                    <?php endif; ?>
                </button>
                <div class="crm-dropdown" id="meetingsDropdown">
                    <div class="crm-dropdown-header">
                        <span class="crm-dropdown-title">Meeting Reminders</span>
                    </div>
                    <div class="crm-dropdown-body">
                        <?php if (empty($meetingDetails)): ?>
                            <div class="p-4 text-center text-muted" style="font-size:0.85rem;">No meeting reminders</div>
                        <?php else: ?>
                            <?php foreach ($meetingDetails as $md): ?>
                                <button type="button" class="crm-dropdown-item w-100 text-start border-0 bg-transparent"
                                    onclick="openMeetingReminderModal({
                                        id: <?= $md['id'] ?>,
                                        title: '<?= addslashes(htmlspecialchars($md['title'])) ?>',
                                        company: '<?= addslashes(htmlspecialchars($md['company'])) ?>',
                                        person: '<?= addslashes(htmlspecialchars($md['person'])) ?>',
                                        mobile: '<?= addslashes(htmlspecialchars($md['mobile'] ?? '')) ?>',
                                        time: '<?= addslashes($md['time']) ?>',
                                        status: '<?= addslashes($md['status']) ?>',
                                        label: '<?= addslashes($md['reminder_label']) ?>',
                                        type: '<?= addslashes(htmlspecialchars($md['type'] ?? '')) ?>',
                                        address: '<?= addslashes(htmlspecialchars($md['address'] ?? '')) ?>'
                                    })">
                                    <div class="item-icon danger"><i class="bi bi-calendar-check"></i></div>
                                    <div class="item-content">
                                        <div class="item-title"><?= htmlspecialchars($md['person'] ?: $md['company']) ?></div>
                                        <div class="item-desc" style="display:flex;gap:8px;flex-wrap:wrap;">
                                            <span><i class="bi bi-building"></i> <?= htmlspecialchars($md['company']) ?></span>
                                            <span><i class="bi bi-telephone"></i> <?= htmlspecialchars($md['mobile'] ?: 'N/A') ?></span>
                                        </div>
                                        <div class="item-desc mt-1">
                                            <i class="bi bi-clock"></i> <?= $md['time'] ?>
                                            &nbsp;•&nbsp;
                                            <span class="badge rounded-pill" style="font-size:9px;background:#eef2ff;color:#4361ee;"><?= $md['reminder_label'] ?></span>
                                        </div>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="crm-dropdown-footer">
                        <a href="<?php echo $path_prefix; ?>meetings.php">View All Meetings</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tasks Notification -->
        <div class="nav-item">
            <button type="button" class="nav-icon-btn crm-dropdown-toggle" data-target="tasksDropdown">
                <i class="bi bi-check2-square"></i>
                <?php if ($taskNotifyCount > 0): ?>
                    <span class="nav-badge primary"><?= $taskNotifyCount ?></span>
                <?php endif; ?>
            </button>
            <div class="crm-dropdown" id="tasksDropdown">
                <div class="crm-dropdown-header">
                    <span class="crm-dropdown-title">Today's Tasks</span>
                </div>
                <div class="crm-dropdown-body">
                    <?php if (empty($taskDetails)): ?>
                        <div class="p-4 text-center text-muted" style="font-size:0.85rem;">No pending tasks for today</div>
                    <?php else: ?>
                        <?php foreach ($taskDetails as $td): ?>
                            <a href="<?php echo $path_prefix; ?>tasks.php" class="crm-dropdown-item">
                                <div class="item-icon primary"><i class="bi bi-list-check"></i></div>
                                <div class="item-content">
                                    <div class="item-title"><?= htmlspecialchars($td['task_title']) ?></div>
                                    <div class="item-desc"><i class="bi bi-calendar3"></i> Today</div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="crm-dropdown-footer">
                    <a href="<?php echo $path_prefix; ?>tasks.php">View All Tasks</a>
                </div>
            </div>
        </div>

        <!-- Chat Notification -->
        <div class="nav-item">
            <button type="button" class="nav-icon-btn crm-dropdown-toggle" data-target="chatDropdown">
                <i class="bi bi-chat-left-dots"></i>
                <span class="nav-badge success"
                    style="<?= ($chatNotifyCount > 0) ? '' : 'display:none;' ?>"><?= $chatNotifyCount ?></span>
            </button>
            <div class="crm-dropdown" id="chatDropdown">
                <div class="crm-dropdown-header">
                    <span class="crm-dropdown-title">Internal Chat</span>
                </div>
                <div class="crm-dropdown-body">
                    <?php if (empty($chatDetails)): ?>
                        <div class="p-4 text-center text-muted" style="font-size:0.85rem;">No new messages</div>
                    <?php else: ?>
                        <?php foreach ($chatDetails as $cd): ?>
                            <a href="<?php echo $path_prefix; ?>chat-system/index.php" class="crm-dropdown-item">
                                <div class="item-icon success p-0 overflow-hidden">
                                    <?php if (!empty($cd['sender_avatar'])): ?>
                                        <img src="<?= $path_prefix . 'chat-system/' . $cd['sender_avatar'] ?>"
                                            style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="bi bi-chat-dots"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="item-content">
                                    <div class="item-title"><?= htmlspecialchars($cd['sender_name']) ?></div>
                                    <div class="item-desc">
                                        <?= htmlspecialchars(mb_strimwidth(strip_tags($cd['message']), 0, 40, "...")) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="crm-dropdown-footer">
                    <a href="<?php echo $path_prefix; ?>chat-system/index.php">Open Chat System</a>
                </div>
            </div>
        </div>



        <!-- User Profile Dropdown -->
        <div class="nav-item">
            <button type="button" class="user-profile-btn crm-dropdown-toggle" data-target="profileDropdown">
                <?php if ($hasCustomAvatar): ?>
                    <img src="<?php echo $finalAvatar; ?>" class="user-avatar border border-2 border-white shadow-sm"
                        alt="User">
                <?php else: ?>
                    <div class="user-avatar border border-2 border-white shadow-sm"><?php echo $userInitial; ?></div>
                <?php endif; ?>
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></div>
                    <div class="user-role"><?= strtoupper($role) ?></div>
                </div>
                <i class="bi bi-chevron-down text-muted" style="font-size: 0.75rem; margin-left: 5px;"></i>
            </button>
            <div class="crm-dropdown profile-dropdown" id="profileDropdown">
                <div class="profile-dropdown-header">
                    <?php if ($hasCustomAvatar): ?>
                        <img src="<?php echo $finalAvatar; ?>"
                            class="user-avatar border border-2 border-white shadow-sm mx-auto mb-2" alt="User"
                            style="width: 60px; height: 60px;">
                    <?php else: ?>
                        <div class="user-avatar border border-2 border-white shadow-sm mx-auto mb-2"
                            style="width: 60px; height: 60px; font-size: 1.5rem;"><?php echo $userInitial; ?></div>
                    <?php endif; ?>
                    <h6><?= htmlspecialchars($_SESSION['username'] ?? 'User Account') ?></h6>
                    <p><?= htmlspecialchars($_SESSION['email'] ?? '') ?></p>
                    <span class="badge bg-soft-primary text-primary mt-1 px-3 py-1 text-uppercase rounded-pill"
                        style="font-size:0.7rem; background: #eef2ff;">
                        <i class="bi bi-shield-check me-1"></i> <?= str_replace('_', ' ', $role) ?> Access
                    </span>
                </div>
                <div class="py-2">
                    <a href="<?php echo $path_prefix; ?>user-edit.php?id=<?= $_SESSION['id'] ?>"
                        class="crm-dropdown-item">
                        <div class="item-icon" style="background: #eef2ff; color: #4361ee;"><i
                                class="bi bi-person-gear"></i></div>
                        <div class="item-content">
                            <div class="item-title">Edit Profile</div>
                            <div class="item-desc">Update your details</div>
                        </div>
                    </a>
                    <div class="dropdown-divider" style="height: 1px; background: #f1f5f9; margin: 8px 0;"></div>
                    <a href="<?php echo $path_prefix; ?>logout.php" class="crm-dropdown-item">
                        <div class="item-icon danger"><i class="bi bi-box-arrow-right"></i></div>
                        <div class="item-content">
                            <div class="item-title text-danger">Sign Out</div>
                            <div class="item-desc">End your session</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

    </div>
</header>

<!-- Strict Click-Only JavaScript for Navbar -->
<script>
    document.addEventListener("DOMContentLoaded", function () {

        const toggles = document.querySelectorAll(".crm-dropdown-toggle");

        toggles.forEach(function (toggle) {
            toggle.addEventListener("click", function (e) {
                e.stopPropagation();
                const targetId = this.getAttribute("data-target");
                const targetDropdown = document.getElementById(targetId);

                // Close all other dropdowns first
                document.querySelectorAll(".crm-dropdown").forEach(function (drop) {
                    if (drop.id !== targetId) {
                        drop.classList.remove("show");
                    }
                });
                document.querySelectorAll(".crm-dropdown-toggle").forEach(function (btn) {
                    if (btn !== toggle) {
                        btn.classList.remove("active");
                    }
                });

                // Toggle the clicked one
                if (targetDropdown) {
                    targetDropdown.classList.toggle("show");
                    this.classList.toggle("active");
                }
            });
        });

        // Close when clicking anywhere outside
        document.addEventListener("click", function (e) {
            if (!e.target.closest(".nav-item")) {
                document.querySelectorAll(".crm-dropdown").forEach(function (drop) {
                    drop.classList.remove("show");
                });
                document.querySelectorAll(".crm-dropdown-toggle").forEach(function (btn) {
                    btn.classList.remove("active");
                });
            }
        });

        // Mobile Sidebar Toggle
        const crmSidebarToggle = document.getElementById("crmSidebarToggle");
        if (crmSidebarToggle) {
            crmSidebarToggle.addEventListener("click", function (e) {
                e.stopPropagation();
                e.preventDefault();
                const sidebar = document.querySelector('.nxl-navigation');
                const overlay = document.getElementById('sidebar-overlay');
                const isMobile = window.innerWidth < 992;

                if (isMobile) {
                    if (sidebar) sidebar.classList.toggle('active');
                    if (overlay) overlay.classList.toggle('active', sidebar.classList.contains('active'));
                } else {
                    document.body.classList.toggle('sidebar-hidden');
                }
            });
        }

    });
</script>

<!-- Lead Reminder Detail Modal -->
<div class="modal fade" id="leadReminderModal" tabindex="-1" aria-labelledby="leadReminderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">

            <!-- Header -->
            <div class="modal-header border-0 pb-0" style="background:linear-gradient(135deg,#ef4444,#dc2626);padding:20px 24px 16px;">
                <div class="d-flex align-items-center gap-3 w-100">
                    <div style="width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-calendar-event text-white fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-white mb-0" id="leadReminderModalLabel">Lead Reminder</h6>
                        <small class="text-white" style="opacity:0.8;">Scheduled for today</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
                </div>
            </div>

            <!-- Body -->
            <div class="modal-body p-4">

                <!-- Lead Number Badge -->
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <span class="fw-bold text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px;">Lead Details</span>
                    <span id="lrm-lead-id" class="badge px-3 py-1 rounded-pill fw-bold" style="background:#fee2e2;color:#dc2626;font-size:12px;">--</span>
                </div>

                <!-- Info Cards -->
                <div class="d-flex flex-column gap-3">

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#eef2ff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-building text-primary"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Company</div>
                            <div id="lrm-company" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-person-fill text-success"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Person Name</div>
                            <div id="lrm-person" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#fff7ed;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-telephone-fill text-warning"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Phone Number</div>
                            <div id="lrm-mobile" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#fdf4ff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-clock-fill" style="color:#9333ea;"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Reminder Time</div>
                            <div id="lrm-time" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer border-0 pt-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                <a id="lrm-view-btn" href="#" class="btn btn-danger rounded-pill px-4 fw-bold">
                    <i class="bi bi-eye me-1"></i> View Full Lead
                </a>
            </div>

        </div>
    </div>
</div>

<script>
function openLeadReminderModal(data) {
    document.getElementById('lrm-lead-id').textContent = '#' + data.id;
    document.getElementById('lrm-company').textContent  = data.company  || 'N/A';
    document.getElementById('lrm-person').textContent   = data.person   || 'N/A';
    document.getElementById('lrm-mobile').textContent   = data.mobile   || 'N/A';
    document.getElementById('lrm-time').textContent     = data.time     || 'Today';
    document.getElementById('lrm-view-btn').href        = data.link     || '#';

    // Close any open navbar dropdown first
    document.querySelectorAll('.crm-dropdown').forEach(function(d) { d.classList.remove('show'); });
    document.querySelectorAll('.crm-dropdown-toggle').forEach(function(b) { b.classList.remove('active'); });

    var modal = new bootstrap.Modal(document.getElementById('leadReminderModal'));
    modal.show();
}
</script>

<!-- Meeting Reminder Detail Modal -->
<div class="modal fade" id="meetingReminderModal" tabindex="-1" aria-labelledby="meetingReminderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">

            <!-- Header -->
            <div class="modal-header border-0 pb-0" style="background:linear-gradient(135deg,#3b82f6,#2563eb);padding:20px 24px 16px;">
                <div class="d-flex align-items-center gap-3 w-100">
                    <div style="width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-calendar-check text-white fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-white mb-0" id="meetingReminderModalLabel">Meeting Reminder</h6>
                        <small id="mrm-label-tag" class="text-white" style="opacity:0.9;">Scheduled</small>
                    </div>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
                </div>
            </div>

            <!-- Body -->
            <div class="modal-body p-4">

                <!-- Header info badge -->
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span id="mrm-title" class="fw-bold text-dark fs-6 text-truncate" style="max-width:260px;">--</span>
                    <span id="mrm-meeting-id" class="badge px-3 py-1 rounded-pill fw-bold" style="background:#e0e7ff;color:#4361ee;font-size:12px;">#--</span>
                </div>

                <!-- Details List -->
                <div class="d-flex flex-column gap-3">

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#eef2ff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-building text-primary"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Company</div>
                            <div id="mrm-company" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#f0fdf4;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-person-fill text-success"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Person Name</div>
                            <div id="mrm-person" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#fff7ed;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-telephone-fill text-warning"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Client Phone Number</div>
                            <div id="mrm-mobile" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <div style="width:36px;height:36px;border-radius:10px;background:#fdf4ff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-clock-fill" style="color:#9333ea;"></i>
                        </div>
                        <div>
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;">Meeting Time</div>
                            <div id="mrm-time" class="fw-bold text-dark" style="font-size:14px;">--</div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer border-0 pt-0 px-4 pb-4 gap-2">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                <a href="<?php echo $path_prefix; ?>meetings.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                    <i class="bi bi-list-ul me-1"></i> View All Meetings
                </a>
            </div>

        </div>
    </div>
</div>

<script>
function openMeetingReminderModal(data) {
    document.getElementById('mrm-meeting-id').textContent = '#' + data.id;
    document.getElementById('mrm-title').textContent      = data.title   || 'Meeting';
    document.getElementById('mrm-company').textContent    = data.company || 'N/A';
    document.getElementById('mrm-person').textContent     = data.person  || 'N/A';
    document.getElementById('mrm-mobile').textContent     = data.mobile  || 'N/A';
    document.getElementById('mrm-time').textContent       = data.time + (data.label ? ' (' + data.label + ')' : '');
    document.getElementById('mrm-label-tag').textContent  = data.label   || data.status || 'Meeting';

    // Close any open navbar dropdown first
    document.querySelectorAll('.crm-dropdown').forEach(function(d) { d.classList.remove('show'); });
    document.querySelectorAll('.crm-dropdown-toggle').forEach(function(b) { b.classList.remove('active'); });

    var modal = new bootstrap.Modal(document.getElementById('meetingReminderModal'));
    modal.show();
}
</script>