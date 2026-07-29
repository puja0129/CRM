<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';
require '../config.php';
require '../functions.php';
require 'db_check.php';

requireLogin();

if (isset($_POST['send_mail'])) {

    $to_email = $_POST['to_email'];
    $to_name = $_POST['to_name'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    $sender_id = $_SESSION['id'];

    $mail = new PHPMailer(true);

    try {
        // ================= SMTP SETTINGS =================
        $mail->isSMTP();
        $mail->Host = 'smtp.hostinger.com';
        $mail->SMTPAuth = true;

        // ✅ YOUR GMAIL
        $mail->Username = 'hr@vibetechlabs.com';

        // ✅ FIXED PASSWORD (NO SPACES)
        $mail->Password = 'Vibe@4880';

        // ✅ CORRECT ENCRYPTION
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 30;

        // 🔍 DEBUG (TURN OFF AFTER TEST)
        // $mail->SMTPDebug = 2;

        // ================= SENDER =================
        $mail->setFrom('hr@vibetechlabs.com', 'VTL CRM - HR Department');
        $mail->addAddress($to_email, $to_name);
        $mail->addReplyTo('hr@vibetechlabs.com', 'VTL CRM HR');

        // ================= ATTACHMENTS =================
        if (!empty($_FILES['pdf_file']['tmp_name'])) {
            $mail->addAttachment($_FILES['pdf_file']['tmp_name'], $_FILES['pdf_file']['name']);
        }

        if (!empty($_FILES['img_file']['tmp_name'])) {
            $mail->addAttachment($_FILES['img_file']['tmp_name'], $_FILES['img_file']['name']);
        }

        // ================= EMAIL BODY =================
        $mail->isHTML(true);
        $mail->Subject = $subject;

        $mail->Body = "
        <div style='font-family: Arial, sans-serif; border: 1px solid #e0e0e0; padding: 20px; max-width: 600px; margin: auto; border-radius: 10px;'>
            <h2 style='color: #4361ee;'>VTL CRM Official Mail</h2>

            <p>Hello <strong>" . htmlspecialchars($to_name) . "</strong>,</p>

            <div style='background:#f9f9f9;padding:15px;border-radius:5px;line-height:1.6;'>
                " . nl2br(htmlspecialchars($message)) . "
            </div>

            <br>
            <p style='font-size:12px;color:#888;'>
                This is an official communication from VTL CRM System.<br>
                Please do not reply directly.<br><br>
                © " . date('Y') . " VTL CRM
            </p>
        </div>";

        $mail->AltBody = strip_tags($message);

        // ================= SEND =================
        if ($mail->send()) {

            // ✅ LOG SUCCESS
            $stmt = $pdo->prepare("
                INSERT INTO email_logs 
                (sent_by, to_email, to_name, subject, body, status, sent_at) 
                VALUES (?, ?, ?, ?, ?, 'Sent', NOW())
            ");

            $stmt->execute([$sender_id, $to_email, $to_name, $subject, $message]);

            echo "<script>
                alert('✅ Email Sent Successfully!');
                window.location.href='hr-email-log.php';
            </script>";
        }

    } catch (Exception $e) {

        // ❌ LOG FAILURE
        $stmt = $pdo->prepare("
            INSERT INTO email_logs 
            (sent_by, to_email, to_name, subject, body, status, sent_at) 
            VALUES (?, ?, ?, ?, ?, 'Failed', NOW())
        ");
        $stmt->execute([$sender_id, $to_email, $to_name, $subject, $message]);

        echo "<script>
            alert('❌ Mail Error: " . addslashes($mail->ErrorInfo) . "');
            window.history.back();
        </script>";
    }

} else {
    header("Location: ../dashboard.php");
    exit();
}
?>