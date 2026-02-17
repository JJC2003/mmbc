<?php
session_start();
include "db.php";

$id = $_SESSION['id'] ?? null;
if (!$id) {
    header("Location: login.php");
    exit();
}

$busno = $_POST['busno'] ?? $_GET['busno'] ?? '';
$seatno = $_POST['seatno'] ?? $_GET['seatno'] ?? '';
$seatArray = array_filter(array_map('intval', explode(',', $seatno)));
$passengers = count($seatArray);

$seat_price = 0;

if ($busno && !empty($seatArray)) {
    $stmt = $conn->prepare("SELECT s.price 
                                 FROM seats s 
                                 JOIN bus b ON s.bus_id = b.bus_id 
                                 WHERE b.bus_number=? LIMIT 1");
    $stmt->bind_param("s", $busno);
    $stmt->execute();
    $stmt->bind_result($seat_price);
    $stmt->fetch();
    $stmt->close();
}
$status = '';
$stmt = $conn->prepare("SELECT status FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($status);
$stmt->fetch();
$stmt->close();

if (in_array(strtolower($status), ['student', 'senior citizen', 'pwd'])) {
    $seat_price = 82; 
} else {
    $seat_price = 106; 
}


$amount = $seat_price * $passengers;
$amount_display = number_format((float)$amount, 2);
$errors = [];
$payment_notification = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['method'] ?? '';
    $payment_info = $_POST['payment_info'] ?? '';

    if (!$method || !$payment_info) {
        $errors[] = "Please provide all required payment details before proceeding.";
    }

    $payment_success = empty($errors);

    if ($payment_success && !empty($seatArray)) {
        $stmt = $conn->prepare("SELECT bus_id FROM bus WHERE bus_number=?");
        $stmt->bind_param("s", $busno);
        $stmt->execute();
        $stmt->bind_result($bus_id);
        $stmt->fetch();
        $stmt->close();

        if ($bus_id) {
            $conn->begin_transaction();
            try {
                $ticket_code = bin2hex(random_bytes(8));
                $seat_list_str = implode(',', $seatArray);

                $ticketStmt = $conn->prepare("INSERT INTO tickets (ticket_code, user_id, bus_id, seat_numbers, amount, created_at) 
                                             VALUES (?, ?, ?, ?, ?, NOW())");
                $ticketStmt->bind_param("siisd", $ticket_code, $id, $bus_id, $seat_list_str, $amount);
                $ticketStmt->execute();
                $ticket_id = $ticketStmt->insert_id;
                $ticketStmt->close();

                foreach ($seatArray as $seatNumber) {
                    $seatStmt = $conn->prepare("SELECT seat_id FROM seats WHERE bus_id=? AND seat_number=?");
                    $seatStmt->bind_param("ii", $bus_id, $seatNumber);
                    $seatStmt->execute();
                    $seatStmt->bind_result($seat_id);
                    $seatStmt->fetch();
                    $seatStmt->close();

                    if (!$seat_id) {
                        $errors[] = "Seat $seatNumber not found.";
                        continue;
                    }
                    $updateStmt = $conn->prepare("UPDATE seats SET status='occupied', user_id=?, booked_at=NOW() 
                                                 WHERE seat_id=? AND status='available'");
                    $updateStmt->bind_param("ii", $id, $seat_id);
                    $updateStmt->execute();
                    if ($updateStmt->affected_rows === 0) {
                        $errors[] = "Seat $seatNumber is already taken.";
                    }
                    $updateStmt->close();
                    $bookingStmt = $conn->prepare("INSERT INTO bookings 
                        (user_id, bus_id, seat_number, price, seat_id, booking_date, status, payment_status, created_at) 
                        VALUES (?, ?, ?, ?, ?, NOW(), 'confirmed', 'paid', NOW())");
                    $bookingStmt->bind_param("iiidi", $id, $bus_id, $seatNumber, $seat_price, $seat_id);
                    $bookingStmt->execute();
                    $booking_id = $bookingStmt->insert_id;
                    $bookingStmt->close();

                    $transStmt = $conn->prepare("INSERT INTO transactions 
                        (booking_id, user_id, amount, payment_method, payment_status, transaction_date, created_at) 
                        VALUES (?, ?, ?, ?, 'paid', NOW(), NOW())");
                    $transStmt->bind_param("iids", $booking_id, $id, $seat_price, $method);
                    $transStmt->execute();
                    $transStmt->close();
                }

                if (empty($errors)) {
                    $conn->commit();

                    $payment_notification = [
                        'type' => 'success',
                        'message' => 'Your payment for ₱' . $amount_display . 
                                             ' was successful via ' . strtoupper($method) . 
                                             '. Redirecting for ticket...',
                        'icon' => '✅',
                        'redirect' => 'receipt.php?ticket=' . urlencode($ticket_code)
                    ];

                    $_SESSION['payment_success'] = "Payment of ₱$amount_display was successful! Please wait while we process your ticket...";

                } else {
                    $conn->rollback();
                }

            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = "Error: " . $e->getMessage();
            }
        } else {
            $errors[] = "Bus not found.";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>MMBC Payment</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{
  --mmbc-blue: #1565c0;
  --love-bus-blue: #0077b6;
  --accent: var(--mmbc-blue);
  --accent2:#ffcc00;
  --muted:#6b7280;
  --card:#ffffff;
  --bg-blue:#D6EAF8; /* NEW: Solid medium-light blue */
  --radius:12px;
  font-family:'Poppins',sans-serif;
}
body {
  /* RE-DESIGNED BACKGROUND START (Solid Clear Blue) */
  background-color: var(--bg-blue);
  /* Added a very subtle, cleaner stripe pattern for depth */
  background-image: repeating-linear-gradient(
    45deg,
    rgba(255, 255, 255, 0.1) 0px,
    rgba(255, 255, 255, 0.1) 1px,
    transparent 1px,
    transparent 20px
  );
  background-size: 40px 40px;
  /* RE-DESIGNED BACKGROUND END */

  margin:0;
  padding:40px;
  display:flex;
  justify-content:center;
  align-items:flex-start;
  min-height:100vh;
  color:#111;
}
.container{width:980px;max-width:96%;display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;}
.panel{background:var(--card);border-radius:var(--radius);box-shadow:0 6px 20px rgba(16,24,40,0.08);padding:24px;}
h1{text-align:center;font-size:24px;color:var(--accent);margin-bottom:20px;}
.pay-methods{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:20px;}
.pay-method{flex:1 1 calc(50% - 10px);display:flex;align-items:center;padding:12px;border:1px solid #e6e6e6;border-radius:10px;cursor:pointer;transition:0.15s;background:#fff;}
.pay-method:hover{transform:translateY(-3px);box-shadow:0 6px 18px rgba(0,0,0,0.04);}
.pay-method.selected{border:1px solid var(--accent);background:#eaf3ff;}
.pay-method img{width:40px;height:auto;margin-right:12px;}
.payment-fields{display:none;margin-top:12px;}
.field-row{display:flex;gap:8px;}
.payment-fields input{width:95%;padding:12px;margin-top:8px;border-radius:8px;border:1px solid #d1d5db;font-size:14px;}
.payment-fields input:focus{border-color:var(--accent);outline:none;box-shadow:0 0 6px rgba(21,101,192,0.12);}
.small{flex:0 0 120px;}
.pay-btn{width:100%;padding:14px;margin-top:12px;border:0;border-radius:10px;color:#fff;font-weight:600;font-size:16px;cursor:pointer;transition:0.15s;}
.pay-btn:hover{opacity:0.95;}
.gc{background:#0077b6;} .maya{background:#00b14f;} .card{background:#1a237e;} .paypal{background:#003087;} .bank{background:#4a5568;}
.summary div{margin-top:6px;font-size:14px;}
.note{font-size:13px;color:var(--muted);margin-top:8px;}
.error{background:#fff1f0;color:#9f3a38;padding:12px;border-radius:8px;margin-bottom:12px;}
.success{background:#f0fff4;color:#0b8a5f;padding:12px;border-radius:8px;margin-bottom:12px;}
.small-muted{font-size:12px;color:var(--muted);}
.badge{display:inline-block;padding:6px 10px;border-radius:999px;background:#eef2ff;color:#1e3a8a;font-weight:600;margin-left:8px;font-size:12px;}
.back-btn{display:inline-block; padding:10px 16px; background:var(--accent2); color:#1e3a8a; border-radius:8px; font-weight:600; text-decoration:none; transition:0.2s; margin-top: 20pxs; margin-bottom:5px;}
.back-btn:hover{opacity:0.9;}
.payment-notification {
  position: fixed;
  top: 10px;
  left: 40%;
  transform: translateX(-50%);
  width: 300px;
  background: #ffffff;
  border: 1px solid #4CAF50;
  border-left: 5px solid #4CAF50;
  padding: 15px;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  z-index: 1000;
  font-size: 14px;
  display: none;
  animation: fadeInOut 3s forwards;
}

.payment-notification strong {
  color: #2e7d32;
  margin-right: 5px;
  font-size: 16px;
  display: block;
  margin-bottom: 5px;
}
@keyframes fadeInOut {
  0% { opacity: 0; transform: translateY(-30px); }
  10% { opacity: 1; transform: translateY(0); }
  80% { opacity: 1; transform: translateY(0); }
  100% { opacity: 0; transform: translateY(-30px); }
}
</style>
<script>
function luhnValid(cardNumber){
  const digits = cardNumber.replace(/\s+/g,'').split('').reverse().map(d=>parseInt(d,10));
  let sum=0;
  for(let i=0;i<digits.length;i++){
    let d = digits[i];
    if(i%2===1){ d = d*2; if(d>9) d-=9; }
    sum += d;
  }
  return (sum % 10) === 0;
}
function formatCardNumber(e){
  let v = e.value.replace(/\D/g,'').slice(0,19);
  let groups = v.match(/.{1,4}/g);
  e.value = groups ? groups.join(' ') : v;
}
function formatExpiry(e){
  let v = e.value.replace(/\D/g,'').slice(0,4);
  if(v.length >= 3) v = v.slice(0,2) + '/' + v.slice(2);
  e.value = v;
}
function formatCVV(e){ e.value = e.value.replace(/\D/g,'').slice(0,4); }
function formatPhone(e){
  let v = e.value.replace(/\D/g,'');
  if(v.startsWith('63')) v = '+' + v;
  if(v.startsWith('0')) {
    v = v.replace(/^(\d{4})(\d{3})(\d{4}).*/,'$1-$2-$3');
  } else if(v.startsWith('+63')) {
    v = v.replace(/^\+63(\d{3})(\d{3})(\d{4}).*/,'+63 $1-$2-$3');
  }
  e.value = v;
}
let selectedMethod = '';
function pickMethod(id){
  selectedMethod = id;
  document.querySelectorAll('.pay-method').forEach(el => el.classList.remove('selected'));
  const btn = document.getElementById(id+'-btn');
  if(btn) btn.classList.add('selected');
  document.querySelectorAll('.payment-fields').forEach(f => f.style.display='none');
  const fields = document.getElementById(id+'-fields');
  if(fields) fields.style.display = 'block';
  const msg = document.getElementById('pay-msg'); if(msg) msg.innerHTML='';
}
function validateFor(method){
  const info = {};
  if(method === 'gcash' || method === 'maya'){
    const phone = document.getElementById(method + '-phone').value.trim();
    const digits = phone.replace(/\D/g,'');
    if(!(digits.length === 11 && digits.startsWith('09')) && !(digits.length === 12 && digits.startsWith('63'))){
      return {ok:false, message:'Enter a valid Philippine mobile number (09XXXXXXXXX).'};
    }
    info.number = phone;
    return {ok:true, payment_info: JSON.stringify(info)};
  } else if(method === 'card'){
    const number = document.getElementById('card-number').value.replace(/\s/g,'');
    const name = document.getElementById('card-name').value.trim();
    const expiry = document.getElementById('card-expiry').value.trim();
    const cvv = document.getElementById('card-cvv').value.trim();
    if(number.length < 13 || number.length > 19 || !/^\d+$/.test(number)) return {ok:false, message:'Enter a valid card number.'};
    if(!luhnValid(number)) return {ok:false, message:'Card number failed validation (Luhn check).'};
    if(!/^\d{2}\/\d{2}$/.test(expiry)) return {ok:false, message:'Expiry must be in MM/YY format.'};
    const parts = expiry.split('/');
    const mm = parseInt(parts[0],10), yy = parseInt(parts[1],10);
    if(mm < 1 || mm > 12) return {ok:false, message:'Invalid expiry month.'};
    const now = new Date();
    const currentYY = now.getFullYear() % 100;
    const currentMM = now.getMonth() + 1;
    if(yy < currentYY || (yy === currentYY && mm < currentMM)) return {ok:false, message:'Card has expired.'};
    if(!/^\d{3,4}$/.test(cvv)) return {ok:false, message:'CVV should be 3 or 4 digits.'};
    if(name.length < 2) return {ok:false, message:'Enter the name on the card.'};
    info.number = number.replace(/(\d{4})(?=\d)/g,'$1 ');
    info.name = name;
    info.expiry = expiry;
    info.cvv = cvv;
    return {ok:true, payment_info: JSON.stringify(info)};
  } else if(method === 'paypal'){
    const email = document.getElementById('paypal-email').value.trim();
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if(!emailPattern.test(email)) return {ok:false, message:'Enter a valid PayPal email.'};
    info.email = email;
    return {ok:true, payment_info: JSON.stringify(info)};
  } else if(method === 'bank'){
    const acct = document.getElementById('bank-account').value.replace(/\s/g,'').trim();
    const bank = document.getElementById('bank-name').value.trim();
    if(!/^\d{6,20}$/.test(acct)) return {ok:false, message:'Enter a valid bank account number (6-20 digits).'};
    if(bank.length < 2) return {ok:false, message:'Enter the bank name.'};
    info.account = acct;
    info.bank = bank;
    return {ok:true, payment_info: JSON.stringify(info)};
  }
  return {ok:false, message:'Unknown payment method.'};
}
function submitPayment(method){
  const msgEl = document.getElementById('pay-msg'); if(msgEl) msgEl.innerHTML='';
  if(!method){ if(msgEl) msgEl.innerHTML = '<div class="error">Please select a payment method.</div>'; return; }
  const v = validateFor(method);
  if(!v.ok){ if(msgEl) msgEl.innerHTML = '<div class="error">'+v.message+'</div>'; return; }
  document.getElementById('method-field').value = method;
  document.getElementById('payment-info-field').value = v.payment_info;
  document.getElementById('payment-form').submit();
}
function showNotification(data){
  const notifEl = document.getElementById('payment-notification');
  if(!notifEl || data.type !== 'success') return;
  notifEl.innerHTML = `<strong>${data.icon} Payment Successful</strong>${data.message}`;
  notifEl.style.display = 'block';
  if(data.redirect){
    setTimeout(() => { window.location.href = data.redirect; }, 2000);
  }
}
</script>
</head>
<body>
<?php if ($payment_notification): ?>
<div class="payment-notification" id="payment-notification"></div>
<script>
  showNotification(<?php echo json_encode($payment_notification); ?>);
</script>
<?php endif; ?>
<div class="container">
  <div class="panel">
    <h1>Complete Your Payment <span class="badge">Secure</span></h1>

    <?php if(!empty($errors)): ?>
      <div class="error">
        <ul><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
      </div>
    <?php endif; ?>

    <form id="payment-form" method="POST" action="payment.php">
      <input type="hidden" name="busno" value="<?php echo htmlspecialchars($busno); ?>">
      <input type="hidden" name="seatno" value="<?php echo htmlspecialchars($seatno); ?>">
      <input type="hidden" name="method" id="method-field">
      <input type="hidden" name="payment_info" id="payment-info-field">

      <div class="pay-methods">
        <div id="gcash-btn" class="pay-method" onclick="pickMethod('gcash')"><img src="backgrounds/gcash.png"><span>GCash</span></div>
        <div id="maya-btn" class="pay-method" onclick="pickMethod('maya')"><img src="backgrounds/maya.png"><span>Maya</span></div>
        <div id="card-btn" class="pay-method" onclick="pickMethod('card')"><img src="backgrounds/card.png"><span>Credit / Debit Card</span></div>
        <div id="paypal-btn" class="pay-method" onclick="pickMethod('paypal')"><img src="backgrounds/paypal.png"><span>PayPal</span></div>
        <div id="bank-btn" class="pay-method" onclick="pickMethod('bank')"><img src="backgrounds/bank.png"><span>Bank Transfer</span></div>
      </div>

      <div id="gcash-fields" class="payment-fields">
        <label>GCash Number</label>
        <input id="gcash-phone" type="text" placeholder="09XXXXXXXXX" oninput="formatPhone(this)">
        <button type="button" class="pay-btn gc" onclick="submitPayment('gcash')">Pay ₱<?php echo $amount_display; ?> via GCash</button>
      </div>

      <div id="maya-fields" class="payment-fields">
        <label>Maya Number</label>
        <input id="maya-phone" type="text" placeholder="09XXXXXXXXX" oninput="formatPhone(this)">
        <button type="button" class="pay-btn maya" onclick="submitPayment('maya')">Pay ₱<?php echo $amount_display; ?> via Maya</button>
      </div>

      <div id="card-fields" class="payment-fields">
        <label>Card Number</label>
        <input id="card-number" type="text" placeholder="XXXX XXXX XXXX XXXX" oninput="formatCardNumber(this)">
        <label>Name on Card</label>
        <input id="card-name" type="text" placeholder="Full Name">
        <div class="field-row">
          <div class="small"><label>Expiry</label><input id="card-expiry" type="text" placeholder="MM/YY" oninput="formatExpiry(this)"></div>
          <div class="small"><label>CVV</label><input id="card-cvv" type="text" placeholder="CVV" oninput="formatCVV(this)"></div>
        </div>
        <button type="button" class="pay-btn card" onclick="submitPayment('card')">Pay ₱<?php echo $amount_display; ?> via Card</button>
      </div>

      <div id="paypal-fields" class="payment-fields">
        <label>PayPal Email</label>
        <input id="paypal-email" type="email" placeholder="example@paypal.com">
        <button type="button" class="pay-btn paypal" onclick="submitPayment('paypal')">Pay ₱<?php echo $amount_display; ?> via PayPal</button>
      </div>

      <div id="bank-fields" class="payment-fields">
        <label>Bank Name</label>
        <input id="bank-name" type="text" placeholder="Bank Name">
        <label>Account Number</label>
        <input id="bank-account" type="text" placeholder="Account Number">
        <button type="button" class="pay-btn bank" onclick="submitPayment('bank')">Pay ₱<?php echo $amount_display; ?> via Bank Transfer</button>
      </div>

      <div id="pay-msg"></div>
    </form>
  </div>

  <div class="panel summary">
    <h1>Summary</h1>
    <div><strong>Bus No:</strong> <?php echo htmlspecialchars($busno); ?></div>
    <div><strong>Seats:</strong> <?php echo htmlspecialchars($seatno); ?></div>
    <div><strong>Passengers:</strong> <?php echo htmlspecialchars($passengers); ?></div>
    <div><strong>Amount:</strong> ₱<?php echo $amount_display; ?></div>
    <div class="note">Please review before confirming your payment.</div>
    <a href="book.php?busno=<?php echo urlencode($busno); ?>" class="back-btn">Change Seats</a>
  </div>
</div>
</body>
</html>