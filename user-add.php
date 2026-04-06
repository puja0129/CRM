<?php
require 'config.php';
require 'functions.php';
requireLogin();

if (strtolower(getUserRole()) !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$status = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $role     = $_POST['role'] ?? '';

    if (empty($username) || empty($password) || empty($role)) {
        $status = 'empty';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $status = 'taken';
            $error_msg = "Username already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $hashed, $role])) {
                setFlash('success', 'User Created', "User $username has been added successfully.");
                header('Location: users.php');
                exit;
            } else {
                $status = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --sidebar-width: 260px;
            --crm-bg: #f4f7fe;
            --crm-primary: #4361ee;
        }
        body { background-color: var(--crm-bg); font-family: 'Inter', sans-serif; }
        .nxl-container { margin-left: var(--sidebar-width); min-height: 100vh; padding-bottom: 70px; }
        @media (max-width: 991px) { .nxl-container { margin-left: 0 !important; } }
        .form-card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; include 'navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            <div class="mb-4">
                <a href="users.php" class="btn btn-sm btn-light border mb-2"><i class="bi bi-arrow-left me-1"></i> Back to Users</a>
                <h5 class="fw-bold"><i class="bi bi-person-plus-fill me-2 text-primary"></i>Add New System User</h5>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="card form-card">
                        <div class="card-body p-4">
                            <?php if ($status === 'taken'): ?>
                                <div class="alert alert-danger"><?= $error_msg ?></div>
                            <?php elseif ($status === 'empty'): ?>
                                <div class="alert alert-warning">Please fill all fields.</div>
                            <?php elseif ($status === 'error'): ?>
                                <div class="alert alert-danger">An error occurred while saving.</div>
                            <?php endif; ?>

                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Username</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                        <input type="text" name="username" class="form-control" placeholder="e.g. johndoe" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label small fw-bold">User Role</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-shield-check"></i></span>
                                        <select name="role" class="form-select" required>
                                            <option value="" disabled selected>Select Role</option>
                                            <option value="admin">Admin</option>
                                            <option value="sales">Sales</option>
                                            <option value="hr">HR</option>
                                            <option value="tech">Tech</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-check-circle me-1"></i> Create User Account
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card form-card bg-primary text-white">
                        <div class="card-body p-4">
                            <h6><i class="bi bi-info-circle me-2"></i>User Roles Guide</h6>
                            <hr class="border-white opacity-25">
                            <ul class="list-unstyled small">
                                <li class="mb-2"><strong>Admin:</strong> Full access to all modules, users, and settings.</li>
                                <li class="mb-2"><strong>Sales:</strong> Can manage leads, packages, and their own tasks.</li>
                                <li class="mb-2"><strong>HR:</strong> Management of internal staff records and system users.</li>
                                <li class="mb-2"><strong>Tech:</strong> Access to technical system data and site monitoring.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
