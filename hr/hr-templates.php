<?php
require '../config.php';
require '../functions.php';
require 'db_check.php';
requireLogin();

if (isset($_POST['save_template'])) {
    $id = $_POST['template_id'];
    $params = [$_POST['designation'], $_POST['email_type'], $_POST['subject_line'], $_POST['template_body']];
    if (!empty($id)) {
        array_push($params, $id);
        $pdo->prepare("UPDATE email_templates SET designation=?, email_type=?, subject_line=?, template_body=? WHERE id=?")->execute($params);
    } else {
        $pdo->prepare("INSERT INTO email_templates (designation, email_type, subject_line, template_body) VALUES (?, ?, ?, ?)")->execute($params);
    }
    header("Location: hr-templates.php"); exit();
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM email_templates WHERE id=?")->execute([$_GET['delete']]);
    setFlash('success', 'Template Deleted', 'Email format template removed successfully.');
    header("Location: hr-templates.php"); exit();
}

$templates = $pdo->query("SELECT * FROM email_templates")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Email Templates | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php include '../sidebar.php'; include '../navbar.php'; ?>
    <main class="nxl-container p-4">
        <div class="nxl-content">
            <div class="d-flex justify-content-between mb-4">
                <h4 class="fw-bold">Email Format Templates</h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tplModal" onclick="resetTpl()">+ Add New Template</button>
            </div>

            <div class="row">
                <?php if(empty($templates)): ?>
                    <div class="col-12 text-center py-5">
                        <i class="bi bi-envelope-paper text-muted" style="font-size: 4rem;"></i>
                        <h5 class="text-muted mt-3">No templates found</h5>
                        <p class="text-muted">Create your first email template to speed up HR communications.</p>
                    </div>
                <?php endif; ?>
                <?php foreach($templates as $t): ?>
                <div class="col-md-4 mb-3">
                    <div class="card border-0 shadow-sm p-3 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-soft-primary text-primary px-3"><?= htmlspecialchars($t['email_type']) ?></span>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-icon btn-light border dropdown-toggle" data-bs-toggle="dropdown"></button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <button class="dropdown-item" onclick='editTpl(<?= json_encode($t) ?>)'><i class="bi bi-pencil me-2"></i>Edit</button>
                                    <a href="javascript:void(0)" onclick="confirmTplDelete(<?= $t['id'] ?>)" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Delete</a>
                                </div>
                            </div>
                        </div>
                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($t['designation']) ?></h6>
                        <p class="text-muted small text-truncate mb-0"><?= htmlspecialchars($t['subject_line']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <div class="modal fade" id="tplModal" tabindex="-1">
        <div class="modal-dialog modal-lg"><div class="modal-content border-0 shadow-lg"><form method="POST">
            <div class="modal-header">
                <h5 class="fw-bold">Configure Email Format</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="template_id" id="tid">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="small fw-bold text-uppercase text-muted">Format Name / Designation</label>
                        <input type="text" name="designation" id="tdes" class="form-control" placeholder="e.g. Interview Invite" required>
                    </div>
                    <div class="col-md-6">
                        <label class="small fw-bold text-uppercase text-muted">Category</label>
                        <select name="email_type" id="ttype" class="form-select">
                            <option>Interview</option>
                            <option>Confirmation</option>
                            <option>Offer Letter</option>
                            <option>General Notice</option>
                            <option>Warning</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold text-uppercase text-muted">Email Subject</label>
                    <input type="text" name="subject_line" id="tsub" class="form-control" placeholder="The subject seen by recipient" required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold text-uppercase text-muted">Email Body Content</label>
                    <textarea name="template_body" id="tbody" class="form-control" rows="12" placeholder="Write the email content here..." required></textarea>
                    <small class="text-muted mt-1">Tip: Use placeholders like [Name] if you want to manually replace them later.</small>
                </div>
            </div>
            <div class="modal-footer p-3">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="save_template" class="btn btn-primary px-5">Save Format Template</button>
            </div>
        </form></div></div>
    </div>
    
    <?php include '../footer.php'; ?>
    <script src="../assets/vendors/js/vendors.min.js"></script>
    <script src="../assets/js/common-init.min.js"></script>
    <script>
        function resetTpl() { 
            document.getElementById('tid').value = ""; 
            document.getElementById('tdes').value = ""; 
            document.getElementById('tsub').value = ""; 
            document.getElementById('tbody').value = ""; 
        }
        function editTpl(d) {
            document.getElementById('tid').value = d.id;
            document.getElementById('tdes').value = d.designation;
            document.getElementById('ttype').value = d.email_type;
            document.getElementById('tsub').value = d.subject_line;
            document.getElementById('tbody').value = d.template_body;
            new bootstrap.Modal(document.getElementById('tplModal')).show();
        }

        function confirmTplDelete(id) {
            confirmAction(null, {
                type: 'link',
                target: 'hr-templates.php?delete=' + id,
                title: 'Delete Template?',
                text: 'This action cannot be undone.'
            });
        }
    </script>
</body>
</html>
