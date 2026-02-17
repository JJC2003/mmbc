<?php
session_start();
include "db.php";  

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

$conn->query("DELETE FROM password_resets WHERE expires_at < NOW()");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['resetEmail'] ?? '');

    if (empty($email)) {
        $_SESSION['error'] = "Please enter your email address.";
        header("Location: index.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $_SESSION['error'] = "No account found with that email address.";
        header("Location: index.php");
        exit();
    }

    $user = $result->fetch_assoc();
    $userId = $user['id'];

    $token = bin2hex(random_bytes(32)); 
    $expires = date("Y-m-d H:i:s", strtotime("+24 hour"));

    $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $stmt = $conn->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $token, $expires);
    $stmt->execute();

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['PHP_SELF']);
    $path = rtrim(str_replace('\\', '/', $path), '/'); 

    $resetLink = "$protocol://$host$path/reset_password.php?token=$token";

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; 
        $mail->SMTPAuth = true;
        $mail->Username = 'canopinjimwell18@gmail.com'; 
        $mail->Password = 'jrcqrijlisnflxoy'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('canopinjimwell18@gmail.com', 'MMC Bus Ticketing');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request - MMC Bus Ticketing';
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; background-color:#f9f9f9; padding:20px; border-radius:10px;'>
                <h2 style='color:#002b5c;'>Password Reset Request</h2>
                <p>Hello,</p>
                <p>We received a request to reset your password for <b>MMC Bus Ticketing</b>.</p>
                <p>
                    <a href='$resetLink' 
                    style='background:#378dd4ff;color:white;padding:10px 15px;text-decoration:none;border-radius:6px;display:inline-block;'>
                        Reset Password
                    </a>
                </p>
                <p>If you did not request this, please ignore this email.</p>
                <p style='font-size:12px;color:#555;'>This link will expire in <b>60 minutes</b>.</p>
            </div>
        ";

        $mail->send();
        $_SESSION['success'] = "Password reset link sent to your email!";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to send email. Please try again later. Error: {$mail->ErrorInfo}";
    }

    header("Location: index.php");
    exit();
}
?>
