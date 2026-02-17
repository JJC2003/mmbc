<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

function sendVerificationCodeEmail($recipientEmail, $verificationCode) {
    $mail = new PHPMailer(true); 

    try {
        $mail->SMTPDebug = SMTP::DEBUG_SERVER; 
        
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        $mail->Username   = 'canopinjimwell18@gmail.com'; 
        $mail->Password   = 'kriw ypax fnrs picf'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        $mail->setFrom('no-reply@yourdomain.com', 'MMBC');
        $mail->addAddress($recipientEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Bus Ticketing: Your Verification Code';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6;'>
                <h2>Email Verification</h2>
                <p>Hello,</p>
                <p>Thank you for signing up for our service. To complete your registration, please use the following verification code:</p>
                <h3 style='background-color: #f0f0f0; padding: 15px; text-align: center; border-radius: 5px; font-size: 24px; color: #333;'>
                    " . htmlspecialchars($verificationCode) . "
                </h3>
                <p>This code is valid for 5 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
                <p>Best regards,<br>The Bus Ticketing Team</p>
            </div>
        ";
        $mail->AltBody = "Your verification code is: " . $verificationCode . ". This code is valid for 5 minutes. If you did not request this, please ignore this email.";

        $mail->send();
        return true; 
        
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false; 
    }
}
