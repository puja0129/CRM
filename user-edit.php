<?php
require 'config.php';
require 'functions.php';
requireLogin();

// 1. Role Verification (Case-Insensitive)
if (strtolower(getUserRole()) !== 'admin') {
    setFlash('error', 'Access Denied', 'Administrators only.');
    header('Location: users');
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'Not Found', 'The user you are trying to edit does not exist.');
    header('Location: users');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user = sanitize($_POST['username']);
    $new_role = sanitize($_POST['role']);
    $password = $_POST['password']; // Don't sanitize passwords

    try {
        if (!empty($password)) {
            if (strlen($password) < 6) {
                setFlash('error', 'Password Short', 'Password must be at least 6 characters.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE users SET username=?, role=?, password=? WHERE id=?");
                $upd->execute([$new_user, $new_role, $hash, $id]);
                setFlash('success', 'User Updated', "Account details for $new_user saved.");
                header('Location: users');
                exit;
            }
        } else {
            $upd = $pdo->prepare("UPDATE users SET username=?, role=? WHERE id=?");
            $upd->execute([$new_user, $new_role, $id]);
            setFlash('success', 'User Updated', "Account details for $new_user saved.");
            header('Location: users');
            exit;
        }
    } catch (Exception $e) {
        setFlash('error', 'Update Failed', $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png"/>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css"/>
    <link rel="stylesheet" href="assets/css/theme.min.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --sidebar-width: 260px; --footer-height: 60px; --crm-bg: #f4f7fe; }
        body { background-color: var(--crm-bg); font-family: 'Inter', sans-serif; margin: 0; }
        .nxl-container { margin-left: var(--sidebar-width); transition: all 0.3s ease-in-out; min-height: 100vh; display: flex; flex-direction: column; }
        @media (max-width: 991px) { .nxl-container { margin-left: 0 !important; } }
        .edit-card { background: #fff; border-radius: 20px; border: none; box-shadow: 0 8px 30px rgba(0,0,0,0.06); padding: 2rem; max-width: 600px; margin: 0 auto; }
        .user-avatar { width: 70px; height: 70px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; font-weight: 800; background: #eef2ff; color: #4361ee; margin: 0 auto 1rem; }
        .form-label { font-weight: 700; font-size: 12px; text-transform: uppercase; color: #7a8aa0; letter-spacing: 0.5px; }
        .form-control, .form-select { border-radius: 10px; padding: 10px 14px; border: 1px solid #e5e7eb; }
        .btn-save { background: #4361ee; color: #fff; border: none; border-radius: 10px; padding: 12px 30px; font-weight: 700; transition: 0.3s; width: 100%; }
        .btn-save:hover { background: #2d3fd4; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(67,97,238,0.3); color: #fff; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; include 'navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">
            <div class="mb-4"><a href="users" class="btn btn-sm btn-light border text-muted"><i class="bi bi-arrow-left me-1"></i> Back</a></div>
            <div class="edit-card">
                <div class="text-center mb-4"><div class="user-avatar"><?= strtoupper(substr($user['username'], 0, 1)); ?></div><h5 class="fw-bold mb-0"><?= htmlspecialchars($user['username']); ?></h5><small class="text-muted">User ID: #<?= $user['id']; ?></small></div>
                <form method="POST">
                    <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']); ?>" required></div>
                    <div class="mb-3"><label class="form-label">Role</label><select name="role" class="form-select" required><option value="admin" <?= $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option><option value="sales" <?= $user['role'] == 'sales' ? 'selected' : ''; ?>>Sales</option><option value="hr" <?= $user['role'] == 'hr' ? 'selected' : ''; ?>>HR</option><option value="tech" <?= $user['role'] == 'tech' ? 'selected' : ''; ?>>Tech</option></select></div>
                    <div class="mb-4"><label class="form-label">New Password</label><input type="password" name="password" class="form-control" placeholder="Leave blank to keep current"><div class="text-muted small mt-1">Min 6 characters if changing.</div></div>
                    <button type="submit" class="btn btn-save"><i class="bi bi-check-lg me-2"></i> Save Changes</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
