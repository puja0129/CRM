<?php
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'config.php';
require 'functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$login_status = ''; 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $username = sanitize($_POST['username']); 
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && $user['username'] === $username && password_verify($password, $user['password'])) {
        // Admins bypass approval; others must be active
        if ($user['role'] !== 'admin' && ($user['status'] ?? 'inactive') !== 'active') {
            $login_status = 'pending';
        } else {
            $_SESSION['id'] = $user['id']; 
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['avatar'] = $user['avatar'] ?? '';
            $login_status = 'success';
        }
    } else {
        $login_status = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enterprise CRM | Login</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link rel="stylesheet" href="assets/css/crm-responsive.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-color: #2563eb;
            --glass-bg: rgba(255, 255, 255, 0.95);
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            overflow: hidden;
        }

        .bg-shape {
            position: absolute;
            z-index: -1;
            filter: blur(80px);
            border-radius: 50%;
        }

        .shape-1 { width: 300px; height: 300px; background: #3b82f6; top: -100px; left: -100px; opacity: 0.2; }
        .shape-2 { width: 400px; height: 400px; background: #6366f1; bottom: -150px; right: -100px; opacity: 0.1; }

        .auth-card {
            background: var(--glass-bg);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 450px;
            padding: 2.5rem;
            transition: transform 0.3s ease;
        }

        .auth-card:hover { transform: translateY(-5px); }

        .logo-container {
            width: 70px; height: 70px;
            background: #fff;
            border-radius: 15px;
            display: flex;
            align-items: center; justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            animation: logoPop 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) both,
                       logoGlow 2.5s ease-in-out 0.8s infinite;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .logo-container:hover {
            animation: logoSpin 0.6s ease-in-out;
        }

        @keyframes logoPop {
            0%   { opacity: 0; transform: scale(0.3) rotate(-15deg); }
            60%  { transform: scale(1.15) rotate(5deg); }
            100% { opacity: 1; transform: scale(1) rotate(0deg); }
        }

        @keyframes logoGlow {
            0%, 100% { box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
            50%       { box-shadow: 0 10px 30px -3px rgba(37,99,235,0.35), 0 0 0 6px rgba(37,99,235,0.08); }
        }

        @keyframes logoSpin {
            0%   { transform: scale(1) rotate(0deg); }
            50%  { transform: scale(1.15) rotate(180deg); }
            100% { transform: scale(1) rotate(360deg); }
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        .btn-login {
            background: #1e293b;
            color: white;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: #0f172a;
            transform: scale(1.02);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .input-group-text {
            border-radius: 10px 0 0 10px !important;
            background: white;
        }
        
        .toggle-pass {
            border-radius: 0 10px 10px 0 !important;
            cursor: pointer;
            border-left: none;
        }

        .password-field { border-right: none; }
    </style>
</head>
<body>

    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>

    <div class="auth-card animate__animated animate__fadeInUp">
        <div class="text-center">
            <div class="logo-container animate__animated animate__bounceIn">
                <img src="img/vtllogo.png" alt="Logo" style="max-width: 50px;">
            </div>
            <h2 class="fw-bold mb-1" style="color: #1e293b;">Welcome Back</h2>
            <p class="text-muted small mb-4">Please enter your workspace details</p>
        </div>

        <form method="POST" id="loginForm">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" name="username" id="username" class="form-control bg-light border-start-0" placeholder="Enter your username">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" name="password" id="password" class="form-control bg-light border-start-0 password-field" placeholder="••••••••">
                    <span class="input-group-text bg-light toggle-pass" onclick="togglePassword()">
                        <i class="bi bi-eye-slash" id="toggleIcon"></i>
                    </span>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100 mb-3">
                Sign In <i class="bi bi-arrow-right ms-2"></i>
            </button>
        </form>

        <div class="text-center mt-4">
            <p class="text-muted small">New on our platform? <a href="register.php" class="text-primary fw-bold text-decoration-none">Create an account</a></p>
        </div>
    </div>

    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        document.addEventListener("DOMContentLoaded", function() {
            const status = "<?= $login_status ?>";
            
            if (status === "success") {
                Swal.fire({
                    icon: 'success',
                    title: 'Login Successful!',
                    text: 'Welcome back! Redirecting to your dashboard...',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 2000);
            } else if (status === "pending") {
                Swal.fire({
                    icon: 'warning',
                    title: 'Account Pending Approval',
                    html: '<p class="mb-0">Your account has been created but is <strong>waiting for admin approval</strong>.<br><br>Please contact your administrator to activate your account.</p>',
                    confirmButtonText: 'OK, Got it',
                    confirmButtonColor: '#f59e0b',
                });
            } else if (status === "error") {
                Toast.fire({
                    icon: 'error',
                    title: 'Invalid credentials!',
                    text: 'Please check your username or password.'
                });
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
    </script>
</body>
</html>