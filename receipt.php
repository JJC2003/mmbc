<?php
session_start();
include "db.php";
require_once __DIR__ . "/phpqrcode/phpqrcode.php"; 

$id = $_SESSION['id'] ?? null;
if (!$id) {
    header("Location: login.php");
    exit();
}

$ticket_code = $_GET['ticket'] ?? '';
if (empty($ticket_code)) {
    die("Ticket code missing.");
}

$stmt = $conn->prepare("
    SELECT t.seat_numbers, t.amount, t.created_at, b.bus_number, u.first_name, u.last_name, u.email, u.mobile
    FROM tickets t
    JOIN bus b ON t.bus_id = b.bus_id
    JOIN users u ON t.user_id = u.id
    WHERE t.ticket_code = ?
    LIMIT 1
");
$stmt->bind_param("s", $ticket_code);
$stmt->execute();
$stmt->bind_result($seat_numbers, $amount, $created_at, $bus_number, $first_name, $last_name, $email, $phone);
$found = $stmt->fetch();
$stmt->close();

if (!$found) {
    die("Invalid ticket code.");
}

$passenger_name = trim($first_name . ' ' . $last_name);
$seatList = htmlspecialchars($seat_numbers);
$total_display = number_format((float)$amount, 2);

$verifyUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http")
           . "://{$_SERVER['HTTP_HOST']}" . dirname($_SERVER['REQUEST_URI']) . "/verify_ticket.php?code=" . urlencode($ticket_code);

$qrText = "Ticket Verification URL:\n" . $verifyUrl . "\n\n"
        . "Passenger: $passenger_name\nBus: $bus_number\nSeats: $seat_numbers\nAmount: ₱$total_display\nDate: $created_at";

$qrDir = __DIR__ . "/qrcodes/";
if (!is_dir($qrDir)) mkdir($qrDir, 0755, true);
$qrFileName = "ticket_" . preg_replace('/[^a-zA-Z0-9_\-]/','', $ticket_code) . ".png";
$qrFilePath = $qrDir . $qrFileName;

if (!file_exists($qrFilePath)) {
    QRcode::png($qrText, $qrFilePath, QR_ECLEVEL_L, 5, 2);
}

$qrWebPath = "qrcodes/" . $qrFileName;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt — <?= htmlspecialchars($ticket_code) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
:root{
  --accent:#2563eb;       
  --muted:#6b7280;
  --bg:#f8fafc;
  --card:#ffffff;
  --glass: rgba(255,255,255,0.6);
  --radius:14px;
  --shadow: 0 10px 30px rgba(16,24,40,0.08);
  --mono: "Courier New", monospace;
}
*{box-sizing:border-box}
html,body{height:100%}
body{
  font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
  background: linear-gradient(135deg, #4f8cff 10%, #76e7b8 100%);
  color:#111827;
  margin:0;
  padding:28px;
  display:flex;
  align-items:center;
  justify-content:center;
  -webkit-font-smoothing:antialiased;
}
.receipt-wrap{
  width:100%;
  max-width:960px;
  display:grid;
  grid-template-columns: 1fr 360px;
  gap:24px;
  align-items:start;
}
.card {
  background: var(--card);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding:24px;
  overflow:hidden;
}
.header {
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
}
.brand {
  display:flex;
  align-items:center;
  gap:12px;
}
.logo {
  width:52px;
  height:52px;
  border-radius:10px;
  background: linear-gradient(135deg,var(--accent), #7c3aed);
  display:flex;
  align-items:center;
  justify-content:center;
  color:#fff;
  font-weight:700;
  font-size:20px;
  box-shadow: 0 6px 18px rgba(37,99,235,0.18);
}
.company {
  font-size:16px;
  font-weight:600;
}
.sub { color:var(--muted); font-size:13px; }
.badge {
  background: linear-gradient(90deg, rgba(37,99,235,0.12), rgba(124,58,237,0.08));
  border-radius:8px;
  padding:8px 10px;
  font-weight:600;
  color:var(--accent);
  font-size:13px;
  display:inline-flex;
  align-items:center;
  gap:8px;
}
.meta {
  margin-top:18px;
  display:grid;
  grid-template-columns: 1fr 1fr;
  gap:12px 18px;
}
.meta .meta-item { font-size:13px; color:var(--muted); }
.meta .meta-item strong { display:block; color:#111827; font-weight:600; font-size:15px; margin-top:6px;}
.table {
  margin-top:18px;
  border-radius:10px;
  overflow:hidden;
  background: linear-gradient(180deg,#f8fafc 0,#fff 30%);
  border:1px solid #eef2ff;
}
.table .row {
  display:flex;
  padding:12px 14px;
  align-items:center;
  gap:12px;
}
.table .row.head {
  background: rgba(15,23,42,0.03);
  font-weight:600;
  color:#0f172a;
}
.table .row .col { flex:1; font-size:14px; color:#111827; }
.table .row .col.right { text-align:right; }
.total-panel{
  margin-top:14px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  padding:12px;
  border-radius:10px;
  background: linear-gradient(90deg, rgba(37,99,235,0.03), rgba(124,58,237,0.02));
  border:1px solid rgba(37,99,235,0.06);
}
.total-panel .label{ color:var(--muted); font-size:14px; }
.total-panel .amount{ font-weight:700; font-size:20px; color:#0b1220; }
.actions {
  margin-top:18px;
  display:flex;
  gap:10px;
  flex-wrap:wrap;
}
.side {
  position:relative;
  padding:18px;
  border-radius:14px;
  background: linear-gradient(180deg,#ffffff, #fbfdff);
  border:1px solid rgba(15,23,42,0.03);
  box-shadow: 0 8px 24px rgba(12,18,32,0.06);
  text-align:center;
}
.side .chip {
  display:inline-block;
  padding:6px 10px;
  border-radius:999px;
  font-size:13px;
  color:var(--muted);
  background: rgba(15,23,42,0.03);
  margin-bottom:14px;
}
.qr-wrap {
  margin:12px 0 8px;
  padding:10px;
  border-radius:12px;
  background: linear-gradient(180deg, #fbfdff, #f7fbff);
  border:1px solid #eef6ff;
  display:inline-block;
}
.qr-wrap img{ width:220px; height:220px; display:block; border-radius:6px; }
.side .info { margin-top:10px; color:var(--muted); font-size:13px; }
.side .small { color:var(--muted); font-size:12px; margin-top:8px; }
.btn {
  display:inline-flex;
  align-items:center;
  gap:10px;
  padding:10px 14px;
  border-radius:10px;
  border:0;
  cursor:pointer;
  text-decoration:none;
  color:#fff;
  background:var(--accent);
  font-weight:600;
  transition:transform .12s ease, box-shadow .12s ease;
}
.btn.ghost {
  background:transparent;
  color:var(--accent);
  border:1px solid rgba(37,99,235,0.12);
}
.btn:hover{ transform:translateY(-3px); box-shadow:0 10px 30px rgba(37,99,235,0.12); }
@media print {
  body{ padding:0; background:white; }
  .receipt-wrap{ max-width:720px; grid-template-columns: 1fr 280px; gap:12px; }
  .btn, .actions, .small { display:none !important; }
  .side .qr-wrap img{ width:180px; height:180px; }
  .card, .side{ box-shadow:none; border: none; border-radius:0; }
}
@media (max-width:880px){
  .receipt-wrap{ grid-template-columns: 1fr; padding:12px; }
  .side { order: -1; margin-bottom:12px; }
  .qr-wrap img{ width:180px; height:180px; }
}
</style>
</head>
<body>

<div class="receipt-wrap">

  <div class="card" aria-labelledby="receiptTitle">
    <div class="header" role="banner">
      <div class="brand">
        <div class="logo">MM</div>
        <div>
          <div class="company">MMBC Bus</div>
          <div class="sub">Booking Receipt</div>
        </div>
      </div>

      <div style="text-align:right;">
        <div class="badge">Verified • Ticket</div>
        <div style="font-size:12px; color:var(--muted); margin-top:6px;">
          <span style="display:block">Code</span>
          <strong style="font-family:var(--mono); font-size:13px; letter-spacing:0.6px; display:inline-block; margin-top:6px;"><?= htmlspecialchars($ticket_code) ?></strong>
        </div>
      </div>
    </div>

    <div id="receiptTitle" style="margin-top:16px; font-size:15px; color:#111827; font-weight:600;">
      Hello, <?= htmlspecialchars($passenger_name) ?>
    </div>

    <div class="meta" role="group" aria-label="Ticket metadata">
      <div class="meta-item">
        <span class="sub">Bus Number</span>
        <strong><?= htmlspecialchars($bus_number) ?></strong>
      </div>
      <div class="meta-item">
        <span class="sub">Date</span>
        <strong><?= htmlspecialchars($created_at) ?></strong>
      </div>

      <div class="meta-item">
        <span class="sub">Contact</span>
        <strong><?= htmlspecialchars($email) ?> · <?= htmlspecialchars($phone) ?></strong>
      </div>
      <div class="meta-item">
        <span class="sub">Seats</span>
        <strong><?= $seatList ?></strong>
      </div>
    </div>

    <div class="table" aria-hidden="false" role="table" style="margin-top:18px;">
      <div class="row head" role="row">
        <div class="col" role="columnheader">Description</div>
        <div class="col right" role="columnheader">Amount</div>
      </div>

      <div class="row" role="row">
        <div class="col">Ticket (Seats: <?= $seatList ?>)</div>
        <div class="col right">₱<?= $total_display ?></div>
      </div>
    </div>

    <div class="total-panel" aria-hidden="false">
      <div class="label">Total Paid</div>
      <div class="amount">₱<?= $total_display ?></div>
    </div>

    <div class="actions" style="margin-top:14px;">
      <button class="btn" onclick="window.print()" title="Print receipt">🖨️ Print</button>
      <a class="btn ghost" href="<?= htmlspecialchars($qrWebPath) ?>" download="QR_<?= htmlspecialchars($ticket_code) ?>.png" title="Download QR">💾 Download QR</a>
      <button class="btn ghost" onclick="copyVerify()" title="Copy verification link">🔗 Copy Link</button>
      <a class="btn" href="main.php?busno=<?= htmlspecialchars($bus_number) ?>" style="background:#0f172a" title="Back to listing">Home</a>
    </div>

    <div style="margin-top:14px; color:var(--muted); font-size:13px;">
      <div><strong>Note:</strong> Keep this receipt for boarding. QR scan is required for verification.</div>
    </div>
  </div>

  <aside class="side" aria-label="QR code and verification">
    <div class="chip">Ticket • <?= htmlspecialchars($ticket_code) ?></div>

    <div class="qr-wrap" role="img" aria-label="QR code">
      <img src="<?= htmlspecialchars($qrWebPath) ?>" alt="QR code for <?= htmlspecialchars($ticket_code) ?>" id="qrImage">
    </div>

    <div class="info">
      <div style="font-weight:700; font-size:15px;"><?= htmlspecialchars($passenger_name) ?></div>
      <div style="margin-top:6px; color:var(--muted); font-size:13px;">
        <?= htmlspecialchars($bus_number) ?> · Seats: <?= $seatList ?>
      </div>
    </div>

    <div class="small">
      <div style="margin-top:12px; font-size:12px; color:var(--muted);">Scan to verify ticket</div>

      <div style="margin-top:10px; display:flex; gap:8px; justify-content:center;">
        <button class="btn" onclick="sendQRCode()" title="Send QR via server">📩 Send</button>
        <button class="btn ghost" onclick="openVerify()" title="Open verification page">🔎 Verify</button>
      </div>
    </div>
  </aside>

</div>

<script>
function openVerify() {
  const url = <?= json_encode($verifyUrl) ?>;
  window.open(url, '_blank');
}

function copyVerify() {
  const url = <?= json_encode($verifyUrl) ?>;
  navigator.clipboard?.writeText(url).then(function(){
    alert('Verification link copied to clipboard.');
  }, function(){
    prompt('Copy the verification link:', url);
  });
}

async function sendQRCode() {
  try {
    const ticket = <?= json_encode($ticket_code) ?>;
    const res = await fetch('send_qr.php?ticket=' + encodeURIComponent(ticket));
    const text = await res.text();
    alert(text);
  } catch (err) {
    alert('Failed to send QR: ' + err.message);
  }
}
</script>
</body>
</html>
