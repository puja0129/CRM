<?php
require '../config.php';
require '../functions.php';
require 'db_check.php';
requireLogin();

$role = getUserRole();


if (!in_array($role, ['admin', 'hr'])) {
    die("<div class='alert alert-danger'>Access Denied.</div>");
}


$stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE role IN ('sales', 'tech') ORDER BY role ASC");
$stmt->execute();
$teamMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);


$totalEmails = count($teamMembers);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Team Contact Directory | CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />

    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root { --crm-primary: #4361ee; --crm-bg: #f8f9fa; }
        body { background-color: var(--crm-bg); font-family: 'Inter', sans-serif; }
        
        /* Email Stat Card */
        .email-stat-card {
            background: linear-gradient(135deg, #4361ee, #3f37c9);
            color: white; border-radius: 15px; padding: 20px;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.15);
            margin-bottom: 30px; display: flex; align-items: center;
            justify-content: space-between; max-width: 350px;
        }

        .custom-card { border: none; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); background: #fff; }
        .avatar-box { width: 40px; height: 40px; border-radius: 8px; background: #4361ee; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .role-label { font-size: 11px; font-weight: 700; text-transform: uppercase; padding: 4px 10px; border-radius: 4px; background: #eef2ff; color: #4361ee; }
        
        /* Redirect Button Logic */
        .btn-compose { 
            background: #4361ee; color: #fff; border-radius: 8px; 
            padding: 8px 16px; font-size: 13px; text-decoration: none !important; 
            display: inline-flex; align-items: center; transition: 0.3s; border: none;
        }
        .btn-compose:hover { background: #3046bc; color: #fff; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    </style>
</head>

<body>
    <?php include '../sidebar.php'; include '../navbar.php'; ?>

    <main class="nxl-container p-4">
        <div class="nxl-content">
            
            <div class="page-header mb-4">
                <h4 class="fw-bold text-dark">Team Communications</h4>
            </div>

           

            <div class="card custom-card">
                <div class="card-header bg-white py-3 border-bottom-0">
                    <h6 class="mb-0 fw-bold text-primary">Member Directory</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4 py-3">Team Member</th>
                                    <th>Department</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teamMembers as $user): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar-box"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($user['username']) ?></div>
                                                <div class="text-muted small">Internal Communication</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-label"><?= htmlspecialchars($user['role']) ?></span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="send-mail.php?to=<?= urlencode($user['username']) ?>" class="btn-compose">
                                            <i class="bi bi-pencil-square me-2"></i>Compose Mail
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php include '../footer.php'; ?>

    <script src="../assets/vendors/js/vendors.min.js"></script>
    <script src="../assets/js/common-init.min.js"></script>
</body>
</html>
