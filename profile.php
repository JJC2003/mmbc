<?php
session_start();
include "db.php";

if (!isset($_SESSION['id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['id'];

$stmt = $conn->prepare("SELECT first_name, last_name, email, mobile, password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$userResult = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM passenger WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$passengerResult = $stmt->get_result()->fetch_assoc();
$stmt->close();

$profilePicPath = "uploads/profile/" . $user_id . "_profile.jpg";
if (file_exists($profilePicPath)) {
    $profilePicPath .= "?t=" . filemtime("uploads/profile/" . $user_id . "_profile.jpg");
} else {
    $initials = urlencode((($userResult['first_name'] ?? 'U')[0] ?? 'U') . (($userResult['last_name'] ?? 'P')[0] ?? 'P'));
    $profilePicPath = "https://ui-avatars.com/api/?name={$initials}&size=150&background=667eea&color=fff";
}

if (isset($_POST['upload_profile'])) {
    if (!empty($_FILES['profile_picture']['name'])) {
        $targetDir = "uploads/profile/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $filename = $user_id . "_profile.jpg";
        $targetFile = $targetDir . $filename;

        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['profile_picture']['type'], $allowedTypes)) {
            move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $targetFile);
            $_SESSION['success'] = "✅ Profile picture updated.";
        } else {
            $_SESSION['error'] = "⚠️ Invalid file type. Please upload JPG or PNG only.";
        }

        header("Location: profile.php");
        exit();
    }
}

if (isset($_POST['update_info'])) {
    $firstname = trim($_POST['first_name']);
    $lastname  = trim($_POST['last_name']);
    $email     = trim($_POST['email']);
    $mobile    = trim($_POST['mobile']);  
    $fullName = $firstname . " " . $lastname;

    $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, email=?, mobile=? WHERE id=?");
    $stmt->bind_param("ssssi", $firstname, $lastname, $email, $mobile, $user_id);
    $stmt->execute();
    $stmt->close();

    if ($passengerResult) {
        $stmt = $conn->prepare("UPDATE passenger SET name=?, email=?, mobile=? WHERE id=?");
        $stmt->bind_param("sssi", $fullName, $email, $mobile, $user_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO passenger (id, name, email, mobile) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $fullName, $email, $mobile);
    }
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "✅ Profile updated successfully.";
    header("Location: profile.php");
    exit();
}

if (isset($_POST['change_password'])) {
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (trim($old_pass) === '' || trim($new_pass) === '' || trim($confirm_pass) === '') {
        $_SESSION['error'] = "⚠️ All password fields are required.";
        header("Location: profile.php");
        exit();
    }

    if ($new_pass !== $confirm_pass) {
        $_SESSION['error'] = "⚠️ New password and confirmation do not match.";
        header("Location: profile.php");
        exit();
    }

    $stored_hash = $userResult['password'] ?? '';

    $verified = false;
    if ($stored_hash && (password_get_info($stored_hash)['algo'] !== 0)) {
        if (password_verify($old_pass, $stored_hash)) {
            $verified = true;
        }
    } else {
        if ($old_pass === $stored_hash) {
            $verified = true;
        }
    }

    if (!$verified) {
        $_SESSION['error'] = "❌ Old password is incorrect.";
        header("Location: profile.php");
        exit();
    }

    $new_hashed = password_hash($new_pass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
    $stmt->bind_param("si", $new_hashed, $user_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "✅ Password changed successfully.";
    header("Location: profile.php");
    exit();
}

$stmt = $conn->prepare("
    SELECT transaction_date, transaction_id, amount, payment_status, payment_method
    FROM transactions 
    WHERE user_id=? 
    ORDER BY transaction_date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$transactionsResult = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile · Bus</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:400;700&family=Lato:400;700&family=Poppins:400;700;900&display=swap" rel="stylesheet">
<style>
body {
  font-family: 'DM Sans', 'Lato', 'Poppins', Arial, sans-serif;
  background: linear-gradient(122deg, #e1f1ff 0%, #67aaf9 100%);
  min-height: 100vh;
  line-height: 1.6;
  margin: 0;
  overflow-x: hidden;
}
.top-nav {
  background: rgba(255,255,255,0.96);
  box-shadow: 0 4px 16px #3965ff29;
  position: fixed; top:0; left:0; right:0; z-index:1000; padding:19px 0;
}
.nav-container {
  max-width:1200px; margin:0 auto; padding:0 20px; display:flex;justify-content:space-between;align-items:center;
}
.logo {
  font-family: 'Poppins', 'DM Sans';
  font-size:1.59rem; font-weight:900; color:#3965ff; letter-spacing:2px; display:flex;align-items:center;gap:10px;
}
.nav-menu {
  display: flex; gap:30px; align-items:center;
}
.nav-menu a {
  text-decoration:none; color:#3965ff; font-family:'DM Sans','Poppins'; font-weight:700; font-size:1.09rem; letter-spacing:.04rem;
  border-radius:24px; padding:8px 19px; background:rgba(226,239,255,0.35); box-shadow:0 2px 7px #bdf0ff22; transition:.14s;
}
.nav-menu a:hover {
  color:#fff; background:linear-gradient(111deg,#3965ff 45%, #4ab5fc 100%); box-shadow: 0 1px 14px #3965ff44;
}
.profile-header {
  height:250px;
  background:linear-gradient(102deg, #3965ff, #4ab5fc);
  display:flex; align-items:center; justify-content:center; position:relative;
}
.profile-avatar {
  display:inline-block; margin-top:220px; position: relative;
}
.avatar-img {width:130px;height:130px;border-radius:50%;object-fit:cover;border:5px solid #fff;box-shadow:0 7px 22px #3965ff33;}
.avatar-upload {position:absolute;bottom:8px;right:8px;background:#3965ff;color:#fff;border-radius:50%;width:34px;height:34px;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 4px 16px #3965ff8c;transition:.2s;}
.avatar-upload:hover {transform:scale(1.11);}
.main-content {margin-top:70px; padding:40px 0;}
.tabs {
  display: grid; grid-template-columns:repeat(3,1fr); background:rgba(255,255,255,0.93); border-radius:20px;
  box-shadow:0 6px 32px #3965ff19; margin-bottom:25px; overflow:hidden;
}
.tab {
  font-family:'DM Sans','Poppins';
  padding:18px 10px; text-align:center; cursor:pointer; background:transparent;
  font-size:1.04rem; font-weight:700; color:#718096; display:flex;flex-direction:column;align-items:center;gap:9px; border:none; transition:.15s;
}
.tab.active {
  background:linear-gradient(135deg,#3965ff,#4ab5fc);
  color:#fff; box-shadow:0 2px 14px #3965ff11;
}
.tab:not(.active):hover {background:rgba(57,101,255,.09); color:#3965ff;}
.tab i {font-size:1.19rem;}
.tab-content {display:none;}
.tab-content.active {display:block;}
.content-card {
  background:rgba(255,255,255,0.92); border-radius:20px; box-shadow: 0 6px 28px #3965ff0f; padding:36px; border:1px solid #dce6f8;
}
.section-title {
  font-size:1.28rem; font-family:'Poppins','DM Sans'; font-weight:900; letter-spacing:.05rem; color:#213253; margin-bottom:28px; display:flex;align-items:center;gap:11px;
}
.form-grid {
  display: grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:22px;
}
.form-group {position:relative; text-align:center;}
.form-label {
  font-family:'DM Sans','Lato'; font-weight:800; color:#3965ff; margin-bottom:6px; font-size:0.97rem; text-transform:uppercase; letter-spacing:.06rem;
}
.form-input {
  font-family:'Lato','DM Sans';
  text-align: center; width:91%; padding:13px 16px; border:2px solid #e4e8f2; border-radius:11px; font-size:1.08rem;
  background:#f7fafc; transition:.18s;
}
.form-input:focus {border-color:#3965ff; background:#fff; box-shadow:0 0 0 3px #3965ff27;}
.form-input[readonly] {background:transparent; border:2px solid transparent; color:#213253; font-weight:500;}
.btn {
  font-family:'Poppins','DM Sans';
  padding:13px 28px; border-radius:11px; border:none; font-weight:700; cursor:pointer; transition:.13s; font-size:1.08rem; display:inline-flex; align-items:center; gap:8px;
  text-decoration:none; box-shadow:0 2px 14px #4ab5fc12;
}
.btn-primary {
  background:linear-gradient(135deg,#3965ff,#4ab5fc); color:#fff;
}
.btn-primary:hover {transform:translateY(-2px); box-shadow:0 4px 19px #3965ff29;}
.btn-success {
  background:linear-gradient(135deg,#48bb78,#38a169); color:#fff;
}
.btn-success:hover {transform:translateY(-2px);}
.table {width:100%; border-collapse:collapse; margin-top:21px;}
.table th, .table td {border:1px solid #e2e8f0; padding:14px; text-align:center;font-family:'DM Sans','Lato';}
.table th {background:#edf2f7; font-weight:800; color:#213253;}
.notification {
  position:fixed;top:90px;right: 40px; color:#fff; padding:16px 24px; border-radius:13px; box-shadow:0 10px 30px rgba(0,0,0,0.12); z-index:1000; font-weight:600; font-family:'Lato','DM Sans';
}
.notification.hide {opacity:0;transform:translateX(100%);}
.notification.success {background:linear-gradient(135deg,#48bb78,#38a169);}
.notification.error {background:linear-gradient(135deg,#fc8181,#e53e3e);}
@media(max-width:768px){
  .profile-card{margin:-80px 16px 0;padding:26px 8px;}
  .main-content{margin-top:36px;}
  .tabs{grid-template-columns:1fr;}
  .form-grid{grid-template-columns:1fr;}
  .notification{right:18px;}
}
</style>
</head>
<body>
<?php if (isset($_SESSION['success'])): ?>
<div id="notification" class="notification success">
  <i class="fas fa-check-circle"></i>
  <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
</div>
<?php elseif (isset($_SESSION['error'])): ?>
<div id="notification" class="notification error">
  <i class="fas fa-exclamation-circle"></i>
  <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<nav class="top-nav">
  <div class="nav-container">
    <div class="logo"><i class="fas fa-bus"></i> Profile</div>
    <div class="nav-menu">
      <a href="main.php"><i class="fas fa-home"></i> HOME</a>
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>
</nav>

<div class="profile-header">
  <div class="container">
      <div class="profile-avatar">
        <img src="<?= htmlspecialchars($profilePicPath) ?>" class="avatar-img" alt="Profile">
        <form method="POST" enctype="multipart/form-data" style="display:inline;">
          <input type="file" id="avatar-upload" name="profile_picture" style="display:none;" accept="image/*" onchange="this.form.submit()">
          <label for="avatar-upload" class="avatar-upload">
            <i class="fas fa-camera"></i>
          </label>
          <input type="hidden" name="upload_profile" value="1">
        </form>
      </div>
  </div>
</div>

<div class="container">
  <div class="main-content">
    <div class="tabs">
      <button class="tab active" onclick="showTab('personal')"><i class="fas fa-user"></i> <span>Personal Info</span></button>
      <button class="tab" onclick="showTab('security')"><i class="fas fa-shield-alt"></i> <span>Security</span></button>
      <button class="tab" onclick="showTab('transactions')"><i class="fas fa-receipt"></i> <span>Transactions</span></button>
    </div>

    <div id="personal" class="tab-content active">
      <div class="content-card">
        <h2 class="section-title"><i class="fas fa-user-edit"></i> Personal Information</h2>
        <form method="POST">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label">First Name</label>
              <input type="text" name="first_name" class="form-input editable" value="<?= htmlspecialchars($userResult['first_name'] ?? '') ?>" readonly>
            </div>
            <div class="form-group">
              <label class="form-label">Last Name</label>
              <input type="text" name="last_name" class="form-input editable" value="<?= htmlspecialchars($userResult['last_name'] ?? '') ?>" readonly>
            </div>
            <div class="form-group">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" class="form-input editable" value="<?= htmlspecialchars($userResult['email'] ?? '') ?>" readonly>
            </div>
            <div class="form-group">
              <label class="form-label">Mobile Number</label>
              <input type="text" name="mobile" class="form-input editable" value="<?= htmlspecialchars($userResult['mobile'] ?? '') ?>" readonly>
            </div>
          </div>
          <div style="margin-top:40px;">
            <button type="button" id="editBtn" class="btn btn-primary" onclick="enableEdit()"><i class="fas fa-edit"></i> Edit Information</button>
            <button type="submit" name="update_info" id="saveBtn" class="btn btn-success" style="display:none;"><i class="fas fa-save"></i> Save Changes</button>
          </div>
        </form>
      </div>
    </div>

    <div id="security" class="tab-content">
      <div class="content-card">
        <h2 class="section-title"><i class="fas fa-shield-alt"></i> Account Security</h2>
        <p style="color:#718096;margin-bottom:30px;font-size:1.09rem;font-family:'Lato','DM Sans';">Manage your account security settings and password.</p>
        <div style="display:flex;gap:22px;flex-wrap: wrap;">
          <form method="POST" style="width:100%;">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Current Password</label>
                <input type="password" name="old_password" class="form-input" placeholder="Enter current password" required>
              </div>
              <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-input" placeholder="Enter new password" required>
              </div>
              <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-input" placeholder="Confirm new password" required>
              </div>
            </div>
            <div style="margin-top:36px;text-align:center;">
              <button type="submit" name="change_password" class="btn btn-primary"><i class="fas fa-lock"></i> Change Password</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div id="transactions" class="tab-content">
      <div class="content-card">
        <h2 class="section-title"><i class="fas fa-receipt"></i> Transaction History</h2>
        <table class="table">
          <tr>
            <th>Date</th>
            <th>Transaction ID</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Payment Method</th>
          </tr>
          <?php while ($row = $transactionsResult->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['transaction_date']) ?></td>
            <td><?= htmlspecialchars($row['transaction_id']) ?></td>
            <td>₱<?= htmlspecialchars($row['amount']) ?></td>
            <td><?= htmlspecialchars($row['payment_status']) ?></td>
            <td><?= htmlspecialchars($row['payment_method']) ?></td>
          </tr>
          <?php endwhile; ?>
        </table>
      </div>
    </div>

  </div>
</div>

<script>
function showTab(tabId) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.tab-content').forEach(tc => tc.classList.remove('active'));
  document.querySelector(`[onclick="showTab('${tabId}')"]`).classList.add('active');
  document.getElementById(tabId).classList.add('active');
}

function enableEdit() {
  document.querySelectorAll('.editable').forEach(i => i.removeAttribute('readonly'));
  document.getElementById('editBtn').style.display = 'none';
  document.getElementById('saveBtn').style.display = 'inline-flex';
}

window.addEventListener('load', function() {
  const notif = document.getElementById('notification');
  if (notif) setTimeout(() => notif.classList.add('hide'), 3000);
});
</script>
</body>
</html>
