<?php
use PHPMailer\PHPMailer\PHPMailer;

function sendVerificationEmail(string $recipient_email, string $verification_code): bool
{
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoload)) {
        error_log('PHPMailer autoload not found: ' . $autoload);
        return false;
    }
    require_once $autoload;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'kanso8788@gmail.com';
        $mail->Password   = 'xwadhwmsoljdjopq'; // no spaces
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('kanso8788@gmail.com', 'Qresto');
        $mail->addAddress($recipient_email);

        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Code - Qresto';
        $mail->CharSet = 'UTF-8';

        $mail->Body = "
            <h2>Password Reset Request</h2>
            <p>Your verification code is:</p>
            <h1 style='letter-spacing:6px'>{$verification_code}</h1>
            <p>This code will expire in 10 minutes.</p>
        ";

        $mail->AltBody =
            "Password Reset Request - Qresto\n\n" .
            "Your verification code is: {$verification_code}\n\n" .
            "This code will expire in 10 minutes.\n";

        $mail->send();
        return true;

    } catch (\Throwable $e) {
        error_log('PHPMailer Error: ' . $e->getMessage());
        return false;
    }
}
