<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
// All logged-in users can add packages

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = sanitize($_POST['name'] ?? '');
    $price         = sanitize($_POST['price'] ?? '');
    $service      = sanitize($_POST['service'] ?? '');
    $websitetype  = sanitize($_POST['websitetype'] ?? '');

    $descArray    = $_POST['description'] ?? [];
    $description  = implode("\n", array_filter(array_map('trim', $descArray)));

    $featureArray = $_POST['feature'] ?? [];
    $feature      = implode("\n", array_filter(array_map('trim', $featureArray)));

    $termsArray      = $_POST['termscondition'] ?? [];
    $termscondition  = implode("\n", array_filter(array_map('trim', $termsArray)));

    $stmt = $pdo->prepare("INSERT INTO packages (name, description, price, service, websitetype, feature, termscondition) VALUES (?, ?, ?, ?, ?, ?, ?)");

    if ($stmt->execute([$name, $description, $price, $service, $websitetype, $feature, $termscondition])) {
        header("Location: package.php?success=Package added successfully!");
        exit;
    } else {
        $msg = "❌ Error adding package.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add New Package | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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
        .remove-btn:hover { background: #ea5455; color: #fff !important; }
        .card-title-label { border-left: 4px solid #4361ee; padding-left: 10px; }
        .btn-soft-primary { background-color: rgba(67, 97, 238, 0.1); color: #4361ee !important; border: 1px solid #4361ee; font-weight: 600; }
        .btn-soft-success { background-color: rgba(40, 199, 111, 0.1); color: #28c76f !important; border: 1px solid #28c76f; font-weight: 600; }
        .btn-soft-warning { background-color: rgba(255, 159, 67, 0.1); color: #ff9f43 !important; border: 1px solid #ff9f43; font-weight: 600; }
    </style>
</head>

<body>
    <?php include './sidebar.php'; ?>
    <?php include './navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content">
            <div class="page-header p-4">
                <div class="page-header-left d-flex align-items-center">
                    <div class="page-header-title"><h5 class="m-b-10">Add New Package</h5></div>
                </div>
            </div>

            <div class="main-content p-4">
                <div class="card stretch stretch-full shadow-sm">
                    <div class="card-body">
                        <form method="POST" id="packageForm" onsubmit="return validatePackageForm(event)">
                            <div class="mb-5 d-flex align-items-center justify-content-between border-bottom pb-4">
                                <h5 class="fw-bold mb-0 card-title-label">Package Configuration</h5>
                                <div class="d-flex gap-2">
                                    <a href="package.php" class="btn btn-light-brand">Cancel</a>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Save Package</button>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">📦 Package Name</label>
                                    <input type="text" name="name" id="name" class="form-control" placeholder="Enter Package Name">
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">💰 Price</label>
                                    <input type="number" name="price" id="price" class="form-control" placeholder="Enter amount">
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">🛠 Service Category</label>
                                    <input type="text" name="service" id="service" class="form-control" placeholder="e.g. Web Development">
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-semibold">🌐 Website Type</label>
                                    <select name="websitetype" id="websitetype" class="form-control">
                                        <option value="">-- Select Type --</option>
                                        <option value="Static Website">Static Website</option>
                                        <option value="Semi Dynamic Website">Semi Dynamic Website</option>
                                        <option value="Fully Dynamic Website">Fully Dynamic Website</option>
                                        <option value="E-Commerce Website">E-Commerce Website</option>
                                        <option value="Basic Social media Package">Basic Social media Package</option>
                                          <option value="Basic Social media Package">Medium Social media Package</option>
                                            <option value="Basic Social media Package">Premium Social media Package</option>
                                        <option value="Custome Website">Custom Website</option>
                                    </select>
                                </div>

                                <hr class="my-4">

                                <div class="col-md-4 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold mb-0">📝 Description</label>
                                        <button type="button" class="btn btn-xs btn-soft-primary" onclick="addBox('descContainer', 'description[]', 'Line detail...')"><i class="bi bi-plus-lg"></i></button>
                                    </div>
                                    <div id="descContainer">
                                        <input type="text" name="description[]" class="form-control mb-2 desc-input" placeholder="Line detail...">
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold text-success mb-0">✅ Features</label>
                                        <button type="button" class="btn btn-xs btn-soft-success" onclick="addBox('featContainer', 'feature[]', 'Feature name...')"><i class="bi bi-plus-lg"></i></button>
                                    </div>
                                    <div id="featContainer">
                                        <input type="text" name="feature[]" class="form-control mb-2 feat-input" placeholder="Feature name...">
                                    </div>
                                </div>

                                <div class="col-md-4 mb-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <label class="form-label fw-bold text-warning mb-0">⚠️ Terms</label>
                                        <button type="button" class="btn btn-xs btn-soft-warning" onclick="addBox('termsContainer', 'termscondition[]', 'T&C detail...')"><i class="bi bi-plus-lg"></i></button>
                                    </div>
                                    <div id="termsContainer">
                                        <input type="text" name="termscondition[]" class="form-control mb-2 terms-input" placeholder="T&C detail...">
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php include './footer.php'; ?>
    </main>

    <script src="assets/vendors/js/vendors.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    
    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        function validatePackageForm(event) {
            const name = document.getElementById('name').value.trim();
            const price = document.getElementById('price').value.trim();
            const service = document.getElementById('service').value.trim();
            const websitetype = document.getElementById('websitetype').value;

            if (!name) { Toast.fire({ icon: 'error', title: 'Package Name is required' }); return false; }
            if (!price) { Toast.fire({ icon: 'error', title: 'Price is required' }); return false; }
            if (!service) { Toast.fire({ icon: 'error', title: 'Service Category is required' }); return false; }
            if (!websitetype) { Toast.fire({ icon: 'error', title: 'Please select a Website Type' }); return false; }

            const desc = document.querySelector('.desc-input').value.trim();
            if (!desc) { Toast.fire({ icon: 'error', title: 'Add at least one Description line' }); return false; }

            Toast.fire({ icon: 'success', title: 'Processing...' });
            return true;
        }

        function addBox(containerId, inputName, placeholder) {
            const container = document.getElementById(containerId);
            const row = document.createElement("div");
            row.className = "dynamic-row";
            
            let inputClass = "form-control mb-2";
            if(inputName.includes('description')) inputClass += " desc-input";
            
            row.innerHTML = `
                <input type="text" name="${inputName}" class="${inputClass}" placeholder="${placeholder}">
                <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="bi bi-trash fs-12"></i></button>
            `;
            container.appendChild(row);
        }

        // Sidebar Toggle Script
        document.querySelectorAll(".toggle-menu").forEach(btn=>{
            btn.addEventListener("click",()=>{
                btn.parentElement.classList.toggle("active");
            });
        });
    </script>
</body>
</html>