<?php
require 'config.php';
require 'functions.php';
requireLogin();

$file = $_GET['file'] ?? '';
?>
<html>
<head>
    <link rel="shortcut icon" type="image/x-icon" href="img/vtllogo.png" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        body { background: #fff; padding: 15px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .table-container { overflow: auto; max-height: 95vh; }
        table { font-size: 13px; width: 100%; border-collapse: collapse; background: white; }
        th, td { border: 1px solid #dee2e6; padding: 10px; text-align: left; min-width: 100px; }
        th { background: #f8f9fa !important; font-weight: bold; position: sticky; top: 0; z-index: 10; }
        tr:hover { background-color: #f1f5f9; }
        .alert-danger { border-radius: 8px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div id="output" class="table-container">
    <div class="text-center py-5" id="loader">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="mt-3 text-muted fw-bold">Loading Excel preview, please wait...</p>
    </div>
</div>

<script>
    // URL logic
    const relativePath = 'uploads/<?= htmlspecialchars($file) ?>';
    const fileUrl = window.location.origin + window.location.pathname.replace('preview-excel.php', '') + relativePath;

    console.log("Fetching file from:", fileUrl);

    fetch(fileUrl)
        .then(res => {
            if (!res.ok) {
                // Professional English Error Message
                throw new Error("The requested file could not be found on the server (404 Error).");
            }
            return res.arrayBuffer();
        })
        .then(buffer => {
            const workbook = XLSX.read(new Uint8Array(buffer), { 
                type: 'array',
                cellDates: true 
            });
            
            const firstSheetName = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[firstSheetName];
            
            const html = XLSX.utils.sheet_to_html(worksheet);
            
            document.getElementById('output').innerHTML = html;
            
            const table = document.querySelector('table');
            if(table) {
                table.classList.add('table', 'table-bordered', 'table-striped', 'table-hover');
            }
        })
        .catch(err => {
            
            document.getElementById('output').innerHTML = `
                <div class='alert alert-danger m-4 p-4'>
                    <div class="d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill fs-3 me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Preview Error</h5>
                            <p class="mb-0">${err.message}</p>
                        </div>
                    </div>
                    <hr>
                    <p class="mb-0 small text-dark">
                        <b>Troubleshooting:</b><br>
                        1. Verify that the file exists in the <strong>'uploads'</strong> directory.<br>
                        2. Check if the filename contains special characters or spaces.<br>
                        3. Ensure the file permissions allow public reading.
                    </p>
                </div>`;
            console.error(err);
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