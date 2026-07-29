<?php
require '../config.php';
require '../functions.php';
requireLogin();

$role = getUserRole();
if ($role !== 'admin' && $role !== 'hr') {
    header('Location: ../dashboard.php');
    exit;
}

$success = '';
$error   = '';

// --- ACTIONS ---
// 1. Delete Contact
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM employee_emails WHERE id = ?");
    if ($stmt->execute([$id])) {
        setFlash('success', 'Contact Deleted', 'The contact has been removed from the directory.');
    } else {
        setFlash('error', 'Delete Failed', 'Failed to delete contact.');
    }
    header("Location: hr-manage-emails.php");
    exit;
}

// 2. Add/Edit Contact
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id      = (int)($_POST['contact_id'] ?? 0);
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $dept    = trim($_POST['department'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $user_id = (int)($_POST['user_id'] ?? 0); // Optional link to CRM user

    if (!$name || !$email) {
        setFlash('error', 'Validation Error', 'Name and Email are required.');
    } else {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE employee_emails SET user_id=?, name=?, email=?, department=?, phone=? WHERE id=?");
            $stmt->execute([$user_id ? $user_id : null, $name, $email, $dept, $phone, $id]);
            setFlash('success', 'Contact Updated', 'Contact details updated successfully.');
        } else {
            // Check for duplicate email
            $check = $pdo->prepare("SELECT id FROM employee_emails WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                setFlash('error', 'Duplicate Entry', 'A contact with this email already exists.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO employee_emails (user_id, name, email, department, phone) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id ? $user_id : null, $name, $email, $dept, $phone]);
                setFlash('success', 'Contact Created', 'New contact added successfully.');
            }
        }
    }
    header("Location: hr-manage-emails.php");
    exit;
}

// Fetch all contacts
$contacts = $pdo->query("
    SELECT e.*, u.username as linked_user 
    FROM employee_emails e 
    LEFT JOIN users u ON e.user_id = u.id 
    ORDER BY e.name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch users for linking
$users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Manage Email Contacts | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png"/>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --crm-primary: #4361ee; --sidebar-width: 260px; }
        body { background-color: #f4f7fe; font-family: 'Inter', sans-serif; color: #2b3674; }
        .nxl-container { margin-left: 260px; transition: all 0.3s ease; }
        @media (max-width: 991px) { .nxl-container { margin-left: 0 !important; } }
        .page-header-card { background: linear-gradient(135deg, #4361ee 0%, #3f37c9 100%); border-radius: 16px; padding: 28px 32px; color: #fff; margin-bottom: 28px; }
        .custom-card { background: #fff; border-radius: 16px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .avatar-sm { width: 36px; height: 36px; border-radius: 10px; background: #eef2ff; color: #4361ee; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; }
    </style>
</head>
<body>
<?php include '../sidebar.php'; include '../navbar.php'; ?>
<main class="nxl-container">
    <div class="nxl-content container-fluid py-4">

        <div class="page-header-card">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div style="background:rgba(255,255,255,.15);border-radius:12px;width:52px;height:52px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1">Email Contacts</h4>
                        <p class="mb-0 opacity-75 small">Manage employee email directory for HR communication</p>
                    </div>
                </div>
                <button class="btn btn-light fw-bold" style="border-radius:10px;color:#4361ee;" data-bs-toggle="modal" data-bs-target="#contactModal" onclick="resetForm()">
                    <i class="bi bi-plus-lg me-1"></i> Add Contact
                </button>
            </div>
        </div>



        <div class="custom-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Employee</th>
                            <th>Department</th>
                            <th>Contact Info</th>
                            <th>Linked User</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($contacts)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">No contacts found.</td></tr>
                        <?php else: ?>
                            <?php foreach($contacts as $c): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar-sm"><?= strtoupper(substr($c['name'],0,1)) ?></div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($c['name']) ?></div>
                                                <small class="text-muted">Added: <?= date('d M Y', strtotime($c['created_at'])) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-primary text-primary px-3"><?= htmlspecialchars($c['department'] ?: 'N/A') ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?= htmlspecialchars($c['email']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($c['phone'] ?: 'No Phone') ?></div>
                                    </td>
                                    <td>
                                        <?php if ($c['linked_user']): ?>
                                            <span class="text-dark small fw-bold"><i class="bi bi-person-check me-1 text-success"></i><?= htmlspecialchars($c['linked_user']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted small">Not Linked</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-2">
                                            <button class="btn btn-sm btn-light border" onclick='editContact(<?= json_encode($c) ?>)'>
                                                <i class="bi bi-pencil text-warning"></i>
                                            </button>
                                            <a href="javascript:void(0)" onclick="confirmContactDelete(<?= $c['id'] ?>, '<?= addslashes(htmlspecialchars($c['name'])) ?>')" class="btn btn-sm btn-light border">
                                                <i class="bi bi-trash text-danger"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php include '../footer.php'; ?>

<!-- Contact Modal -->
<div class="modal fade" id="contactModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg">
            <form method="POST">
                <div class="modal-header border-bottom-0">
                    <h6 class="modal-title fw-bold" id="modalTitle">Add Contact</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="contact_id" id="contact_id">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Full Name</label>
                        <input type="text" name="name" id="c_name" class="form-control" required placeholder="Employee Name">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" id="c_email" class="form-control" required placeholder="employee@example.com">
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label small fw-bold">Department</label>
                            <input type="text" name="department" id="c_dept" class="form-control" placeholder="Sales/Tech/etc">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label small fw-bold">Phone</label>
                            <input type="text" name="phone" id="c_phone" class="form-control" placeholder="+91 ...">
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold">Link to CRM User (Optional)</label>
                        <select name="user_id" id="c_user_id" class="form-select">
                            <option value="0">--- Select User ---</option>
                            <?php foreach($users as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['username']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top-0 p-4 pt-0">
                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2" style="border-radius:10px;">Save Contact</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../assets/vendors/js/vendors.min.js"></script>
<script>
function resetForm() {
    document.getElementById('modalTitle').textContent = 'Add Contact';
    document.getElementById('contact_id').value = '';
    document.getElementById('c_name').value = '';
    document.getElementById('c_email').value = '';
    document.getElementById('c_dept').value = '';
    document.getElementById('c_phone').value = '';
    document.getElementById('c_user_id').value = '0';
}

function editContact(c) {
    document.getElementById('modalTitle').textContent = 'Edit Contact';
    document.getElementById('contact_id').value = c.id;
    document.getElementById('c_name').value = c.name;
    document.getElementById('c_email').value = c.email;
    document.getElementById('c_dept').value = c.department;
    document.getElementById('c_phone').value = c.phone;
    document.getElementById('c_user_id').value = c.user_id || '0';
    new bootstrap.Modal(document.getElementById('contactModal')).show();
}

function confirmContactDelete(id, name) {
    confirmAction(null, {
        type: 'link',
        target: 'hr-manage-emails.php?delete=' + id,
        title: 'Delete Contact?',
        text: "Remove " + name + " from email contacts?"
    });
}
</script>
</body>
</html>
