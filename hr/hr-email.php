<?php
require '../config.php';
require '../functions.php';
require 'db_check.php';
require 'mail_config.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

requireLogin();

$user_id = $_SESSION['id'];
$role = getUserRole();

if ($role !== 'admin' && $role !== 'hr') {
    header('Location: ../dashboard.php');
    exit;
}

$success = '';
$error = '';
$debug_info = '';

// Fetch contacts for dropdown
$contacts = $pdo->query("SELECT id, name, email, department FROM employee_emails ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch templates for dropdown
$templates = $pdo->query("SELECT * FROM email_templates ORDER BY designation")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to_id = (int) ($_POST['to_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['body'] ?? '');

    if (!$to_id || !$subject || !$body) {
        $error = 'Please fill all fields including selecting a recipient.';
    } else {
        // Get recipient info
        $recStmt = $pdo->prepare("SELECT name, email FROM employee_emails WHERE id = ?");
        $recStmt->execute([$to_id]);
        $recipient = $recStmt->fetch(PDO::FETCH_ASSOC);

        if (!$recipient) {
            $error = 'Invalid recipient selected.';
        } else {
            $to_name = $recipient['name'];
            $to_email = $recipient['email'];

            $emailBody = "
            <html><body style='font-family:Inter,sans-serif;background:#f4f7fe;padding:30px;'>
                <div style='max-width:580px;margin:auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.07);'>
                    <div style='background:linear-gradient(135deg,#4361ee,#7c3aed);padding:28px 32px;color:#fff;'>
                        <h2 style='margin:0;font-size:20px;'>VTL CRM HR Team</h2>
                        <p style='margin:6px 0 0;opacity:.8;font-size:13px;'>This is an official communication from HR.</p>
                    </div>
                    <div style='padding:28px 32px;'>
                        <p style='color:#374151;font-size:14px;'>Dear <strong>" . htmlspecialchars($to_name) . "</strong>,</p>
                        <div style='line-height:1.8;color:#374151;font-size:14px;white-space:pre-line;'>" . nl2br(htmlspecialchars($body)) . "</div>
                        <hr style='border:none;border-top:1px solid #e5e7eb;margin:24px 0;'>
                        <p style='color:#9ca3af;font-size:12px;'>This email was sent via <strong>VTL CRM HR System</strong>. Please do not reply to this email directly.</p>
                    </div>
                </div>
            </body></html>";

            // PHPMailer Setup
            $mail = new PHPMailer(true);
            $status = 'Failed';
            $errorMessage = '';

            try {
                // Enable verbose debug output (comment out in production)
                $mail->SMTPDebug = 0; // Change to 2 for debugging
                $mail->Debugoutput = function ($str, $level) use (&$debug_info) {
                    $debug_info .= "$str\n";
                };

                $mail->isSMTP();
                $mail->Host = MAIL_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = MAIL_USERNAME;
                $mail->Password = MAIL_PASSWORD;
                $mail->SMTPSecure = MAIL_ENCRYPTION;
                $mail->Port = MAIL_PORT;

                // Additional settings for reliability
                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );

                $mail->Timeout = 30;

                $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
                $mail->addAddress($to_email, $to_name);
                $mail->addReplyTo(MAIL_FROM_EMAIL, MAIL_FROM_NAME);

                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $emailBody;
                $mail->AltBody = strip_tags($body);
                $mail->CharSet = 'UTF-8';

                $mail->send();
                $status = 'Sent';
                $success = "✅ Email sent successfully to <strong>" . htmlspecialchars($to_name) . "</strong> (" . htmlspecialchars($to_email) . ")!";

            } catch (Exception $e) {
                $status = 'Failed';
                $errorMessage = $mail->ErrorInfo;

                // Detailed error message
                $error = "<strong>❌ Email Failed to Send</strong><br>";
                $error .= "<strong>Error:</strong> " . htmlspecialchars($errorMessage) . "<br>";
                $error .= "<strong>Recipient:</strong> " . htmlspecialchars($to_email) . "<br><br>";
                $error .= "<strong>Common Fixes:</strong><br>";
                $error .= "1. Check <code>mail_config.php</code> - verify Gmail credentials<br>";
                $error .= "2. Enable 2-Step Verification on Gmail<br>";
                $error .= "3. Generate App Password (not regular password)<br>";
                $error .= "4. Make sure <code>MAIL_HOST = 'smtp.gmail.com'</code><br>";
                $error .= "5. Port should be <code>587</code> or <code>465</code><br>";
                $error .= "6. Enable 'Less secure app access' (if not using App Password)<br>";
            }

            // CRITICAL FIX: Log with correct status
            try {
                $logStmt = $pdo->prepare("INSERT INTO email_logs (sent_by, to_name, to_email, subject, body, status, sent_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $logStmt->execute([$user_id, $to_name, $to_email, $subject, $body, $status]);
            } catch (PDOException $e) {
                // If sent_at column doesn't exist, try without it
                $logStmt = $pdo->prepare("INSERT INTO email_logs (sent_by, to_name, to_email, subject, body, status) VALUES (?, ?, ?, ?, ?, ?)");
                $logStmt->execute([$user_id, $to_name, $to_email, $subject, $body, $status]);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Compose Email | VTL CRM</title>
    <link rel="shortcut icon" type="image/x-icon" href="../img/vtllogo.png" />
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/theme.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root {
            --crm-primary: #4361ee;
            --sidebar-width: 260px;
        }

        body {
            background-color: #f4f7fe;
            font-family: 'Inter', sans-serif;
            color: #2b3674;
        }

        .nxl-container {
            margin-left: 260px;
            transition: all 0.3s ease;
        }

        .footer {
            position: fixed;
            bottom: 0;
            right: 0;
            left: var(--sidebar-width);
            height: 60px;
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        @media (max-width: 991px) {
            .nxl-container {
                margin-left: 0 !important;
            }

            .footer {
                left: 0 !important;
            }
        }

        .nxl-content {
            padding-bottom: 80px;
        }

        .page-header-card {
            background: linear-gradient(135deg, #7c3aed 0%, #4361ee 100%);
            border-radius: 16px;
            padding: 28px 32px;
            color: #fff;
            margin-bottom: 28px;
        }

        .compose-card {
            background: #fff;
            border-radius: 16px;
            border: none;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            overflow: hidden;
        }

        .compose-toolbar {
            border-bottom: 1px solid #eef2ff;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .compose-field {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            border-bottom: 1px solid #f1f5f9;
        }

        .compose-label {
            width: 80px;
            font-size: 13px;
            font-weight: 700;
            color: #6b7a99;
            flex-shrink: 0;
        }

        .compose-field .form-control,
        .compose-field .form-select {
            border: none;
            padding: 0;
            font-size: 14px;
            background: transparent;
        }

        .compose-field .form-control:focus,
        .compose-field .form-select:focus {
            box-shadow: none;
        }

        .compose-body {
            padding: 20px;
        }

        .compose-body textarea {
            border: none;
            width: 100%;
            min-height: 280px;
            resize: vertical;
            font-size: 14px;
            color: #374151;
            line-height: 1.8;
            outline: none;
            font-family: 'Inter', sans-serif;
        }

        .btn-send {
            background: linear-gradient(135deg, #7c3aed, #4361ee);
            border: none;
            border-radius: 10px;
            padding: 10px 28px;
            font-weight: 700;
            color: #fff;
        }

        .btn-send:hover {
            opacity: .9;
            color: #fff;
        }

        .alert {
            border-radius: 12px;
            border: none;
        }

        .smtp-config-card {
            background: #fffbeb;
            border: 2px solid #fbbf24;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <?php include '../sidebar.php';
    include '../navbar.php'; ?>
    <main class="nxl-container">
        <div class="nxl-content container-fluid py-4">

            <div class="page-header-card">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div
                        style="background:rgba(255,255,255,.15);border-radius:12px;width:52px;height:52px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;">
                        <i class="bi bi-envelope-paper"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-1 text-white">Compose Email</h4>
                        <p class="mb-0 opacity-75 small text-white">Send official HR communications to employees</p>
                    </div>
                    <div class="ms-auto d-flex gap-2">
                        <a href="hr-email-log.php" class="btn btn-sm fw-bold"
                            style="background:rgba(255,255,255,.2);color:#fff;border-radius:8px;">
                            <i class="bi bi-clock-history me-1"></i> Sent Log
                        </a>
                        <a href="hr-manage-emails.php" class="btn btn-sm fw-bold"
                            style="background:rgba(255,255,255,.2);color:#fff;border-radius:8px;">
                            <i class="bi bi-people me-1"></i> Contacts
                        </a>
                    </div>
                </div>
            </div>

            <!-- SMTP Config Check -->
            <?php if (!defined('MAIL_HOST') || MAIL_HOST === 'smtp.gmail.com' && (!defined('MAIL_PASSWORD') || empty(MAIL_PASSWORD))): ?>
                <div class="smtp-config-card">
                    <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>SMTP Not
                        Configured</h6>
                    <p class="mb-2 small">Email sending requires Gmail SMTP configuration. Create
                        <code>hr/mail_config.php</code>:</p>
                    <pre class="bg-white p-3 rounded small mb-0" style="border: 1px solid #e5e7eb;"><code>&lt;?php
    define('MAIL_HOST', 'smtp.gmail.com');
    define('MAIL_PORT', 587);
    define('MAIL_USERNAME', 'your-email@gmail.com');
    define('MAIL_PASSWORD', 'your-app-password'); // Generate from Google Account
    define('MAIL_ENCRYPTION', 'tls');
    define('MAIL_FROM_EMAIL', 'your-email@gmail.com');
    define('MAIL_FROM_NAME', 'VTL CRM HR');
    ?&gt;</code></pre>
                    <p class="mt-2 mb-0 small"><strong>Generate App Password:</strong> Google Account → Security → 2-Step
                        Verification → App Passwords</p>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <?php if (empty($contacts)): ?>
                <div class="alert alert-warning rounded-3">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    No email contacts found. Please <a href="hr-manage-emails.php">add contacts first</a> before composing
                    an email.
                </div>
            <?php else: ?>

                <div class="row g-4">
                    <div class="col-lg-8">
                        <form method="POST" id="emailForm">
                            <div class="compose-card">
                                <div class="compose-toolbar">
                                    <button type="submit" class="btn-send">
                                        <i class="bi bi-send me-2"></i>Send Email
                                    </button>
                                    <button type="reset" class="btn btn-sm btn-light ms-2" style="border-radius:8px;">
                                        <i class="bi bi-trash me-1"></i> Clear
                                    </button>
                                </div>

                                <div class="compose-field">
                                    <span class="compose-label">To:</span>
                                    <select name="to_id" id="toSelect" class="form-select" required
                                        onchange="updatePreview()">
                                        <option value="">— Select Recipient —</option>
                                        <?php foreach ($contacts as $c): ?>
                                            <option value="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['name']) ?>"
                                                data-email="<?= htmlspecialchars($c['email']) ?>"
                                                data-dept="<?= htmlspecialchars($c['department'] ?? '') ?>"
                                                <?= (($_POST['to_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($c['name']) ?>
                                                &lt;<?= htmlspecialchars($c['email']) ?>&gt;<?= $c['department'] ? ' — ' . $c['department'] : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Template Selection -->
                                <div class="compose-field" style="background: #f8faff; border-bottom: 2px solid #eef2ff;">
                                    <span class="compose-label text-primary">Format:</span>
                                    <select id="template_id" class="form-select fw-bold text-primary"
                                        onchange="applyTemplate()">
                                        <option value="">— Use Email Format / Template —</option>
                                        <?php foreach ($templates as $t): ?>
                                            <option value="<?= $t['id'] ?>"
                                                data-subject="<?= htmlspecialchars($t['subject_line']) ?>"
                                                data-body="<?= htmlspecialchars($t['template_body']) ?>">
                                                <?= htmlspecialchars($t['designation']) ?> (<?= $t['email_type'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <a href="hr-templates.php" class="ms-2 text-primary" title="Manage Formats"><i
                                            class="bi bi-gear-fill"></i></a>
                                </div>

                                <div class="compose-field">
                                    <span class="compose-label">Subject:</span>
                                    <input type="text" name="subject" id="subject" class="form-control" required
                                        placeholder="Enter email subject..."
                                        value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>">
                                </div>

                                <div class="compose-body">
                                    <textarea name="body" id="body" placeholder="Write your message here..."
                                        required><?= htmlspecialchars($_POST['body'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </form>
                    </div>

                   
                </div>
            <?php endif; ?>

        </div>
        <?php include '../footer.php'; ?>
    </main>
    <script src="../assets/vendors/js/vendors.min.js"></script>
    <script>
        function updatePreview() {
            const sel = document.getElementById('toSelect');
            const opt = sel.options[sel.selectedIndex];
            const preview = document.getElementById('recipientPreview');
            const content = document.getElementById('previewContent');
            if (!opt.value) { preview.style.display = 'none'; return; }
            preview.style.display = 'block';
            const name = opt.getAttribute('data-name');
            const email = opt.getAttribute('data-email');
            const dept = opt.getAttribute('data-dept');
            content.innerHTML = `
        <div class="d-flex align-items-center gap-3 mb-3">
            <div style="width:44px;height:44px;border-radius:50%;background:#eef2ff;color:#4361ee;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:16px;">${name.charAt(0).toUpperCase()}</div>
            <div><div class="fw-bold">${name}</div><small class="text-muted">${email}</small></div>
        </div>
        ${dept ? `<span style="background:#f0fdf4;color:#059669;font-size:11px;padding:4px 10px;border-radius:6px;font-weight:600;">${dept}</span>` : ''}
    `;
        }
        function applyTemplate() {
            const sel = document.getElementById('template_id');
            const opt = sel.options[sel.selectedIndex];
            if (!opt.value) return;

            const subject = opt.getAttribute('data-subject');
            const body = opt.getAttribute('data-body');

            if (subject) document.getElementById('subject').value = subject;
            if (body) document.getElementById('body').value = body;
        }
        document.addEventListener('DOMContentLoaded', updatePreview);
    </script>
</body>

</html>