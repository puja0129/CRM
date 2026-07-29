<?php
require 'config.php';
require 'functions.php';
requireLogin();

$currentUserRole = strtolower(getUserRole());
$current_user_id = $_SESSION['id'];
$id = isset($_GET['id']) && $_GET['id'] !== 'new' ? (int)$_GET['id'] : 'new';

// Use loose equality: session ID may be string, $id is int
$isSelf = ($id == $current_user_id);
$isPrivileged = in_array($currentUserRole, ['admin', 'tm', 'manager']);

// Allow any logged-in user to edit their own profile
// Only privileged users can edit other users' profiles
if (!$isPrivileged && !$isSelf) {
    header('Location: dashboard.php');
    exit;
}

// Prevent TM from editing non-tech users (but allow self-edit)
if ($id !== 'new' && $currentUserRole === 'tm' && !$isSelf) {
    $checkTm = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $checkTm->execute([$id]);
    $uRole = $checkTm->fetchColumn();
    if ($uRole && strtolower($uRole) !== 'tech') {
        setFlash('error', 'Access Denied', 'You can only edit Tech users.');
        header('Location: user-index.php');
        exit;
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(sanitize($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role     = strtolower(trim(sanitize($_POST['role'] ?? 'sales')));
    $status   = strtolower(trim(sanitize($_POST['status'] ?? 'pending')));
    
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');

    $allowed_roles = ['admin', 'sales', 'hr', 'tech', 'tm', 'manager'];
    $allowed_status = ['active', 'pending', 'deactive', 'inactive'];

    if (empty($username)) {
        $error = 'Username is required.';
    } elseif (!preg_match('/^[a-z]+$/', $username)) {
        $error = 'Username must contain only lowercase (small) letters without spaces, numbers, or capital letters.';
    } elseif ($id === 'new' && empty($password)) {
        $error = 'Password is required for new users.';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!in_array($role, $allowed_roles)) {
        $error = 'Invalid role selected.';
    } elseif (!in_array($status, $allowed_status)) {
        $error = 'Invalid status selected.';
    } else {
        // Check duplicate username
        if ($id === 'new') {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$username]);
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $check->execute([$username, $id]);
        }

        if ($check->fetch()) {
            $error = 'Username already exists.';
        } else {
            try {
                if ($id === 'new') {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$username, $hashedPassword, $role, $status]);
                    $id = $pdo->lastInsertId();
                    
                    // Insert profile
                    $stmtProfile = $pdo->prepare("INSERT INTO user_profiles (user_id, full_name, email, phone) VALUES (?, ?, ?, ?)");
                    $stmtProfile->execute([$id, $full_name, $email, $phone]);

                    $success = 'User created successfully!';
                } else {
                    if (!empty($password)) {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, role = ?, status = ? WHERE id = ?");
                        $stmt->execute([$username, $hashedPassword, $role, $status, $id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ?, status = ? WHERE id = ?");
                        $stmt->execute([$username, $role, $status, $id]);
                    }
                    
                    // Update Profile
                    $checkProfile = $pdo->prepare("SELECT id FROM user_profiles WHERE user_id = ?");
                    $checkProfile->execute([$id]);
                    if ($checkProfile->fetch()) {
                        $stmtProfile = $pdo->prepare("UPDATE user_profiles SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
                        $stmtProfile->execute([$full_name, $email, $phone, $id]);
                    } else {
                        $stmtProfile = $pdo->prepare("INSERT INTO user_profiles (user_id, full_name, email, phone) VALUES (?, ?, ?, ?)");
                        $stmtProfile->execute([$id, $full_name, $email, $phone]);
                    }

                    if ($id == $current_user_id) {
                        $_SESSION['username'] = $username;
                        $_SESSION['role'] = $role;
                    }
                    $success = 'User updated successfully!';
                }

                // Handle Avatar Upload
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $fileTmpPath = $_FILES['avatar']['tmp_name'];
                    $fileName = $_FILES['avatar']['name'];
                    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

                    if (in_array($fileExtension, $allowedExtensions)) {
                        $uploadFileDir = 'uploads/avatars/';
                        if (!is_dir($uploadFileDir)) {
                            mkdir($uploadFileDir, 0755, true);
                        }
                        $newFileName = 'user_' . $id . '_' . time() . '.' . $fileExtension;
                        $destPath = $uploadFileDir . $newFileName;

                        if (move_uploaded_file($fileTmpPath, $destPath)) {
                            $avatarPath = 'uploads/avatars/' . $newFileName;
                            $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?")->execute([$avatarPath, $id]);
                            $pdo->prepare("UPDATE user_profiles SET photo = ? WHERE user_id = ?")->execute([$avatarPath, $id]);
                            
                            if ($id == $current_user_id) {
                                $_SESSION['avatar'] = $avatarPath;
                            }
                        }
                    }
                }
                
                if (empty($error)) {
                    setFlash('success', 'Success', $success);
                    header("Location: user-view.php?id=$id");
                    exit;
                }

            } catch (PDOException $e) {
                $error = 'Database Error: ' . $e->getMessage();
            }
        }
    }
}

// Fetch current user data
if ($id !== 'new') {
    $stmt = $pdo->prepare("SELECT u.*, up.full_name, up.email, up.phone 
                           FROM users u 
                           LEFT JOIN user_profiles up ON u.id = up.user_id 
                           WHERE u.id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        setFlash('error', 'User Not Found', 'The requested user does not exist.');
        header('Location: user-index.php');
        exit;
    }
} else {
    $user = [
        'username' => '', 'role' => 'sales', 'status' => 'pending',
        'full_name' => '', 'email' => '', 'phone' => '', 'avatar' => ''
    ];
}

$current_page = 'user-index.php';
$isNew = ($id === 'new');
$pageTitle = $isNew ? 'Add New User' : 'Edit User: ' . htmlspecialchars($user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        .form-card { border-radius: 12px; border: none; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .divider-text { display: flex; align-items: center; margin: 2rem 0; color: #64748b; font-size: 0.875rem; text-transform: uppercase; font-weight: 600; letter-spacing: 1px; }
        .divider-text::before, .divider-text::after { content: ""; flex: 1; border-bottom: 1px solid #e2e8f0; }
        .divider-text span { padding: 0 1rem; }
        .avatar-preview { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid #e2e8f0; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title"><h5 class="m-b-10"><?= $pageTitle ?></h5></div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item"><a href="user-index.php">Users</a></li>
                        <li class="breadcrumb-item"><?= $isNew ? 'New' : 'Edit' ?></li>
                    </ul>
                </div>
                <div class="page-header-right ms-auto">
                    <a href="<?= $isNew ? 'user-index.php' : 'user-view.php?id='.$id ?>" class="btn btn-light border d-flex align-items-center gap-2">
                        <i class="bi bi-x-circle"></i> Cancel
                    </a>
                </div>
            </div>

            <div class="main-content">
                <?php if ($error): ?>
                    <div class="alert alert-danger mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-lg-8 mx-auto">
                            <div class="card form-card">
                                <div class="card-body p-4 p-md-5">
                                    
                                    <div class="text-center mb-4">
                                        <?php if (!empty($user['avatar'])): ?>
                                            <img src="<?= htmlspecialchars($user['avatar']) ?>" class="avatar-preview mb-3" id="imgPreview">
                                        <?php else: ?>
                                            <div class="avatar-preview d-flex align-items-center justify-content-center bg-light text-muted mx-auto mb-3" id="imgPreviewDiv">
                                                <i class="bi bi-person fs-1"></i>
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" name="avatar" class="form-control form-control-sm mx-auto" style="max-width: 300px;" accept="image/*" onchange="previewImage(this)">
                                        <small class="text-muted d-block mt-1">Upload profile photo (JPG, PNG)</small>
                                    </div>

                                    <div class="divider-text"><span>Profile Information</span></div>

                                    <div class="row g-4">
                                        <div class="col-md-12">
                                            <label class="form-label fw-bold">Full Name</label>
                                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" placeholder="e.g. John Doe">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Email Address</label>
                                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="john@example.com">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Phone Number</label>
                                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+1 234 567 890">
                                        </div>
                                    </div>

                                    <div class="divider-text"><span>Account & Access</span></div>

                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Username <span class="text-danger">*</span></label>
                                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Password <?= $isNew ? '<span class="text-danger">*</span>' : '' ?></label>
                                            <input type="password" name="password" class="form-control" placeholder="<?= $isNew ? 'Enter password' : 'Leave blank to keep current' ?>" <?= $isNew ? 'required' : '' ?>>
                                        </div>
                                        <?php if ($isPrivileged): ?>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Role <span class="text-danger">*</span></label>
                                            <select name="role" class="form-select" required>
                                                <?php 
                                                $roles = ['sales', 'hr', 'tech', 'tm', 'manager', 'admin'];
                                                foreach ($roles as $r): 
                                                    if ($currentUserRole === 'tm' && $r !== 'tech' && $r !== $user['role']) continue;
                                                ?>
                                                    <option value="<?= $r ?>" <?= strtolower($user['role']) === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                                            <select name="status" class="form-select" required>
                                                <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Active / Approved</option>
                                                <option value="pending" <?= $user['status'] === 'pending' ? 'selected' : '' ?>>Pending Approval</option>
                                                <option value="deactive" <?= ($user['status'] === 'deactive' || $user['status'] === 'inactive') ? 'selected' : '' ?>>Deactivated Account</option>
                                            </select>
                                        </div>
                                        <?php else: ?>
                                            <input type="hidden" name="role" value="<?= htmlspecialchars($user['role']) ?>">
                                            <input type="hidden" name="status" value="<?= htmlspecialchars($user['status']) ?>">
                                        <?php endif; ?>
                                    </div>

                                    <div class="mt-5 text-end">
                                        <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">
                                            <i class="bi bi-save me-2"></i> <?= $isNew ? 'Create User' : 'Save Changes' ?>
                                        </button>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php include 'footer.php'; ?>
    </main>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.min.js"></script>
    <script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                let img = document.getElementById('imgPreview');
                let div = document.getElementById('imgPreviewDiv');
                if(img) {
                    img.src = e.target.result;
                } else if(div) {
                    div.outerHTML = '<img src="'+e.target.result+'" class="avatar-preview mb-3" id="imgPreview">';
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    </script>
</body>
</html>
