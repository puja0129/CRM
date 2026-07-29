<?php
require 'config.php';
require 'functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$register_status = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $role = sanitize($_POST['role'] ?? 'sales');

    // Explicitly allow admin
    $allowed_roles = ['sales', 'hr', 'tech', 'tm', 'manager', 'admin'];
    if (!in_array($role, $allowed_roles)) {
        $role = 'sales';
    }

    // Admins are active by default, others are pending approval
    $status = ($role === 'admin') ? 'active' : 'pending';

    if (empty($username) || empty($password)) {
        $register_status = 'empty_fields';
    } elseif (!preg_match('/^[a-z]+$/', $username)) {
        $register_status = 'invalid_username';
        $error_msg = "Username must contain only lowercase (small) letters.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $register_status = 'taken';
            $error_msg = "This username is already taken. Please choose another.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, status) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$username, $hashedPassword, $role, $status])) {
                if ($role === 'admin') {
                    // Direct login for admins
                    $_SESSION['id'] = $pdo->lastInsertId();
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $role;
                    $_SESSION['avatar'] = '';
                    $register_status = 'admin_direct';
                } else {
                    $register_status = 'success';
                }
            } else {
                $register_status = 'server_error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Join Enterprise CRM | Register</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
    <link rel="stylesheet" href="assets/css/crm-responsive.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --glass-bg: rgba(255, 255, 255, 0.9);
        }

        body {
            background: #f3f4f6;
            background-image:
                radial-gradient(at 0% 0%, rgba(37, 99, 235, 0.1) 0, transparent 50%),
                radial-gradient(at 50% 0%, rgba(168, 85, 247, 0.1) 0, transparent 50%),
                radial-gradient(at 100% 0%, rgba(236, 72, 153, 0.1) 0, transparent 50%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }

        .auth-card {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 25px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 460px;
            padding: 2.5rem;
            position: relative;
            z-index: 1;
        }

        .logo-animation {
            width: 60px;
            transition: transform 0.5s ease;
        }

        .logo-animation:hover {
            transform: rotate(360deg);
        }

        .form-control,
        .form-select {
            border-radius: 12px;
            padding: 12px 18px;
            border: 1px solid #e5e7eb;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            border-color: #6366f1;
            transform: scale(1.01);
        }

        .btn-register {
            background: #1f2937;
            color: white;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .btn-register:hover {
            background: #000;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .input-group-text {
            border-radius: 12px 0 0 12px;
            background-color: #f9fafb;
            border-right: none;
        }

        .border-start-0 {
            border-left: none !important;
        }
    </style>
</head>

<body>

    <div class="auth-card animate__animated animate__zoomIn">
        <div class="text-center mb-4">
            <div class="mb-3">
                <img src="img/vtllogo.png" alt="Logo" class="logo-animation">
            </div>
            <h3 class="fw-bold text-dark">Create Account</h3>
            <p class="text-muted small">Choose a unique username to get started</p>
        </div>

        <form method="POST" id="registerForm">
            <div class="mb-3 animate__animated animate__fadeInLeft" style="animation-delay: 0.1s;">
                <label class="form-label small fw-bold">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" name="username" id="username" class="form-control border-start-0"
                        placeholder="Enter User Name">
                </div>
            </div>

            <div class="mb-3 animate__animated animate__fadeInLeft" style="animation-delay: 0.2s;">
                <label class="form-label small fw-bold">Select Role</label>
                <select name="role" class="form-control"
                    style="border-radius:12px;padding:12px 18px;border:1px solid #e5e7eb;">
                    <option value="sales" <?= (($_POST['role'] ?? 'sales') === 'sales') ? 'selected' : '' ?>>🛒 Sales</option>
                    <option value="hr" <?= (($_POST['role'] ?? '') === 'hr') ? 'selected' : '' ?>>👥 HR (Human Resources)
                    </option>
                    <option value="tech" <?= (($_POST['role'] ?? '') === 'tech') ? 'selected' : '' ?>>💻 Tech</option>
                    <option value="tm" <?= (($_POST['role'] ?? '') === 'tm') ? 'selected' : '' ?>>🔧 TM (Tech Manager)</option>
                    <option value="manager" <?= (($_POST['role'] ?? '') === 'manager') ? 'selected' : '' ?>>📋 Manager</option>
                    <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>🛡️ Admin</option>
                </select>
                <div class="text-muted mt-1" style="font-size:11px;" id="approval-info">
                    <i class="bi bi-info-circle me-1"></i>
                    <span id="approval-text">Your account requires admin approval before you can log in.</span>
                </div>
            </div>

            <div class="mb-4 animate__animated animate__fadeInLeft" style="animation-delay: 0.3s;">
                <label class="form-label small fw-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" name="password" id="password" class="form-control border-start-0"
                        placeholder="••••••••" style="border-right: none;">
                    <span class="input-group-text bg-white" onclick="togglePassword()"
                        style="cursor: pointer; border-radius: 0 12px 12px 0;">
                        <i class="bi bi-eye-slash" id="toggleIcon"></i>
                    </span>
                </div>
            </div>

            <button type="submit" class="btn btn-register w-100 animate__animated animate__fadeInUp"
                style="animation-delay: 0.3s;">
                Create Account <i class="bi bi-arrow-right-short ms-1"></i>
            </button>
        </form>

        <div class="mt-4 text-center animate__animated animate__fadeIn" style="animation-delay: 0.5s;">
            <p class="small text-muted">
                Already have an account?
                <a href="index.php" class="text-primary fw-bold text-decoration-none">Sign In</a>
            </p>
        </div>
    </div>

    <script>
        // SweetAlert2 Toast configuration for all messages
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        // Trigger Toast based on PHP Response
        document.addEventListener("DOMContentLoaded", function () {
            const status = "<?= $register_status ?>";
            const errorMsg = "<?= $error_msg ?>";

            if (status === "success") {
                const is_admin = "<?= $_POST['role'] ?? '' ?>" === "admin";
                Swal.fire({
                    icon: 'success',
                    title: 'Registration Successful!',
                    html: is_admin
                        ? '<p class="mb-2">Your Admin account has been created and is <strong>already active</strong>.</p><p class="small text-muted">You can log in immediately.</p>'
                        : '<p class="mb-2">Your account has been created successfully.</p><p class="small text-muted">Please wait for <strong>admin approval</strong> before logging in.</p>',
                    confirmButtonText: 'Go to Login',
                    confirmButtonColor: '#4361ee',
                    timer: 4000,
                    timerProgressBar: true
                }).then(() => {
                    window.location.href = 'index.php';
                });
            } else if (status === "admin_direct") {
                Swal.fire({
                    icon: 'success',
                    title: 'Welcome Admin!',
                    html: '<p class="mb-2">Your account is active. Redirecting you to the dashboard...</p>',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                }).then(() => {
                    window.location.href = 'dashboard.php';
                });
            } else if (status === "invalid_username") {
                Toast.fire({
                    icon: 'error',
                    title: errorMsg
                });
            } else if (status === "taken") {
                Toast.fire({
                    icon: 'error',
                    title: errorMsg
                });
            } else if (status === "server_error") {
                Toast.fire({
                    icon: 'error',
                    title: 'Database error. Please try again later.'
                });
            }
        });

        // Client-side Validation
        document.getElementById('registerForm').addEventListener('submit', function (e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();

            if (username === "") {
                e.preventDefault();
                Toast.fire({ icon: 'warning', title: 'Please enter username' });
            } else if (!/^[a-z]+$/.test(username)) {
                e.preventDefault();
                Toast.fire({ icon: 'warning', title: 'Username must contain only lowercase (small) letters without numbers or spaces' });
            } else if (password === "") {
                e.preventDefault();
                Toast.fire({ icon: 'warning', title: 'Please enter password' });
            } else if (password.length < 6) {
                e.preventDefault();
                Toast.fire({ icon: 'warning', title: 'Password must be at least 6 characters' });
            }
        });

        function togglePassword() {
            const passwordField = document.getElementById("password");
            const toggleIcon = document.getElementById("toggleIcon");
            if (passwordField.type === "password") {
                passwordField.type = "text";
                toggleIcon.classList.replace("bi-eye-slash", "bi-eye");
            } else {
                passwordField.type = "password";
                toggleIcon.classList.replace("bi-eye", "bi-eye-slash");
            }
        }

        // Update approval text based on role
        const roleSelect = document.querySelector('select[name="role"]');
        const approvalText = document.getElementById('approval-text');

        roleSelect.addEventListener('change', function () {
            if (this.value === 'admin') {
                approvalText.innerHTML = 'Admin accounts are <strong>automatically activated</strong>.';
                approvalText.parentElement.classList.replace('text-muted', 'text-success');
            } else {
                approvalText.textContent = 'Your account requires admin approval before you can log in.';
                approvalText.parentElement.classList.replace('text-success', 'text-muted');
            }
        });

        // Trigger once on load
        roleSelect.dispatchEvent(new Event('change'));
    </script>
</body>

</html>