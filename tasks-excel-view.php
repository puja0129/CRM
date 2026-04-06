<?php
require 'config.php';
require 'functions.php';
requireLogin();

$task_id = $_GET['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $row_ids = $_POST['row_id'] ?? [];
    $col_data = $_POST['col_data'] ?? [];

    foreach ($row_ids as $index => $row_id) {
        $cols = $col_data[$index] ?? [];
        $col_json = json_encode($cols, JSON_UNESCAPED_UNICODE);

        $stmt = $pdo->prepare("UPDATE task_excel_data SET col_data = ? WHERE id = ?");
        $stmt->execute([$col_json, $row_id]);
    }
    header("Location: tasks-excel-view.php?id=$task_id&updated=1");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM task_excel_data WHERE task_id = ? ORDER BY `row_number` ASC");
$stmt->execute([$task_id]);
$excel_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Edit Excel Data</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
     <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f6f9;
        }

        /* Sidebar */
        .sidebar {
            /* border: 2px solid black; */
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: linear-gradient(135deg, #cacaca, #ffffffff);
            /* color: #000; */
            padding-top: 60px;
            z-index: 1000;
        }

        .sidebar-header {
            background: linear-gradient(135deg, #ffffffff, #cacaca);
            padding: 12.5px;
            font-size: 1.1rem;
            font-weight: bold;
            color: #000;
        }

        .sidebar .nav-link {
            padding: 12px 20px;
            color: #000;
        }

        .sidebar .nav-link.active {
            background: #ffffffff;
            color: #000000ff;
        }

        .sidebar .nav-link:hover {
            background: #ffffffff;
            color: #000000ff;
        }

        /* Topbar */
        .topbar {
            height: 60px;
            position: fixed;
            top: 0;
            left: 250px;
            right: 0;
            background: #fff;
            border-bottom: 1px solid #e0e0e0;
            z-index: 999;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .topbar h5 {
            margin: 0;
            font-weight: bold;
        }

        /* Content */
        .content {
            margin-left: 250px;
            padding: 20px;
            padding-top: 80px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                left: -250px;
            }

            .sidebar.active {
                left: 0;
            }

            .topbar {
                left: 0;
            }

            .content {
                margin-left: 0;
                padding-top: 80px;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div id="sidebar" class="sidebar">
        <div class="sidebar-header" style="margin-top: -60px;">
            <img src="./img/vtl.png" alt="CRM Logo" class="img-fluid" style="max-width: 200px;">
        </div>
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
            <a href="leads.php" class="nav-link"><i class="bi bi-people-fill me-2"></i> Leads</a>
            <a href="tasks.php" class="nav-link active"><i class="bi bi-list-check me-2"></i> Tasks</a>
            <a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
        </nav>
    </div>

    <!-- Topbar -->
    <div class="topbar">
        <div class="d-flex align-items-center">
            <button class="btn btn-outline-dark d-md-none me-2" id="sidebarToggleTop"><i class="bi bi-list"></i></button>
            <h5>Edit Excel Data</h5>
        </div>
        <div class="d-flex align-items-center">
            <div class="dropdown">
                <a class="text-dark dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-4 me-2"></i>
                    <?= htmlspecialchars($_SESSION['username']) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <!-- <li><a class="dropdown-item" href="profile.php">Profile</a></li> -->
                    <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Content -->
    <div class="content">
        <!-- <h2>Edit Excel Data for Task #<?= htmlspecialchars($task_id) ?></h2> -->

        <?php if (!empty($_GET['updated'])): ?>
            <div class="alert alert-success">Excel data updated successfully!</div>
        <?php endif; ?>

        <?php if ($excel_rows): ?>
            <form method="post">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <?php foreach ($excel_rows as $rowIndex => $row): ?>
                            <tr>
                                <?php
                                $columns = json_decode($row['col_data'], true);
                                foreach ($columns as $colIndex => $colValue):
                                ?>
                                    <td>
                                        <input type="text" name="col_data[<?= $rowIndex ?>][]" value="<?= htmlspecialchars($colValue) ?>" class="form-control">
                                    </td>
                                <?php endforeach; ?>
                                <input type="hidden" name="row_id[]" value="<?= $row['id'] ?>">
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary">Update Excel Data</button>
                <a href="tasks.php" class="btn btn-secondary">← Back to Tasks</a>
            </form>
        <?php else: ?>
            <div class="alert alert-warning">No Excel data found for this task.</div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#sidebarToggleTop').on('click', function() {
                $('#sidebar').toggleClass('active');
            });
        });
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