<?php 
session_start();

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'user';
    header("Location: " . ($role === 'admin' ? "admin.php" : "main.php"));
    exit();
}
?> 
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MMC Bus Ticketing - Customer Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #012a4a; 
  --secondary: #013a63; 
  --accent: #00b4d8; 
  --highlight: #ffd166; 
  --surface: rgba(255, 255, 255, 0.08);
  --light: #eaf4ff; 
  --shadow: rgba(0, 0, 0, 0.3);
  --primary-font: 'Outfit', sans-serif;
  --secondary-font: 'Merriweather', serif;
}
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: var(--primary-font);
}
body {
  background: url('backgrounds/bg.png') no-repeat center center/cover;
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  overflow: hidden;
  color: var(--light);
}
.wrapper {
  width: 420px;
  padding: 35px;
  background: rgba(1, 26, 56, 0.7);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 22px;
  backdrop-filter: blur(16px);
  box-shadow: 0 0 40px rgba(0, 0, 0, 0.45);
  position: relative;
  transition: all 0.4s ease;
  animation: fadeIn 0.8s ease-in-out;
}
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}
.container {
  transition: transform 0.4s ease, opacity 0.4s ease;
}
.container.hidden {
  opacity: 0;
  transform: translateX(100%);
  position: absolute;
  top: 35px; left: 35px;
  width: calc(100% - 70px);
  visibility: hidden;
}
h1 {
  text-align: center;
  margin-bottom: 25px;
  font-family: var(--secondary-font);
  letter-spacing: 1px;
  font-size: 1.9rem;
  color: var(--highlight);
  text-shadow: 0 0 10px rgba(255, 209, 102, 0.8);
}
.input-group {
  position: relative;
  margin-bottom: 20px;
}
.input-group i {
  position: absolute;
  left: 10px;
  top: 13px;
  color: var(--accent);
  font-size: 15px;
  transition: color 0.3s ease;
}
.input-group input {
  width: 100%;
  padding: 12px 45px 12px 35px;
  border: 1px solid rgba(255, 255, 255, 0.25);
  border-radius: 10px;
  background: var(--surface);
  outline: none;
  font-size: 15px;
  color: var(--light);
  transition: border-color 0.3s ease, box-shadow 0.3s ease;
}
.input-group input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 12px rgba(0, 180, 216, 0.6);
}
.input-group label {
  position: absolute;
  left: 35px;
  top: 12px;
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
  background: rgba(1, 26, 56, 0.8);
  padding: 0 6px;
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
  opacity: 0;
  pointer-events: none;
  font-size: 16px;
  color: var(--accent);
  transition: opacity 0.3s ease, transform 0.3s ease, color 0.2s ease;
  position: absolute;
}
.eye-container i.active {
  opacity: 1;
  transform: scale(1);
  pointer-events: auto;
}
.eye-container:hover i {
  color: var(--highlight);
}
.btn {
  width: 100%;
  padding: 12px;
  border: none;
  border-radius: 10px;
  background: linear-gradient(135deg, var(--accent), #0077b6);
  color: var(--light);
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: 0.3s ease;
  box-shadow: 0 4px 14px rgba(0, 180, 216, 0.4);
}
.btn:hover {
  transform: translateY(-2px);
  background: linear-gradient(135deg, var(--highlight), var(--accent));
  box-shadow: 0 0 18px rgba(255, 209, 102, 0.6);
}
.btn[disabled] {
  opacity: 0.6;
  cursor: not-allowed;
}
.options {
  text-align: center;
  margin-top: 12px;
  margin-bottom: 10px;
}
.options a {
  margin-left: 8px;
  text-decoration: none;
  color: var(--accent);
  font-weight: 600;
  transition: 0.3s;
  cursor: pointer;
}
.options a:hover {
  color: var(--highlight);
  text-shadow: 0 0 8px rgba(255, 209, 102, 0.5);
}
p {
  font-size: 14px;
  color: var(--light);
}
.name-group {
  display: flex;
  gap: 15px;
}

.verification-group {
  display: flex;
  align-items: center;
  gap: 10px;
  position: relative;
}
.verification-group .send-code-btn {
  background: var(--accent);
  border: none;
  border-radius: 8px;
  color: var(--primary);
  padding: 10px 15px;
  cursor: pointer;
  font-weight: 600;
  transition: 0.3s;
}
.verification-group .send-code-btn:hover {
  background: var(--highlight);
  color: var(--primary);
  box-shadow: 0 0 10px rgba(255, 209, 102, 0.5);
}
#alertMessage {
  position: fixed;
  top: 20px;
  left: 50%;
  transform: translateX(-50%);
  padding: 12px 20px;
  border-radius: 8px;
  font-weight: 600;
  font-size: 14px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.4);
  display: none;
  z-index: 1000;
}
#alertMessage.error {
  background: #ffdddd;
  color: #8b0000;
}
#alertMessage.success {
  background: #ddffdd;
  color: #004d00;
}
</style>
</head>
<body>
<?php if (isset($_SESSION['error'])): ?>
<div id="alertMessage" class="error"><?= $_SESSION['error']; ?></div>
<?php unset($_SESSION['error']); ?>
<?php elseif (isset($_SESSION['success'])): ?>
<div id="alertMessage" class="success"><?= $_SESSION['success']; ?></div>
<?php unset($_SESSION['success']); ?>
<?php endif; ?>

<div class="wrapper">
    <div class="container" id="signIn">
        <h1>𝐋𝐎𝐆 𝐈𝐍</h1>
        <form id="loginForm" method="POST" action="login.php">
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" id="emailLogin" placeholder=" " required>
                <label for="emailLogin">Email</label>
            </div>   
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" id="passwordLogin" placeholder=" " required>
                <label for="passwordLogin">Password</label>
                <div class="eye-container" id="toggleLoginEye">
                    <i class="fas fa-eye-slash active"></i>
                    <i class="fas fa-eye"></i>
                </div>
            </div>
            <div class="options">
                <p>Forgot Password? <a href="#" id="forgotPasswordLink">RESET</a></p>    
            </div>
            <input type="submit" value="Log In" class="btn">
            <div class="options">
                <p>Don’t have an Account? <a id="showSignUp">SIGN UP</a></p>
            </div>  
        </form>
    </div>

    <div class="container hidden" id="signUp">
        <h1>𝐒𝐈𝐆𝐍 𝐔𝐏</h1>
        <form id="signupForm" method="POST" action="signup.php">
            <div class="name-group">
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="firstName" id="firstName" placeholder=" " required>
                    <label for="firstName">First Name</label>
                </div>
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="lastName" id="lastName" placeholder=" " required>
                    <label for="lastName">Last Name</label>
                </div>
            </div>
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" id="email" placeholder=" " required>
                <label for="email">Email</label>
            </div>
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" id="passwordSignUp" placeholder=" " required>
                <label for="passwordSignUp">Password</label>
                <div class="eye-container" id="toggleSignUpEye">
                    <i class="fas fa-eye-slash active"></i>
                    <i class="fas fa-eye"></i>
                </div>
            </div>
            <div class="input-group">
                <i class="fas fa-phone"></i>
                <input type="tel" name="mobile" id="mobile" placeholder=" " required>
                <label for="mobile">Mobile Number</label>
            </div>
            <div class="input-group verification-group">
                <i class="fas fa-key"></i>
                <input type="text" name="verification_code" id="verificationCode" placeholder=" " required>
                <label for="verificationCode">Verification Code</label>
                <button type="button" id="sendCodeBtn" class="send-code-btn">Send Code</button>
            </div>
            <input type="submit" value="Sign Up" id="signUpBtn" class="btn" disabled>
            <div class="options">
                <p>Already have an Account? <a id="showLogin">LOG IN</a></p>
            </div>
        </form>
    </div>

    <div class="container hidden" id="forgotPassword">
        <h1>Forgot Password</h1>
        <form id="forgotPasswordForm" method="POST" action="forgot_password.php">
            <div class="input-group">
                <i class="fas fa-envelope"></i>
                <input type="email" name="resetEmail" id="resetEmail" placeholder=" " required>
                <label for="resetEmail">Enter your Email</label>
            </div>
            <input type="submit" value="Send Reset Link" class="btn">
        </form>
        <div class="options">
              <a id="backToLogin">Back to Log In</a>
        </div>
    </div>
</div>

<script>
const signIn = document.getElementById("signIn");
const signUp = document.getElementById("signUp");
const forgotPassword = document.getElementById("forgotPassword");

document.getElementById("showSignUp").addEventListener("click", () => { 
    signIn.classList.add("hidden"); 
    signUp.classList.remove("hidden"); 
});
document.getElementById("showLogin").addEventListener("click", () => { 
    signUp.classList.add("hidden"); 
    forgotPassword.classList.add("hidden"); 
    signIn.classList.remove("hidden"); 
});
document.getElementById("forgotPasswordLink").addEventListener("click", () => { 
    signIn.classList.add("hidden"); 
    forgotPassword.classList.remove("hidden"); 
});
document.getElementById("backToLogin").addEventListener("click", () => { 
    forgotPassword.classList.add("hidden"); 
    signIn.classList.remove("hidden"); 
});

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
setupToggle("toggleLoginEye", "passwordLogin");
setupToggle("toggleSignUpEye", "passwordSignUp");

const sendCodeBtn = document.getElementById('sendCodeBtn');
const signUpBtn = document.getElementById('signUpBtn');
const emailInput = document.getElementById('email');
const firstNameInput = document.getElementById('firstName');
const lastNameInput = document.getElementById('lastName');
const passwordInput = document.getElementById('passwordSignUp');
const mobileInput = document.getElementById('mobile');

sendCodeBtn.addEventListener('click', async () => {
    if (!emailInput.value || !emailInput.checkValidity() || !firstNameInput.value || !lastNameInput.value || !passwordInput.value || !mobileInput.value) {
        alert('⚠️ Please fill in all fields before sending the verification code.');
        return;
    }

    sendCodeBtn.textContent = 'Sending...';
    sendCodeBtn.disabled = true;

    const formData = new FormData();
    formData.append('firstName', firstNameInput.value);
    formData.append('lastName', lastNameInput.value);
    formData.append('email', emailInput.value);
    formData.append('password', passwordInput.value);
    formData.append('mobile', mobileInput.value);

    try {
        const response = await fetch('send_code.php', { method: 'POST', body: formData });
        const result = await response.json();

        if (result.status === 'success') {
            alert('✅ Verification code sent to ' + emailInput.value);
            sendCodeBtn.textContent = 'Code Sent!';
            signUpBtn.disabled = false;
            document.getElementById('verificationCode').focus();
        } else {
            alert(result.message);
            sendCodeBtn.textContent = 'Send Code';
            sendCodeBtn.disabled = false;
        }
    } catch (e) {
        console.error(e);
        alert('❌ Error sending code.');
        sendCodeBtn.textContent = 'Send Code';
        sendCodeBtn.disabled = false;
    }
});

emailInput.addEventListener('input', () => {
    if (sendCodeBtn.disabled) {
        sendCodeBtn.textContent = 'Send Code';
        sendCodeBtn.disabled = false;
        signUpBtn.disabled = true;
    }
});

const alertBox = document.getElementById("alertMessage");
if (alertBox) {
    alertBox.style.display = "block";
    setTimeout(() => alertBox.style.display = "none", 3000);
}
</script>
</body>
</html>
