<?php
require 'config.php';
require 'functions.php';
require 'lead_duplicate_helper.php';
requireLogin();

$role = getUserRole();
$msg = "";
$errMsg = "";
$current_user_id = $_SESSION['id'];

// Fetch users for assignment dropdown
if ($role === 'admin' || $role === 'manager') {
    $usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username ASC");
} else {
    $usersStmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
    $usersStmt->execute([$current_user_id]);
}
$usersList = $usersStmt->fetchAll(PDO::FETCH_ASSOC);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        die("Security validation failed.");
    }

    $company_name     = sanitize($_POST['company_name']);
    $person_name      = sanitize($_POST['person_name']);
    $mobile           = sanitize($_POST['mobile']);
    $email            = sanitize($_POST['email']);
    $website          = sanitize($_POST['website']);
    $followup         = sanitize($_POST['followup']);
    $meeting_datetime = sanitize($_POST['meeting_datetime']);
    $meeting_address  = sanitize($_POST['meeting_address']);
    $status           = sanitize($_POST['status']);
    $note             = sanitize($_POST['note']);
    $remarks          = sanitize($_POST['remarks']); 
    $assigned_to      = isset($_POST['assigned_to']) && !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : $_SESSION['id'];

    // Duplicate Check
    $dupResult = checkLeadDuplicate($pdo, $company_name, $mobile, $person_name);
    if ($dupResult['is_duplicate']) {
        $errMsg = "Duplicate lead found. This lead already exists (Matched on " . htmlspecialchars($dupResult['matched_field']) . ").";
    } else {
        $stmt = $pdo->prepare("INSERT INTO leads 
            (company_name, person_name, mobile, email, website, followup, meeting_datetime, meeting_address, status, note, remarks, assigned_to, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $company_name,
            $person_name,
            $mobile,
            $email,
            $website,
            $followup,
            $meeting_datetime,
            $meeting_address,
            $status,
            $note,
            $remarks,
            $assigned_to,
            $_SESSION['id']
        ]);

        $msg = "✅ Lead added successfully!";
    }
}

if (isset($_GET['success'])) {
    $msg = $_GET['success'];
}
?>
<!DOCTYPE html>
<html lang="zxx">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add New Lead | VTL CRM</title>
    
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png">
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendors/css/select2.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendors/css/select2-theme.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">

    <style>
        .error-msg {
            color: #ea5455;
            font-size: 11px;
            margin-top: 4px;
            font-weight: 500;
            display: block;
        }
        .is-invalid-input {
            border-color: #ea5455 !important;
        }
        /* Style for Select2 error state */
        .select2-error .select2-selection {
            border-color: #ea5455 !important;
        }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title">
                        <h5 class="m-b-10">Leads</h5>
                    </div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item">Add New Lead</li>
                    </ul>
                </div>
            </div>

            <div class="main-content">
                <div class="row">
                    <div class="col-xl-12">
                        <div class="card stretch stretch-full">
                            <div class="card-body">
                                <?php if ($errMsg): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="feather-alert-triangle me-1"></i> <?= htmlspecialchars($errMsg) ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                                <?php endif; ?>
                                <?php if ($msg): ?>
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <?= htmlspecialchars($msg) ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" id="leadForm">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken(); ?>">
                                    <div class="mb-5">
                                        <h5 class="fw-bold mb-0">
                                            <span class="d-block mb-2">Lead Information :</span>
                                            <span class="fs-12 fw-normal text-muted">Fill in the details to create a new lead entry</span>
                                        </h5>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">🏢 Company Name *</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-briefcase"></i></div>
                                                <input type="text" name="company_name" class="form-control" placeholder="Company Name">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">👤 Person Name *</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-user"></i></div>
                                                <input type="text" name="person_name" class="form-control" placeholder="Enter Person Name">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">📞 Mobile *</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-phone"></i></div>
                                                <input type="text" name="mobile" class="form-control" placeholder="Phone Number">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">✉️ Email</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-mail"></i></div>
                                                <input type="email" name="email" class="form-control" placeholder="Email Address">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">🌐 Website</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-globe"></i></div>
                                                <input type="url" name="website" class="form-control" placeholder="https://example.com">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">📅 Follow-up Date</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-calendar"></i></div>
                                                <input type="datetime-local" name="followup" class="form-control">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">🕒 Meeting Date/Time</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-clock"></i></div>
                                                <input type="datetime-local" name="meeting_datetime" class="form-control">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">📍 Meeting Address *</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-map-pin"></i></div>
                                                <input type="text" name="meeting_address" class="form-control" placeholder="Location">
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">📌 Status *</label>
                                            <select name="status" id="statusSelect" class="form-control" data-select2-selector="status">
                                                <option value="">-- Select Status --</option>
                                                <option value="pending">Pending</option>
                                                <option value="running">Running</option>
                                                <option value="confirm">Confirm</option>
                                                <option value="Call Received">Call Received</option>
                                                <option value="Call Not Received">Call Not Received</option>
                                                <option value="dead">Dead</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">👥 Assigned To *</label>
                                            <select name="assigned_to" class="form-control" data-select2-selector="assigned">
                                                <?php foreach ($usersList as $u): ?>
                                                    <option value="<?= $u['id'] ?>" <?= ($u['id'] == $current_user_id) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($u['username']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-6 mb-4">
                                            <label class="form-label fw-semibold">📝 Note</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-edit-3"></i></div>
                                                <textarea name="note" class="form-control" rows="1" placeholder="Add any extra details..."></textarea>
                                            </div>
                                        </div>

                                        <div class="col-md-12 mb-4">
                                            <label class="form-label fw-semibold">💬 Remarks</label>
                                            <div class="input-group">
                                                <div class="input-group-text"><i class="feather-message-square"></i></div>
                                                <textarea name="remarks" class="form-control" rows="2" placeholder="Enter meeting remarks..."></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-4 d-flex justify-content-end gap-2">
                                        <a href="leads.php" class="btn btn-light-brand">Cancel</a>
                                        <button type="button" id="btnCheckDuplicate" class="btn btn-warning text-white fw-bold"><i class="feather-search me-1"></i> Check Duplicate</button>
                                        <button type="submit" class="btn btn-primary"> <i class="feather-save me-2"></i>Save Lead</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php include './footer.php'; ?>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('leadForm');
        const btnCheckDuplicate = document.getElementById('btnCheckDuplicate');

        if (btnCheckDuplicate) {
            btnCheckDuplicate.addEventListener('click', function () {
                const companyName = form.querySelector('[name="company_name"]').value.trim();
                const personName = form.querySelector('[name="person_name"]').value.trim();
                const mobile = form.querySelector('[name="mobile"]').value.trim();

                if (!companyName && !personName && !mobile) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Input Required',
                        text: 'Please enter Company Name, Person Name, or Mobile Number to check for duplicates.',
                        confirmButtonColor: '#4361ee'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Checking Duplicates...',
                    text: 'Searching database for matching lead records...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const formData = new FormData();
                formData.append('action', 'check_duplicate');
                formData.append('company_name', companyName);
                formData.append('person_name', personName);
                formData.append('mobile', mobile);

                fetch('lead-duplicate-ajax.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(res => {
                    // Clear existing highlights
                    document.querySelectorAll('.error-msg').forEach(el => el.remove());
                    document.querySelectorAll('.form-control').forEach(el => el.classList.remove('is-invalid-input'));

                    if (res.is_duplicate) {
                        // Highlight matching field
                        let targetInput = null;
                        if (res.matched_field === 'Company Name') {
                            targetInput = form.querySelector('[name="company_name"]');
                        } else if (res.matched_field === 'Person Name') {
                            targetInput = form.querySelector('[name="person_name"]');
                        } else if (res.matched_field === 'Mobile Number') {
                            targetInput = form.querySelector('[name="mobile"]');
                        }

                        if (targetInput) {
                            targetInput.classList.add('is-invalid-input');
                            const err = document.createElement('span');
                            err.className = 'error-msg';
                            err.innerHTML = `<i class="feather-alert-circle me-1"></i> Duplicate found: Already exists in database (${res.matched_value || ''})`;
                            if (targetInput.closest('.input-group')) {
                                targetInput.closest('.input-group').after(err);
                            } else {
                                targetInput.after(err);
                            }
                            targetInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }

                        Swal.fire({
                            icon: 'warning',
                            title: 'Duplicate Lead Found',
                            html: '<p class="mb-2">Duplicate lead found. This lead already exists.</p><p class="badge bg-danger text-white fs-12 px-3 py-2">Matched Field: ' + res.matched_field + '</p>',
                            confirmButtonColor: '#ea5455'
                        });
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'Unique Lead',
                            text: 'No duplicate found. This lead is unique and can be added.',
                            confirmButtonColor: '#28c76f'
                        });
                    }
                })
                .catch(err => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to check duplicate: ' + err.message
                    });
                });
            });
        }

        form.addEventListener('submit', function (e) {
            let isValid = true;

            const fields = [
                { name: 'company_name', label: 'Company Name' },
                { name: 'person_name', label: 'Person Name' },
                { name: 'mobile', label: 'Phone Number' },
                { name: 'meeting_address', label: 'Meeting Address' },
                { name: 'status', label: 'Status' }
            ];

            // Reset errors
            document.querySelectorAll('.error-msg').forEach(el => el.remove());
            document.querySelectorAll('.form-control').forEach(el => el.classList.remove('is-invalid-input'));
            document.querySelectorAll('.select2-container').forEach(el => el.classList.remove('select2-error'));

            fields.forEach(field => {
                const input = form.querySelector(`[name="${field.name}"]`);
                if (!input || !input.value.trim()) {
                    isValid = false;
                    
                    const error = document.createElement('span');
                    error.className = 'error-msg';
                    error.innerHTML = `<i class="feather-alert-circle me-1"></i> Please enter/select ${field.label}`;

                    // Special handling for Status (Select2)
                    if (field.name === 'status') {
                        const select2Container = input.nextElementSibling;
                        if (select2Container && select2Container.classList.contains('select2-container')) {
                            select2Container.classList.add('select2-error');
                            select2Container.after(error);
                        } else {
                            input.after(error);
                        }
                    } else {
                        // Standard inputs
                        input.classList.add('is-invalid-input');
                        if (input.closest('.input-group')) {
                            input.closest('.input-group').after(error);
                        } else {
                            input.after(error);
                        }
                    }
                }
            });

            // Phone format check
            const mobileInput = form.querySelector('[name="mobile"]');
            if (mobileInput.value && !/^\d{10,12}$/.test(mobileInput.value.trim())) {
                isValid = false;
                mobileInput.classList.add('is-invalid-input');
                showError(mobileInput, "Please enter a valid mobile number (10-12 digits)");
            }

            if (!isValid) {
                e.preventDefault(); 
                const firstError = document.querySelector('.is-invalid-input, .select2-error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });

        function showError(input, message) {
            const error = document.createElement('span');
            error.className = 'error-msg';
            error.innerHTML = `<i class="feather-alert-circle me-1"></i> ${message}`;
            if (input.closest('.input-group')) {
                input.closest('.input-group').after(error);
            } else {
                input.after(error);
            }
        }

        // Real-time error removal
        form.querySelectorAll('input, select, textarea').forEach(input => {
            input.addEventListener('input', removeError);
            input.addEventListener('change', removeError);
        });

        function removeError() {
            if (this.value.trim()) {
                this.classList.remove('is-invalid-input');
                
                // Remove error for Select2
                if (this.name === 'status') {
                    const select2Container = this.nextElementSibling;
                    if (select2Container && select2Container.classList.contains('select2-container')) {
                        select2Container.classList.remove('select2-error');
                        if (select2Container.nextElementSibling?.classList.contains('error-msg')) {
                            select2Container.nextElementSibling.remove();
                        }
                    }
                }

                let nextEl = this.closest('.input-group') ? this.closest('.input-group').nextElementSibling : this.nextElementSibling;
                if (nextEl && nextEl.classList.contains('error-msg')) {
                    nextEl.remove();
                }
            }
        }
    });
    </script>
</body>
</html>