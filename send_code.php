<?php
ob_start(); 
session_start();

header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0); 

include "db.php";      
include "mailer.php";  

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$response = ['status' => 'error', 'message' => 'Inval  id request.'];

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["email"])){
        $firstName   = trim($_POST["firstName"] ?? '');
        $lastName    = trim($_POST["lastName"] ?? '');
        $email       = trim($_POST["email"] ?? '');
        $passwordRaw = $_POST["password"] ?? '';
        $mobile      = trim($_POST["mobile"] ?? '');

        if (!$firstName || !$lastName || !$email || !$passwordRaw || !$mobile) {
            throw new Exception("⚠️ Please fill in all fields.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("⚠️ Invalid email format.");
        }

        $password = password_hash($passwordRaw, PASSWORD_DEFAULT);

        $checkUser = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $checkUser->bind_param("s", $email);
        $checkUser->execute();
        $checkUser->store_result();

        if ($checkUser->num_rows > 0) {
            throw new Exception("❌ That email is already registered.");
        }
        $checkUser->close();

        $verificationCode = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date("Y-m-d H:i:s", time() + 300); 

        $checkPending = $conn->prepare("SELECT id FROM pending_users WHERE email = ?");
        $checkPending->bind_param("s", $email);
        $checkPending->execute();
        $checkPending->store_result();

        if ($checkPending->num_rows > 0) {
            $stmt = $conn->prepare(
                "UPDATE pending_users 
                 SET first_name=?, last_name=?, password=?, mobile=?, verification_code=?, expires_at=? 
                 WHERE email=?"
            );
            $stmt->bind_param("sssssss", $firstName, $lastName, $password, $mobile, $verificationCode, $expiresAt, $email);
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO pending_users 
                 (first_name, last_name, email, password, mobile, verification_code, expires_at) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssssss", $firstName, $lastName, $email, $password, $mobile, $verificationCode, $expiresAt);
        }

        $checkPending->close();

        if (!$stmt->execute()) {
            throw new Exception("❌ Failed to save verification code.");
        }
        $stmt->close();

        if (!function_exists("sendVerificationCodeEmail")) {
            throw new Exception("❌ Mailer function not found. Check mailer.php");
        }

        if (!sendVerificationCodeEmail($email, $verificationCode)) {
            throw new Exception("❌ Failed to send email. Please try again.");
        }

        $response = [
            'status' => 'success',
            'message' => "✅ Verification code sent. Please check your email."
        ];
    }
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

ob_clean();
echo json_encode($response);
exit;
