<?php
require 'config.php';
require 'functions.php';
requireLogin();

$role = getUserRole();
// All logged-in users can view packages (edit/delete/add are admin-only via UI guards)

$stmt = $pdo->query("SELECT pid, name, description, price, service, websitetype, feature, termscondition FROM packages ORDER BY pid DESC");
$packages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Packages Management | CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="<?php echo $path_prefix; ?>img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* Vertical & Horizontal Scrollable Box */
        .data-scroll-box {
            max-height: 130px;
            overflow-y: auto; /* ઉપર-નીચે સ્ક્રોલ */
            overflow-x: auto; /* આડું સ્ક્રોલ (તમારી જરૂરિયાત મુજબ) */
            padding-bottom: 8px;
            padding-right: 5px;
        }

        /* Slim Scrollbar Styling */
        .data-scroll-box::-webkit-scrollbar { height: 5px; width: 5px; }
        .data-scroll-box::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        .data-scroll-box::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 10px; }
        .data-scroll-box::-webkit-scrollbar-thumb:hover { background: var(--crm-primary); }

        .list-item-pro {
            background: #fff;
            border: 1px solid #edf2f7;
            border-radius: 6px;
            padding: 6px 12px;
            margin-bottom: 5px;
            font-size: 12px;
            color: #4a5568;
            display: flex;
            align-items: center;
            gap: 8px;
            width: max-content; /* આનાથી લાઈન લાંબી થશે અને નીચે સ્ક્રોલબાર આવશે */
            min-width: 100%;
            white-space: nowrap; /* લખાણ નીચે નહીં વળે, સીધું જશે */
        }

        .table-avatar { 
            width: 42px; height: 42px; border-radius: 10px; 
            background: linear-gradient(135deg, var(--crm-primary), #3f37c9); 
            color: white; display: flex; align-items: center; justify-content: center; 
            font-weight: 700; box-shadow: 0 4px 12px rgba(67, 97, 238, 0.2);
        }

        .price-text { font-size: 16px; font-weight: 800; color: #10b981; }

        .badge-info-custom {
            background: #eef2ff; color: #4361ee; font-size: 10px; font-weight: 700;
            padding: 3px 8px; border-radius: 4px; display: inline-block; margin-top: 4px;
            border: 1px solid #dbeafe;
        }

        .custom-table thead th {
            background: #f1f5f9; text-transform: uppercase; font-size: 11px;
            letter-spacing: 0.5px; font-weight: 700; color: #64748b; padding: 15px; border: none;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>
    <?php include 'navbar.php'; ?>

    <main class="nxl-container">
        <div class="nxl-content p-4">
            <div class="page-header d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Company Packages</h4>
                    <p class="text-muted small mb-0">Professional CRM Package Management</p>
                </div>
                <a href="package-add.php" class="btn btn-primary d-flex align-items-center gap-2 px-4 rounded-pill shadow">
                    <i class="bi bi-plus-circle"></i> Add New Package
                </a>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 custom-table">
                            <thead>
                                <tr>
                                    <th class="ps-4">ID</th>
                                    <th width="220">Package Identity</th>
                                    <th width="320">Description (Scrollable)</th>
                                    <th width="180">Investment & Type</th>
                                    <th width="320">Key Features</th>
                                    <?php if ($role === 'admin'): ?><th class="text-end pe-4">Actions</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $sr_no = 1;
                                foreach ($packages as $pkg): ?>
                                <tr>
                                    <td class="ps-4 text-muted fw-bold"><?= $sr_no++; ?></td>
                                    
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="table-avatar"><?= strtoupper(substr($pkg['name'], 0, 1)); ?></div>
                                            <div>
                                                <div class="fw-bold text-dark fs-14"><?= htmlspecialchars($pkg['name']); ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($pkg['service']); ?></small>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="data-scroll-box">
                                            <?php 
                                            $desc_lines = explode("\n", $pkg['description']);
                                            foreach ($desc_lines as $d): 
                                                if(trim($d) == "") continue; ?>
                                                <div class="list-item-pro">
                                                    <i class="bi bi-info-circle-fill text-primary"></i>
                                                    <span><?= htmlspecialchars(trim($d)) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="price-text">₹<?= number_format($pkg['price'], 2); ?></div>
                                        <span class="badge-info-custom"><?= htmlspecialchars($pkg['websitetype']); ?></span>
                                    </td>

                                    <td>
                                        <div class="data-scroll-box">
                                            <?php 
                                            $features = explode("\n", $pkg['feature']);
                                            foreach ($features as $f): 
                                                if(trim($f) == "") continue; ?>
                                                <div class="list-item-pro" style="border-left: 3px solid #10b981;">
                                                    <i class="bi bi-check-circle-fill text-success"></i>
                                                    <span><?= htmlspecialchars(trim($f)) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>

                                    <?php if ($role === 'admin'): ?>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-2">
                                            <form action="package-edit.php" method="post" class="m-0">
                                                <input type="hidden" name="pid" value="<?= $pkg['pid']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil-square text-success"></i></button>
                                            </form>
                                            <form id="delete-form-<?= $pkg['pid']; ?>" action="package-delete.php" method="post" class="m-0">
                                                <?= csrfInput(); ?>
                                                <input type="hidden" name="pid" value="<?= $pkg['pid']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light border" title="Delete Package" onclick="return confirm('Are you sure you want to delete this package?');"><i class="bi bi-trash3 text-danger"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php include './footer.php'; ?>
    </main>
    <script src="assets/js/bootstrap.bundle.min.js"></script>

    <script>


    document.querySelectorAll(".toggle-menu").forEach(btn=>{
        btn.addEventListener("click",()=>{
            btn.parentElement.classList.toggle("active");
        });
    });

    $(document).ready(function() {
        <?php
        $flash = getFlash();
        if ($flash):
        ?>
        Swal.fire({
            icon: '<?= $flash['type'] === 'success' ? 'success' : 'error' ?>',
            title: '<?= htmlspecialchars($flash['msg']) ?>',
            text: '<?= htmlspecialchars($flash['detail'] ?? '') ?>',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        <?php elseif (isset($_GET['success'])): ?>
        Swal.fire({
            icon: 'success',
            title: '<?= htmlspecialchars($_GET['success']) ?>',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        <?php elseif (isset($_GET['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: '<?= htmlspecialchars($_GET['error']) ?>',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        <?php endif; ?>
    });
    </script>
</body>

</html>