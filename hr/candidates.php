<?php
require '../config.php';
require '../functions.php';
require 'db_check.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['hr', 'admin'])) { header("Location: ../dashboard.php"); exit(); }

// Actions: Delete
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM hr_candidates WHERE id = ?")->execute([$_GET['delete']]);
    setFlash('success', 'Candidate Deleted', 'Candidate profile removed.');
    header("Location: candidates.php"); exit();
}

// Actions: Save (Insert/Update)
if (isset($_POST['save_candidate'])) {
    $id = $_POST['candidate_id'];
    $name = $_POST['full_name'];
    $email = $_POST['email'];
    $role_name = $_POST['designation'];

    if (!empty($id)) {
        $pdo->prepare("UPDATE hr_candidates SET full_name=?, email=?, designation=? WHERE id=?")
            ->execute([$name, $email, $role_name, $id]);
    } else {
        $pdo->prepare("INSERT INTO hr_candidates (full_name, email, designation) VALUES (?, ?, ?)")
            ->execute([$name, $email, $role_name]);
    }
    header("Location: candidates.php"); exit();
}

$candidates = $pdo->query("SELECT * FROM hr_candidates ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Candidates | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php include '../sidebar.php'; include '../navbar.php'; ?>
    
    <main class="nxl-container p-4">
        <div class="nxl-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold">Candidate Management</h4>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#candModal" onclick="resetForm()">+ Add New</button>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Name</th><th>Email</th><th>Role</th><th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($candidates as $c): ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= htmlspecialchars($c['full_name']) ?></td>
                            <td><?= htmlspecialchars($c['email']) ?></td>
                            <td><span class="badge bg-info-subtle text-info border border-info-subtle"><?= htmlspecialchars($c['designation']) ?></span></td>
                            <td class="text-end pe-4">
                                <a href="send-mail.php?email=<?= urlencode($c['email']) ?>&name=<?= urlencode($c['full_name']) ?>" class="btn btn-sm btn-light text-primary"><i class="bi bi-send"></i></a>
                                <button class="btn btn-sm btn-light text-warning" onclick='edit(<?= json_encode($c) ?>)'><i class="bi bi-pencil"></i></button>
                                <a href="javascript:void(0)" onclick="confirmCandDelete(<?= $c['id'] ?>)" class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php include '../footer.php'; ?>

    <div class="modal fade" id="candModal" tabindex="-1">
        <div class="modal-dialog"><div class="modal-content border-0 shadow-lg"><form method="POST">
            <div class="modal-header"><h5>Candidate Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="candidate_id" id="cid">
                <div class="mb-3"><label class="small fw-bold">Full Name</label><input type="text" name="full_name" id="cname" class="form-control" required></div>
                <div class="mb-3"><label class="small fw-bold">Email</label><input type="email" name="email" id="cemail" class="form-control" required></div>
                <div class="mb-3"><label class="small fw-bold">Designation</label><input type="text" name="designation" id="cdes" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" name="save_candidate" class="btn btn-primary px-4">Save Candidate</button></div>
        </form></div></div>
    </div>

    <script src="../assets/vendors/js/vendors.min.js"></script>
    <script src="../assets/js/common-init.min.js"></script>
    <script>
        function resetForm() { document.getElementById('cid').value = ""; document.getElementById('cname').value = ""; document.getElementById('cemail').value = ""; document.getElementById('cdes').value = ""; }
        function edit(d) {
            document.getElementById('cid').value = d.id;
            document.getElementById('cname').value = d.full_name;
            document.getElementById('cemail').value = d.email;
            document.getElementById('cdes').value = d.designation;
            new bootstrap.Modal(document.getElementById('candModal')).show();
        }

        function confirmCandDelete(id) {
            confirmAction(null, {
                type: 'link',
                target: 'candidates.php?delete=' + id,
                title: 'Delete Candidate?',
                text: 'This action cannot be undone.'
            });
        }
    </script>
</body>
</html>
