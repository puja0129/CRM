<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; 
require 'config.php';
require 'functions.php';
requireLogin();

if (isset($_POST['send_mail'])) {
    $to_email = $_POST['to_email'];
    $to_name  = $_POST['to_name'];
    $subject  = $_POST['subject'];
    $message  = $_POST['message'];
    $sender_id = $_SESSION['user_id']; 

    $mail = new PHPMailer(true);

    try {
        // --- Server Settings ---
        $mail->isSMTP();
        $mail->CharSet = 'UTF-8';
        $mail->Host       = 'smtp.hostinger.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'hr@vibetechlabs.com'; 
        $mail->Password   = 'Vibe@4880';  
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // --- Spam Prevention Headers ---
        $mail->XMailer = 'Microsoft Outlook'; 
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // --- Recipients ---
        $mail->setFrom('hr@vibetechlabs.com', 'VTL CRM - HR Department');
        $mail->addAddress($to_email, $to_name);

        // --- ATTACHMENTS LOGIC ---
        if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
            $mail->addAttachment($_FILES['pdf_file']['tmp_name'], $_FILES['pdf_file']['name']);
        }
        if (isset($_FILES['img_file']) && $_FILES['img_file']['error'] === UPLOAD_ERR_OK) {
            $mail->addAttachment($_FILES['img_file']['tmp_name'], $_FILES['img_file']['name']);
        }

       
        $mail->isHTML(true);
        $mail->Subject = $subject;
        
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; border: 1px solid #e0e0e0; padding: 20px; max-width: 600px; margin: auto; border-radius: 10px;'>
                <h2 style='color: #4361ee; border-bottom: 2px solid #4361ee; padding-bottom: 10px;'>VTL CRM Official Mail</h2>
                <p>Hello <strong>$to_name</strong>,</p>
                <div style='background: #f9f9f9; padding: 15px; border-radius: 5px; color: #444; line-height: 1.6;'>
                    " . nl2br(htmlspecialchars($message)) . "
                </div>
                <br>
                <p style='font-size: 12px; color: #888;'>
                    This is an official communication from VTL CRM System. Please do not reply to this email directly.<br>
                    &copy; " . date('Y') . " VTL CRM Team.
                </p>
            </div>
        ";
        
        $mail->AltBody = strip_tags($message); 

        if($mail->send()) {
           
           
            $stmt = $pdo->prepare("INSERT INTO emails (sender_id, receiver_email, subject, message, sent_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$sender_id, $to_email, $subject, $message]);

            echo "<script>alert('Success: Official Email Sent & Logged!'); window.location.href='dashboard.php';</script>";
        }

    } catch (Exception $e) {
        echo "<script>alert('Mailer Error: " . addslashes($mail->ErrorInfo) . "'); window.history.back();</script>";
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>