<?php
require '../config.php';
require '../functions.php';
requireLogin();

$role = getUserRole();
if ($role !== 'hr' && $role !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

$target_email = isset($_GET['to']) ? $_GET['to'] : (isset($_GET['email']) ? $_GET['email'] : '');
$target_name = isset($_GET['name']) ? $_GET['name'] : 'User';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Compose Mail | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png" />
    <link rel="stylesheet" type="text/css" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" type="text/css" href="../assets/css/theme.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7fe; font-family: 'Inter', sans-serif; }
        .mail-card { border-radius: 15px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .preview-box { background: #fff; border-radius: 12px; padding: 25px; border: 1px solid #e0e6ed; min-height: 250px; position: sticky; top: 20px; }
        .recipient-box { background: #eef2ff; border: 1px solid #dbeafe; padding: 12px 15px; border-radius: 10px; display: flex; align-items: center; }
        
        /* Attachment Section Styling */
        #attachmentSection { display: none; background: #f8fafc; border: 1.5px dashed #cbd5e0; padding: 15px; border-radius: 10px; margin-top: 10px; transition: 0.3s; }
        .attach-btn { color: #4361ee; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .attach-btn:hover { color: #374dc7; }
    </style>
</head>

<body>
    <?php include '../sidebar.php'; include '../navbar.php'; ?>
    <main class="nxl-container p-4">
        <div class="nxl-content">
            <div class="row justify-content-center">
            <div class="col-lg-11 col-xl-10">
                
                <div class="d-flex align-items-center mb-4">
                    <a href="../dashboard.php" class="btn btn-white shadow-sm rounded-circle me-3"><i class="bi bi-arrow-left"></i></a>
                    <div>
                        <h4 class="fw-bold mb-0">New Message</h4>
                        <p class="text-muted small mb-0">Compose official communication</p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-7">
                        <div class="card mail-card mb-4">
                            <div class="card-body p-4">
                                <form action="process_mail.php" method="POST" enctype="multipart/form-data">
                                    
                                    <div class="mb-4">
                                        <label class="form-label small fw-bold text-uppercase text-muted">To</label>
                                        <div class="recipient-box">
                                            <i class="bi bi-person-circle text-primary fs-5 me-3"></i>
                                            <div>
                                                <div class="fw-bold text-dark"><?= htmlspecialchars($target_email) ?></div>
                                                <input type="hidden" name="to_email" value="<?= htmlspecialchars($target_email) ?>">
                                                <input type="hidden" name="to_name" value="<?= htmlspecialchars($target_name) ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label small fw-bold text-uppercase text-muted">Subject</label>
                                        <input type="text" name="subject" id="mailSubject" class="form-control border-2 shadow-none" placeholder="Enter subject line" required onkeyup="updatePreview()">
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label small fw-bold text-uppercase text-muted">Message</label>
                                        <textarea name="message" id="mailMessage" class="form-control border-2 shadow-none" rows="8" placeholder="Write your message here..." required onkeyup="updatePreview()"></textarea>
                                    </div>

                                    <div class="mb-4">
                                        <a onclick="toggleAttachment()" class="attach-btn">
                                            <i class="bi bi-paperclip"></i> Add Attachments (PDF/Images)
                                        </a>

                                        <div id="attachmentSection">
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label class="small fw-bold text-muted">PDF File</label>
                                                    <input type="file" name="pdf_file" class="form-control form-control-sm" accept=".pdf" onchange="showAttachStatus()">
                                                </div>
                                                <div class="col-6">
                                                    <label class="small fw-bold text-muted">Image</label>
                                                    <input type="file" name="img_file" class="form-control form-control-sm" accept="image/*" onchange="showAttachStatus()">
                                                </div>
                                            </div>
                                            <small class="text-muted mt-2 d-block" style="font-size: 10px;">Max size: 5MB per file</small>
                                        </div>
                                    </div>

                                    <div class="d-grid mt-4">
                                        <button type="submit" name="send_mail" class="btn btn-primary btn-lg shadow-sm">
                                            <i class="bi bi-send-fill me-2"></i> Send Message
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-uppercase text-muted">Live Preview</label>
                        <div class="preview-box shadow-sm">
                            <div class="border-bottom pb-2 mb-3">
                                <h6 id="previewSubject" class="fw-bold text-dark mb-0">Subject Preview</h6>
                            </div>
                            <p class="small text-muted mb-3">Hi <?= htmlspecialchars($target_name) ?>,</p>
                            <div id="previewBody" class="text-muted small" style="min-height: 100px;">Message content will appear here...</div>
                            
                            <div id="attachIndicator" class="mt-3 p-2 bg-light rounded d-none" style="font-size: 11px;">
                                <i class="bi bi-paperclip text-primary"></i> <span id="fileStatus">Files attached</span>
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <p class="mb-0 fw-bold small text-primary">VTL CRM HR Team</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleAttachment() {
            var section = document.getElementById("attachmentSection");
            if (section.style.display === "none" || section.style.display === "") {
                section.style.display = "block";
            } else {
                section.style.display = "none";
            }
        }

        function showAttachStatus() {
            document.getElementById("attachIndicator").classList.remove("d-none");
        }

        function updatePreview() {
            const subjectInput = document.getElementById('mailSubject');
            const messageInput = document.getElementById('mailMessage');
            
            document.getElementById('previewSubject').innerText = subjectInput.value || "Subject Preview";
            document.getElementById('previewBody').innerText = messageInput.value || "Message content will appear here...";
        }
            </div>
        </div>
        <?php include '../footer.php'; ?>
    </main>
    <script src="../assets/vendors/js/vendors.min.js"></script>
</body>
</html>
