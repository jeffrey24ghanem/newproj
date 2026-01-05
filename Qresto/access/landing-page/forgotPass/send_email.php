<?php
// send_email.php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader
require 'vendor/autoload.php';

function sendVerificationEmail($recipient_email, $verification_code) {
    $mail = new PHPMailer(true);
    
    try {
        // =========================================
        // Server settings
        // =========================================
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'kanso8788@gmail.com';        // ← CHANGE THIS to your Gmail
        $mail->Password   = 'xwad hwms oljd jopq';           // ← CHANGE THIS to your 16-char App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // =========================================
        // Recipients
        // =========================================
        $mail->setFrom('kanso8788@gmail.com', 'Dine Smart');  // ← CHANGE THIS too
        $mail->addAddress($recipient_email);
        $mail->addReplyTo('noreply@dinesmart.com', 'Dine Smart');
        
        // =========================================
        // Content
        // =========================================
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Code - Dine Smart';
        $mail->CharSet = 'UTF-8';
        
        // HTML Email Body
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { 
                    font-family: 'Lora', 'Arial', serif; 
                    background: #f4f4f4; 
                    padding: 0;
                    margin: 0;
                }
                .email-wrapper {
                    background: #f4f4f4;
                    padding: 40px 20px;
                }
                .container { 
                    background: linear-gradient(to bottom, #1a1410, #0f0a06);
                    color: #f5e6d3;
                    padding: 50px 40px; 
                    border-radius: 20px; 
                    max-width: 600px; 
                    margin: 0 auto;
                    border: 1px solid rgba(219, 142, 66, 0.3);
                    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                }
                h1 { 
                    color: #db8e42;
                    text-align: center;
                    font-size: 32px;
                    margin-bottom: 10px;
                }
                .subtitle {
                    text-align: center;
                    color: #c9b098;
                    font-size: 16px;
                    margin-bottom: 30px;
                }
                .code-box { 
                    font-size: 42px; 
                    font-weight: bold; 
                    color: #d97236;
                    letter-spacing: 10px; 
                    text-align: center; 
                    padding: 30px; 
                    background: rgba(42, 28, 18, 0.8);
                    border: 2px solid rgba(219, 142, 66, 0.4);
                    border-radius: 12px; 
                    margin: 30px 0;
                }
                .info {
                    text-align: center;
                    color: #c9b098;
                    margin: 25px 0;
                    font-size: 15px;
                    line-height: 1.6;
                }
                .warning {
                    text-align: center;
                    color: #8b7355;
                    font-size: 14px;
                    margin-top: 30px;
                    padding-top: 20px;
                    border-top: 1px solid rgba(219, 142, 66, 0.2);
                }
                .footer { 
                    color: #8b7355; 
                    font-size: 12px; 
                    margin-top: 40px;
                    text-align: center;
                    padding-top: 20px;
                    border-top: 1px solid rgba(219, 142, 66, 0.1);
                }
                .logo {
                    text-align: center;
                    margin-bottom: 20px;
                    font-size: 24px;
                }
            </style>
        </head>
        <body>
            <div class='email-wrapper'>
                <div class='container'>
                    <div class='logo'>🍽️</div>
                    <h1>Password Reset Request</h1>
                    <p class='subtitle'>Dine Smart Account Recovery</p>
                    
                    <p class='info'>
                        You requested to reset your password. Please use the verification code below to continue:
                    </p>
                    
                    <div class='code-box'>$verification_code</div>
                    
                    <p class='info'>
                        <strong>This code will expire in 10 minutes.</strong>
                    </p>
                    
                    <div class='warning'>
                        <p>⚠️ If you didn't request this password reset, please ignore this email. Your password will remain unchanged.</p>
                    </div>
                    
                    <div class='footer'>
                        <p><strong>Dine Smart</strong></p>
                        <p>This is an automated message. Please do not reply to this email.</p>
                        <p>© " . date('Y') . " Dine Smart. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ";
        
        // Plain text version (for email clients that don't support HTML)
        $mail->AltBody = "Password Reset Request - Dine Smart\n\n"
                       . "Your verification code is: $verification_code\n\n"
                       . "This code will expire in 10 minutes.\n\n"
                       . "If you didn't request this, please ignore this email.\n\n"
                       . "© " . date('Y') . " Dine Smart";
        
        // Send email
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        // Log error (don't expose to user)
        error_log("PHPMailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>