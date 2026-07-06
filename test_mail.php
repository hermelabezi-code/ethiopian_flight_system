<?php
require_once 'includes/mail_helper.php';

// Test email sending with debug output
$to = "zee548241@gmail.com"; // Testing with the same email in config
$subject = "SMTP Test - Ethiopian Flight System";
$body = "<h1>Test Successful</h1><p>If you see this, your SMTP configuration is working correctly.</p>";

echo "<h2>SMTP Test Started...</h2>";

// Capture output to show debug info
ob_start();

$mail = new PHPMailer\PHPMailer\PHPMailer(true);
$config = require 'config/mail.php';

try {
    $mail->SMTPDebug = 2; // Enable verbose debug output
    $mail->isSMTP();
    $mail->Host       = $config['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['username'];
    $mail->Password   = $config['password'];
    $mail->SMTPSecure = $config['encryption'] === 'tls' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = $config['port'];
    
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    $mail->setFrom($config['from_email'], $config['from_name']);
    $mail->addAddress($to);

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body    = $body;

    $mail->send();
    echo "<h3 style='color:green;'>SUCCESS: Email sent successfully!</h3>";
} catch (Exception $e) {
    echo "<h3 style='color:red;'>FAILED: Message could not be sent.</h3>";
    echo "<b>Mailer Error:</b> " . $mail->ErrorInfo;
}

$debugOutput = ob_get_clean();
echo "<pre>" . htmlspecialchars($debugOutput) . "</pre>";
?>
