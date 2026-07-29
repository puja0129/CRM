<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) { die("Access denied."); }

$current_user_id = $_SESSION['id'];

// Fetch users for assignment dropdown
if ($role === 'admin' || $role === 'manager') {
    $usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username ASC");
} else {
    $usersStmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
    $usersStmt->execute([$current_user_id]);
}
$usersList = $usersStmt->fetchAll(PDO::FETCH_ASSOC);


$lead = [];
$lead_id = 0;

if (isset($_POST['lead_id'])) {
    $lead_id = (int)$_POST['lead_id'];
} elseif (isset($_GET['id'])) {
    $lead_id = (int)$_GET['id'];
}

if ($lead_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM leads WHERE id = ?");
    $stmt->execute([$lead_id]);
    $lead = $stmt->fetch();
    if (!$lead) { die("Lead not found."); }
} else {
    header("Location: leads.php");
    exit;
}

// Update Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_lead'])) {
    $company_name     = trim($_POST['company_name'] ?? '');
    $person_name      = trim($_POST['person_name'] ?? '');
    $mobile           = trim($_POST['mobile'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $website          = trim($_POST['website'] ?? '');
    $meeting_address  = trim($_POST['meeting_address'] ?? '');
    $status           = trim($_POST['status'] ?? '');
    $remarks          = trim($_POST['remarks'] ?? '');
    $assigned_to      = (int)($_POST['assigned_to'] ?? $lead['assigned_to']);


    // Convert empty datetime strings to NULL for MySQL
    $followup_raw         = trim($_POST['followup'] ?? '');
    $meeting_datetime_raw = trim($_POST['meeting_datetime'] ?? '');
    $followup             = !empty($followup_raw) ? $followup_raw : null;
    $meeting_datetime     = !empty($meeting_datetime_raw) ? $meeting_datetime_raw : null;

    // Dynamic Notes handling
    $noteArray  = $_POST['note'] ?? [];
    $noteString = implode("\n", array_filter(array_map('trim', $noteArray)));

    $stmt = $pdo->prepare("UPDATE leads SET 
        company_name=?, person_name=?, mobile=?, email=?, website=?, followup=?, 
        meeting_datetime=?, meeting_address=?, status=?, note=?, remarks=?, assigned_to=? 
        WHERE id=?");
    
    $result = $stmt->execute([
        $company_name, $person_name, $mobile, $email, $website, $followup,
        $meeting_datetime, $meeting_address, $status, $noteString, $remarks, $assigned_to, $lead_id
    ]);


    if ($result) {
        header("Location: leads.php?success=Lead updated successfully");
    } else {
        header("Location: lead-edit.php?id=$lead_id&error=Update failed");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Lead | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root {
            --sidebar-width: 260px;
            --footer-height: 60px;
            --crm-bg: #f4f7fe;
        }

        body {
            background-color: var(--crm-bg);
            margin: 0;
        }

        .nxl-container {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            /* Footer na lidhe padding mandatory che */
            padding-bottom: var(--footer-height) !important;
        }

        .nxl-content {
            flex: 1 0 auto;
        }

        footer {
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
            .nxl-container { margin-left: 0 !important; }
            footer { width: 100% !important; }
        }
        /* FIXED FOOTER LOGIC END */
        .dynamic-row { display: flex; gap: 8px; margin-bottom: 10px; }
        .remove-btn { color: #ea5455; cursor: pointer; border: 1px solid #ea5455; background: #feeaea; border-radius: 4px; padding: 5px 10px; }
        .error-msg { color: #ea5455; font-size: 11px; margin-top: 4px; font-weight: 500; display: block; }
        .is-invalid-input { border-color: #ea5455 !important; }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title"><h5 class="m-b-10">Leads</h5></div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item">Edit Lead</li>
                    </ul>
                </div>
            </div>

            <div class="main-content">
                <div class="card stretch stretch-full shadow-sm">
                    <div class="card-body">
                        <form method="POST" id="leadForm">
                            <input type="hidden" name="lead_id" value="<?= $lead_id; ?>">
                            <input type="hidden" name="update_lead" value="1">

                            <div class="mb-5">
                                <h5 class="fw-bold mb-0">
                                    <span class="d-block mb-2 text-primary">Edit Lead Information :</span>
                                    <span class="fs-12 fw-normal text-muted">Modify the fields below to update the lead entry</span>
                                </h5>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">🏢 Company Name</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-briefcase"></i></div>
                                        <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($lead['company_name']); ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">👤 Person Name</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-user"></i></div>
                                        <input type="text" name="person_name" class="form-control" value="<?= htmlspecialchars($lead['person_name']); ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">📞 Mobile</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-phone"></i></div>
                                        <input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($lead['mobile']); ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">✉️ Email</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-mail"></i></div>
                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($lead['email']); ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">🌐 Website</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-globe"></i></div>
                                         <input type="text" name="website" class="form-control" value="<?= htmlspecialchars($lead['website'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">📅 Follow-up Date</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-calendar"></i></div>
                                         <?php
                                         $followupVal = (!empty($lead['followup']) && $lead['followup'] !== '0000-00-00 00:00:00') ? date('Y-m-d\TH:i', strtotime($lead['followup'])) : '';
                                         ?>
                                         <input type="datetime-local" name="followup" class="form-control" value="<?= $followupVal; ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">🕒 Meeting Date/Time</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-clock"></i></div>
                                         <?php
                                         $meetingVal = (!empty($lead['meeting_datetime']) && $lead['meeting_datetime'] !== '0000-00-00 00:00:00') ? date('Y-m-d\TH:i', strtotime($lead['meeting_datetime'])) : '';
                                         ?>
                                         <input type="datetime-local" name="meeting_datetime" class="form-control" value="<?= $meetingVal; ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">📍 Meeting Address</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-map-pin"></i></div>
                                        <input type="text" name="meeting_address" class="form-control" value="<?= htmlspecialchars($lead['meeting_address'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">📌 Status</label>
                                    <select name="status" class="form-control">
                                        <option value="pending" <?= (strtolower($lead['status']) == 'pending') ? 'selected' : '' ?>>Pending</option>
                                        <option value="running" <?= (strtolower($lead['status']) == 'running') ? 'selected' : '' ?>>Running</option>
                                        <option value="confirm" <?= (strtolower($lead['status']) == 'confirm') ? 'selected' : '' ?>>Confirm</option>
                                        <option value="Call Received" <?= (in_array(strtolower($lead['status']), ['call received', 'call_received', 'received call'])) ? 'selected' : '' ?>>Call Received</option>
                                        <option value="Call Not Received" <?= (in_array(strtolower($lead['status']), ['call not received', 'call_not_received', 'not received call'])) ? 'selected' : '' ?>>Call Not Received</option>
                                        <option value="dead" <?= (strtolower($lead['status']) == 'dead') ? 'selected' : '' ?>>Dead</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">👥 Assigned To</label>
                                    <select name="assigned_to" class="form-control">
                                        <?php foreach ($usersList as $u): ?>
                                            <option value="<?= $u['id'] ?>" <?= ($u['id'] == $lead['assigned_to']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($u['username']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>


                                <div class="col-md-12 mb-4">
                                    <label class="form-label fw-semibold">💬 Remarks</label>
                                    <div class="input-group">
                                        <div class="input-group-text"><i class="feather-message-square"></i></div>
                                        <textarea name="remarks" class="form-control" rows="2"><?= htmlspecialchars($lead['remarks'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <div class="col-md-12 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold text-dark">📝 Follow-up Notes History</label>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addBox('noteCont', 'note[]', 'Add a note...')">Add New Note</button>
                                    </div>
                                    <div id="noteCont">
                                        <?php 
                                        $notes = explode("\n", $lead['note'] ?? '');
                                        foreach($notes as $n): if(empty(trim($n))) continue; ?>
                                            <div class="dynamic-row">
                                                <input type="text" name="note[]" class="form-control" value="<?= htmlspecialchars(trim($n)); ?>">
                                                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 d-flex justify-content-end gap-2">
                                <a href="leads.php" class="btn btn-light-brand">Cancel</a>
                                <button type="submit" class="btn btn-primary"> <i class="feather-save me-2"></i>Update Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php include 'footer.php'; ?>
        </div>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/common-init.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof feather !== 'undefined') { feather.replace(); }

        const form = document.getElementById('leadForm');
        form.addEventListener('submit', function (e) {
            let isValid = true;
            const fields = [
                { name: 'company_name', label: 'Company Name' },
                { name: 'person_name', label: 'Person Name' },
                { name: 'mobile', label: 'Mobile Number' }
            ];

            document.querySelectorAll('.error-msg').forEach(el => el.remove());
            document.querySelectorAll('.form-control').forEach(el => el.classList.remove('is-invalid-input'));

            fields.forEach(field => {
                const input = form.querySelector(`[name="${field.name}"]`);
                if (!input.value.trim()) {
                    isValid = false;
                    input.classList.add('is-invalid-input');
                    const error = document.createElement('span');
                    error.className = 'error-msg';
                    error.innerHTML = `<i class="feather-alert-circle me-1"></i> Please enter ${field.label}`;
                    input.closest('.input-group').after(error);
                }
            });

            if (!isValid) { e.preventDefault(); }
        });
    });

    function addBox(contId, name, placeholder) {
        const cont = document.getElementById(contId);
        const div = document.createElement("div");
        div.className = "dynamic-row";
        div.innerHTML = `<input type="text" name="${name}" class="form-control" placeholder="${placeholder}"><button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>`;
        cont.appendChild(div);
    }
    </script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>

    <!-- Sidebar Toggle Script -->
    <script>
    document.querySelectorAll(".toggle-menu").forEach(btn=>{
        btn.addEventListener("click",()=>{
            btn.parentElement.classList.toggle("active");
        });
    });
    </script>
</body>
</html>