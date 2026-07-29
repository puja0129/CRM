<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
if (!in_array($role, ['admin', 'sales', 'manager'])) {
    die("Access denied.");
}

$package = [];


$pid = 0;
if (isset($_GET['pid'])) {
    $pid = (int)$_GET['pid'];
} elseif (isset($_POST['pid'])) {
    $pid = (int)$_POST['pid'];
}

if ($pid > 0) {
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE pid = ?");
    $stmt->execute([$pid]);
    $package = $stmt->fetch();
    
    if (!$package) {
        die("Package not found.");
    }
} else {
    header("Location: package.php");
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_package'])) {
    $name        = sanitize($_POST['name']);
    $price       = sanitize($_POST['price']);
    $service     = sanitize($_POST['service']);
    $websitetype = sanitize($_POST['websitetype']);
    
   
    $descArray   = $_POST['description'] ?? [];
    $description = implode("\n", array_filter(array_map('trim', $descArray)));

  
    $featureArray = $_POST['feature'] ?? [];
    $feature      = implode("\n", array_filter(array_map('trim', $featureArray)));

    
    $termsArray     = $_POST['termscondition'] ?? [];
    $termscondition = implode("\n", array_filter(array_map('trim', $termsArray)));

    $stmt = $pdo->prepare("UPDATE packages SET name=?, description=?, price=?, service=?, websitetype=?, feature=?, termscondition=? WHERE pid=?");
    $stmt->execute([$name, $description, $price, $service, $websitetype, $feature, $termscondition, $pid]);

    header("Location: package.php?success=Package updated successfully");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Package</title>
     <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root { 
            --sidebar-width: 260px;
            --footer-height: 60px;
            --crm-bg: #f8f9fa; 
        }

        body {
            background-color: var(--crm-bg);
            margin: 0;
        }

        .nxl-container { 
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
            /* Footer ni jagya mate padding */
            padding-bottom: var(--footer-height) !important;
        }

        .nxl-content { 
            flex: 1 0 auto; 
        }

        footer {
            position: fixed;
            bottom: 0;
            right: 0;
            width: calc(100% - var(--sidebar-width));
            height: var(--footer-height);
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            transition: all 0.3s ease-in-out;
        }




        @media (max-width: 991px) {
            .nxl-container { margin-left: 0 !important; }
            footer { width: 100% !important; }
        }
        /* FIXED FOOTER LOGIC END */
        .dynamic-row { display: flex; gap: 8px; margin-bottom: 10px; }
        .remove-btn { color: #ea5455; cursor: pointer; border: 1px solid #ea5455; background: #feeaea; border-radius: 4px; padding: 5px 10px; transition: 0.3s; }
        
        /* Remove button hover style - text white thase pan background dark thase */
        .remove-btn:hover { background: #ea5455; color: #fff !important; }
        
        .card-title-label { border-left: 4px solid #4361ee; padding-left: 10px; }

        /* ADD REMARK BUTTON SUDHARO */
        .btn-soft-primary {
            background-color: rgba(67, 97, 238, 0.1);
            color: #4361ee !important;
            border: 1px solid #4361ee;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        /* Hover thay tyare color dark blue thase ane text visible raheshe */
        .btn-soft-primary:hover {
            background-color: #4361ee !important;
            color: #ffffff !important;
            box-shadow: 0 4px 8px rgba(67, 97, 238, 0.2);
        }

        /* Update Lead Button mate */
        .btn-primary:hover {
            background-color: #364fc7 !important;
            border-color: #364fc7 !important;
            color: white !important;
        }
   
        .card-title-label { border-left: 4px solid #4361ee; padding-left: 10px; }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title"><h5 class="m-b-10">Packages</h5></div>
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="package.php">Packages List</a></li>
                        <li class="breadcrumb-item">Edit Package</li>
                    </ul>
                </div>
            </div>

            <div class="main-content">
                <div class="card stretch stretch-full shadow-sm">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="pid" value="<?= $pid; ?>">
                            <input type="hidden" name="update_package" value="1">

                            <div class="mb-5 d-flex align-items-center justify-content-between border-bottom pb-4">
                                <h5 class="fw-bold mb-0">
                                    <span class="d-block mb-2 card-title-label">Editing: <?= htmlspecialchars($package['name']); ?></span>
                                    <span class="fs-12 fw-normal text-muted">Update all package details, features, and terms below.</span>
                                </h5>
                                <div class="d-flex gap-2">
                                    <a href="package.php" class="btn btn-light-brand">Cancel</a>
                                    <button type="submit" class="btn btn-primary"><i class="feather-save me-2"></i>Update Package</button>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">📦 Package Name</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="feather-package"></i></span>
                                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($package['name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">💰 Price (INR)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">₹</span>
                                        <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($package['price']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">🛠 Service</label>
                                    <input type="text" name="service" class="form-control" value="<?= htmlspecialchars($package['service']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold">🌐 Website Type</label>
                                    <select name="websitetype" class="form-control" required>
                                        <?php 
                                        $types = ["Static Website", "Semi Dynamic Website", "Fully Dynamic Website", "E-Commerce Website", "Basic Social media Package", "Medium Social Media Medium Package", "Premium Social Media Package", "Custome Website"];
                                        foreach($types as $t): ?>
                                            <option value="<?= $t ?>" <?= ($package['websitetype'] == $t) ? 'selected' : '' ?>><?= $t ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <hr class="my-4">

                                <div class="col-md-4 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold text-dark mb-0">📝 Description</label>
                                        <button type="button" class="btn btn-xs btn-soft-primary" onclick="addBox('descCont', 'description[]', 'Detail...')"><i class="feather-plus"></i></button>
                                    </div>
                                    <div id="descCont">
                                        <?php $items = explode("\n", $package['description']);
                                        foreach($items as $i): if(empty(trim($i))) continue; ?>
                                            <div class="dynamic-row">
                                                <input type="text" name="description[]" class="form-control" value="<?= htmlspecialchars(trim($i)); ?>">
                                                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold text-success mb-0">✅ Features</label>
                                        <button type="button" class="btn btn-xs btn-soft-success" onclick="addBox('featCont', 'feature[]', 'Feature...')"><i class="feather-plus"></i></button>
                                    </div>
                                    <div id="featCont">
                                        <?php $items = explode("\n", $package['feature']);
                                        foreach($items as $i): if(empty(trim($i))) continue; ?>
                                            <div class="dynamic-row">
                                                <input type="text" name="feature[]" class="form-control" value="<?= htmlspecialchars(trim($i)); ?>">
                                                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold text-warning mb-0">⚠️ T&C</label>
                                        <button type="button" class="btn btn-xs btn-soft-warning" onclick="addBox('termsCont', 'termscondition[]', 'Terms...')"><i class="feather-plus"></i></button>
                                    </div>
                                    <div id="termsCont">
                                        <?php $items = explode("\n", $package['termscondition']);
                                        foreach($items as $i): if(empty(trim($i))) continue; ?>
                                            <div class="dynamic-row">
                                                <input type="text" name="termscondition[]" class="form-control" value="<?= htmlspecialchars(trim($i)); ?>">
                                                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
         <?php include 'footer.php'; ?>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/common-init.min.js"></script>
    <script>
        function addBox(contId, name, placeholder) {
            const cont = document.getElementById(contId);
            const div = document.createElement("div");
            div.className = "dynamic-row";
            div.innerHTML = `<input type="text" name="${name}" class="form-control" placeholder="${placeholder}"><button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash"></i></button>`;
            cont.appendChild(div);
        }
    </script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>

    <!-- Sidebar Toggle Script -->
    <script>
    document.querySelectorAll(".toggle-menu").forEach(btn=>{
        btn.addEventListener("click",()=>{
            btn.parentElement.classList.toggle("active");
        });
    });
    </script>
</body>
</html>