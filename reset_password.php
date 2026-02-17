<?php
session_start();
include "db.php";

if (!isset($_GET['token']) || empty($_GET['token'])) {
    die("Invalid or missing token.");
}

$token = trim($_GET['token']);
date_default_timezone_set('Asia/Manila');

$stmt = $conn->prepare("
    SELECT user_id, expires_at 
    FROM password_resets 
    WHERE token = ? 
    LIMIT 1
");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Token is invalid or not found.");
}

$row = $result->fetch_assoc();
$userId = $row['user_id'];
$expiresAt = $row['expires_at'];
$currentTime = date("Y-m-d H:i:s");

if ($currentTime > $expiresAt) {
    die("Token has expired. Please request a new reset link.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    if ($newPassword !== $confirmPassword) {
        echo "<script>alert('Passwords do not match.');</script>";
    } elseif (strlen($newPassword) < 8) {
        echo "<script>alert('Password must be at least 8 characters long.');</script>";
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $userId);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();

        $_SESSION['success'] = "Password reset successfully. You can now log in.";
        header("Location: index.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #002b5c; 
        --accent: #378dd4ff;  
        --light: rgba(255, 255, 255, 0.8);
        --shadow: rgba(0, 0, 0, 0.3);
        --primary-font: 'Outfit', sans-serif;
        --secondary-font: 'Merriweather', serif;
    }
    * {
        margin: 0; padding: 0;
        box-sizing: border-box;
        font-family: var(--primary-font);
    }
    body {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        overflow: hidden;
        color: var(--light);
    }
    #bg-video {
        position: fixed;
        top: 0; left: 0;
        width: 100%; height: 100%;
        object-fit: cover;
        z-index: -2;
        filter: brightness(0.55);
    }
    .wrapper {
        width: 420px;
        padding: 35px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 20px;
        backdrop-filter: blur(12px);
        box-shadow: 0 0 25px rgba(0, 0, 0, 0.3);
        transition: all 0.4s ease;
        animation: fadeIn 0.7s ease-in-out;
    }
    @keyframes fadeIn {
        from {opacity: 0; transform: translateY(15px);}
        to {opacity: 1; transform: translateY(0);}
    }
    h1 {
        text-align: center;
        margin-bottom: 25px;
        font-family: var(--secondary-font);
        letter-spacing: 1px;
        font-size: 1.8rem;
        color: var(--accent);
        text-shadow: 0 0 8px rgba(55, 188, 212, 0.5);
    }
    .input-group {
        position: relative;
        margin-bottom: 20px;
    }
    .input-group i {
        position: absolute;
        left: 10px; top: 12px;
        color: var(--accent);
    }
    .input-group input {
        width: 100%;
        padding: 12px 45px 12px 35px;
        border: 1px solid rgba(255, 255, 255, 0.4);
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.1);
        outline: none;
        font-size: 15px;
        color: white;
        transition: 0.3s ease;
    }
    .input-group input:focus {
        border-color: var(--accent);
        box-shadow: 0 0 10px rgba(55, 188, 212, 0.5);
    }
    .input-group label {
        position: absolute;
        left: 35px; top: 12px;
        color: rgba(255, 255, 255, 0.7);
        pointer-events: none;
        transition: 0.3s;
        font-size: 14px;
    }
    .input-group input:focus + label,
    .input-group input:not(:placeholder-shown) + label {
        top: -12px;
        left: 25px;
        font-size: 12px;
        background: rgba(0,0,0,0.4);
        padding: 0 5px;
        border-radius: 5px;
        color: var(--accent);
    }
    .eye-container {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        width: 30px;
        cursor: pointer;
    }
    .eye-container i {
        position: absolute;
        font-size: 16px;
        color: var(--accent);
        opacity: 0;
        transform: scale(0.9);
        transition: opacity 0.3s ease, transform 0.3s ease, color 0.2s ease;
    }
    .eye-container i.active {
        opacity: 1;
        transform: scale(1);
    }
    .eye-container:hover i {
        color: #ecd0539d;
    }
    .btn {
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--accent), #0489a0ff);
        color: var(--primary);
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.3s ease;
        box-shadow: 0 4px 12px rgba(55, 188, 212, 0.5);
    }
    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(255, 215, 0, 0.5);
    }
</style>
</head>
<body>
<video autoplay muted loop id="bg-video">
    <source src="backgrounds/mmbc.mp4" type="video/mp4">
</video>

<div class="wrapper">
    <h1>Reset Password</h1>
    <form method="POST">
        <div class="input-group">
            <i class="fas fa-lock"></i>
            <input type="password" name="newPassword" id="newPassword" placeholder=" " required>
            <label for="newPassword">New Password</label>
            <div class="eye-container" id="toggleNewEye">
                <i class="fas fa-eye-slash active"></i>
                <i class="fas fa-eye"></i>
            </div>
        </div>

        <div class="input-group">
            <i class="fas fa-lock"></i>
            <input type="password" name="confirmPassword" id="confirmPassword" placeholder=" " required>
            <label for="confirmPassword">Confirm Password</label>
            <div class="eye-container" id="toggleConfirmEye">
                <i class="fas fa-eye-slash active"></i>
                <i class="fas fa-eye"></i>
            </div>
        </div>

        <input type="submit" value="Reset Password" class="btn">
    </form>
</div>

<script>
function setupToggle(eyeContainerId, inputId) {
    const container = document.getElementById(eyeContainerId);
    const input = document.getElementById(inputId);
    const [eyeSlash, eye] = container.querySelectorAll("i");

    container.addEventListener("click", () => {
        if (eyeSlash.classList.contains("active")) {
            eyeSlash.classList.remove("active");
            eye.classList.add("active");
            input.type = "text";
        } else {
            eye.classList.remove("active");
            eyeSlash.classList.add("active");
            input.type = "password";
        }
    });
}

setupToggle("toggleNewEye", "newPassword");
setupToggle("toggleConfirmEye", "confirmPassword");
</script>
</body>
</html>
