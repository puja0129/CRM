<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = strtolower(getUserRole());
if ($role !== 'admin' && $role !== 'tm' && $role !== 'manager') {
    header('Location: dashboard.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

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

$current_page = 'user-index.php'; // For sidebar active state

$safeName = htmlspecialchars($user['username']);
$fullName = !empty($user['full_name']) ? htmlspecialchars($user['full_name']) : $safeName;

// Status colors
$statusColor = '#94a3b8'; // default inactive/gray
$statusShadow = '0 0 0 rgba(0,0,0,0)';
if ($user['status'] === 'active') {
    $statusColor = '#10b981'; // vibrant green
    $statusShadow = '0 0 25px rgba(16, 185, 129, 0.4)';
} elseif ($user['status'] === 'pending') {
    $statusColor = '#f59e0b'; // amber
    $statusShadow = '0 0 25px rgba(245, 158, 11, 0.4)';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Profile: <?= $fullName ?> | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* Cinematic Glassmorphism Base */
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.05), inset 0 1px 0 rgba(255, 255, 255, 0.8);
            position: relative;
            overflow: hidden;
            padding: 40px;
        }
        
        /* Subtle glowing orb in background of panel */
        .glass-panel::before {
            content: '';
            position: absolute;
            top: -100px;
            right: -100px;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(234, 88, 12, 0.15) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
            z-index: 0;
            pointer-events: none;
        }

        /* Avatar with glowing status ring */
        .avatar-container {
            position: relative;
            display: inline-block;
            margin-bottom: 25px;
            z-index: 1;
        }

        .profile-avatar-3d {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            object-fit: cover;
            background: #fff;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1), inset 0 2px 5px rgba(255,255,255,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            font-weight: bold;
            color: #64748b;
            border: 4px solid #fff;
            position: relative;
            z-index: 2;
        }

        .status-ring {
            position: absolute;
            top: -6px; left: -6px; right: -6px; bottom: -6px;
            border-radius: 50%;
            background: linear-gradient(135deg, <?= $statusColor ?> 0%, rgba(255,255,255,0) 100%);
            z-index: 1;
            box-shadow: <?= $statusShadow ?>;
            animation: pulse-ring 3s infinite ease-in-out;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.98); opacity: 0.8; }
            50% { transform: scale(1.02); opacity: 1; }
            100% { transform: scale(0.98); opacity: 0.8; }
        }

        /* Profile Typography */
        .profile-name {
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
            margin-bottom: 5px;
            position: relative;
            z-index: 1;
        }
        .profile-handle {
            color: #64748b;
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        /* Modern Badges */
        .status-dropdown {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 30px;
            background: rgba(255,255,255,0.8);
            border: 1px solid rgba(255,255,255,0.5);
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #334155;
            position: relative;
            z-index: 1;
        }
        .status-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: <?= $statusColor ?>;
            box-shadow: <?= $statusShadow ?>;
        }

        /* Grid Information */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            position: relative;
            z-index: 1;
        }

        .info-item {
            background: rgba(255,255,255,0.4);
            border: 1px solid rgba(255,255,255,0.6);
            padding: 20px;
            border-radius: 16px;
            transition: all 0.3s ease;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        
        .info-item:hover {
            background: rgba(255,255,255,0.7);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.04);
        }

        .info-icon-3d {
            width: 40px; height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%);
            box-shadow: 4px 4px 10px rgba(0,0,0,0.05), -4px -4px 10px rgba(255,255,255,0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: #ea580c; /* VTL Orange */
        }

        .info-content .label {
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        
        .info-content .val {
            font-size: 15px;
            color: #1e293b;
            font-weight: 600;
        }

        /* Sleek Button Group */
        .btn-sleek-group {
            display: flex;
            gap: 12px;
        }
        
        .btn-sleek {
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            border: none;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            text-decoration: none;
        }

        .btn-sleek-back {
            background: rgba(255,255,255,0.8);
            color: #475569;
            border: 1px solid rgba(255,255,255,0.5);
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        .btn-sleek-back:hover { background: #fff; transform: translateY(-1px); color: #0f172a;}

        .btn-sleek-edit {
            background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(234, 88, 12, 0.3);
        }
        .btn-sleek-edit:hover { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); transform: translateY(-1px); color: white;}

        .btn-sleek-delete {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.3);
        }
        .btn-sleek-delete:hover { background: linear-gradient(135deg, #f87171 0%, #ef4444 100%); transform: translateY(-1px); color: white;}

    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content">
            <!-- Header section removed from block to allow full cinematic immersion, 
                 we place actions right inside the glass panel -->
                 
            <div class="row justify-content-center mt-3">
                <div class="col-xl-10">
                    <div class="glass-panel">
                        
                        <!-- Top Actions -->
                        <div class="d-flex justify-content-between align-items-center mb-5" style="position: relative; z-index: 2;">
                            <div>
                                <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                    <i class="bi bi-person-bounding-box text-muted"></i> User Profile
                                </h5>
                            </div>
                            <div class="btn-sleek-group">
                                <a href="user-index.php" class="btn-sleek btn-sleek-back">
                                    <i class="bi bi-arrow-left"></i> Back
                                </a>
                                <a href="user-edit.php?id=<?= $id ?>" class="btn-sleek btn-sleek-edit">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </a>
                                <?php if ($id !== $_SESSION['id']): ?>
                                    <a href="#" class="btn-sleek btn-sleek-delete" onclick="confirmDelete(<?= $id ?>, '<?= addslashes($fullName) ?>')">
                                        <i class="bi bi-trash3-fill"></i> Delete
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="row align-items-center">
                            <!-- Left: Avatar & Identity -->
                            <div class="col-lg-4 text-center border-end border-light mb-4 mb-lg-0">
                                <div class="avatar-container">
                                    <div class="status-ring"></div>
                                    <?php if (!empty($user['avatar'])): ?>
                                        <div class="profile-avatar-3d" style="background-image: url('<?= htmlspecialchars($user['avatar']) ?>'); background-size:cover; background-position:center;"></div>
                                    <?php else: ?>
                                        <div class="profile-avatar-3d"><?= substr($fullName, 0, 1) ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <h1 class="profile-name"><?= $fullName ?></h1>
                                <div class="profile-handle">@<?= $safeName ?></div>
                                
                                <div class="d-flex flex-column align-items-center gap-3">
                                    <div class="status-dropdown">
                                        <div class="status-dot"></div>
                                        <?= strtoupper($user['status']) ?>
                                    </div>
                                    <span class="badge bg-white text-secondary border px-3 py-2 shadow-sm" style="border-radius: 8px;">
                                        <i class="bi bi-shield-check me-1"></i> ROLE: <?= strtoupper($user['role']) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Right: Contact Grid -->
                            <div class="col-lg-8 ps-lg-5">
                                <h6 class="fw-bold text-muted mb-4 text-uppercase" style="letter-spacing: 1px;">Contact Directory</h6>
                                
                                <div class="info-grid">
                                    <div class="info-item">
                                        <div class="info-icon-3d"><i class="bi bi-person-vcard"></i></div>
                                        <div class="info-content">
                                            <div class="label">Full Name</div>
                                            <div class="val"><?= !empty($user['full_name']) ? htmlspecialchars($user['full_name']) : '<span class="text-muted fw-normal fst-italic">Not provided</span>' ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-icon-3d"><i class="bi bi-envelope-at"></i></div>
                                        <div class="info-content">
                                            <div class="label">Email Address</div>
                                            <div class="val">
                                                <?php if (!empty($user['email'])): ?>
                                                    <a href="mailto:<?= htmlspecialchars($user['email']) ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($user['email']) ?></a>
                                                <?php else: ?>
                                                    <span class="text-muted fw-normal fst-italic">Not provided</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-icon-3d"><i class="bi bi-telephone"></i></div>
                                        <div class="info-content">
                                            <div class="label">Phone Number</div>
                                            <div class="val"><?= !empty($user['phone']) ? htmlspecialchars($user['phone']) : '<span class="text-muted fw-normal fst-italic">Not provided</span>' ?></div>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-icon-3d"><i class="bi bi-calendar3"></i></div>
                                        <div class="info-content">
                                            <div class="label">Account Created</div>
                                            <div class="val"><?= isset($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : 'Unknown' ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
        <?php include 'footer.php'; ?>
    </main>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/theme.min.js"></script>
    <script>
    function confirmDelete(userId, userName) {
        confirmAction(null, {
            type: 'link',
            target: `user-delete.php?id=${userId}`,
            title: 'Delete User?',
            text: `Are you sure you want to permanently delete user "${userName}"?`
        });
    }
    </script>
</body>
</html>
