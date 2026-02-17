<?php
session_start();
// Prevent browser caching so back-button won't show protected pages after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

include "db.php";

// Require authentication — redirect to index if not logged in
if (!isset($_SESSION['id'])) {
  header("Location: index.php");
  exit();
}

$search_date = isset($_GET['search_time']) ? $_GET['search_time'] : date('Y-m-d');
$destination_filter = isset($_GET['destination']) ? $_GET['destination'] : '';
$where_clause = "WHERE DATE(timedeparture) = '$search_date' AND status NOT IN ('departing','cancelled','completed')";
if (!empty($destination_filter)) {
    $where_clause .= " AND destination LIKE '%$destination_filter%'";
}

$order_clause = "ORDER BY timedeparture ASC";
$schedulesResult = $conn->query("SELECT * FROM bus $where_clause $order_clause");

$schedules = [];
if ($schedulesResult && $schedulesResult->num_rows > 0) {
    while ($row = $schedulesResult->fetch_assoc()) {
        if (in_array(strtolower($row['status']), ['departing', 'cancelled', 'completed'])) continue;
        $schedules[] = $row;
    }
}
$destinationsResult = $conn->query("SELECT DISTINCT destination FROM bus ORDER BY destination");
$destinations = [];
if ($destinationsResult && $destinationsResult->num_rows > 0) {
    while ($row = $destinationsResult->fetch_assoc()) {
        $destinations[] = $row['destination'];
    }
}
$total_buses = count($schedules);
$total_seats = 0;
foreach ($schedules as $bus) {
    $seat_query = $conn->query("SELECT COUNT(*) AS available_seats FROM seats WHERE bus_id='{$bus['bus_id']}' AND status='available'");
    if ($seat_query && $seat_query->num_rows > 0) {
        $total_seats += intval($seat_query->fetch_assoc()['available_seats']);
    }
}

$total_dest = count($destinations);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>MMBC BUS - Book Your Journey</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@900&display=swap" rel="stylesheet">
<style>
body {
    margin: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
    min-height: 100vh;
    background: linear-gradient(135deg, #4f8cff 10%, #76e7b8 100%);
    color: #22304e;
    position: relative;
    overflow-x: hidden;
}
.top-curve {
    width: 100%;
    height: 230px;
    background: linear-gradient(105deg, #8beefd 5%, #6e6df9 87%);
    position: absolute;
    top: 0; left: 0;
    z-index: 0;
    border-radius: 0 0 55% 55%/0 0 28% 28%;
    box-shadow: 0 7px 31px #6e6df999;
    animation: gradientMove 9s ease-in-out infinite alternate;
    overflow: hidden;
}
#busParticles { position: absolute; top: 0; left: 0; width: 100vw; height: 155px; pointer-events: none; z-index: 1; }
@keyframes gradientMove { 0% {background-position: 0% 50%;} 100% {background-position: 100% 60%;} }
header { background: none; color: #fff; display: flex; align-items: center; padding: 24px 18px 14px 24px; justify-content: space-between; position: relative; z-index: 203; }
.bus-logo-wrap { margin-right: 15px; align-self: flex-start; animation: busDropIn 1.2s cubic-bezier(.42,.17,.62,1.28); position: relative; z-index: 3; }
#mmbc-bus-hero { filter: drop-shadow(0 8px 20px #1877ff33); animation: busBounce 2.6s infinite alternate; }
@keyframes busDropIn { from { opacity:0; transform:translateY(-40px) scale(.91);} to { opacity:1; transform:translateY(0) scale(1);} }
@keyframes busBounce { 0%   { transform:translateY(0);} 100% { transform:translateY(10px);} }
.header-title {
    font-family: 'Montserrat', 'Segoe UI', Arial, sans-serif;
    background: linear-gradient(270deg,#f6ff00,#00ffe1,#1888ff,#f408d8,#ff8000,#f6ff00);
    background-size: 1300% 1300%;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    animation: rainbow 6s linear infinite;
    font-size: 2.4rem;
    letter-spacing: 2.5px;
    font-weight: 900;
    position: relative;
    text-shadow: 0 3px 32px #fff9, 0 6px 30px #8beefd70;
}
@keyframes rainbow {
    0% {background-position:0% 50%;}
    20% {background-position:50% 100%;}
    40% {background-position:100% 50%;}
    60% {background-position:70% 0%;}
    80% {background-position:0% 50%;}
    100% {background-position:0% 50%;}
}
.header-title::after {
    content: '';
    display: block;
    width: 100%;
    height: 7px;
    background: linear-gradient(90deg,#8beefd55 0%,#76e7b8 96%,#fff0 100%);
    filter: blur(4px);
    border-radius: 9px;
    margin-top: -8px;
    animation: sparkleGlow 1.9s infinite alternate cubic-bezier(.6,.15,.42,1.5);
}
@keyframes sparkleGlow { 0%{opacity:.3;} 100%{opacity:.92;} }
nav { display: none; }
.hamburger { display: flex !important; flex-direction: column; justify-content: space-between; width: 34px; height: 26px; cursor: pointer; margin-left: 19px; z-index: 2004; }
.hamburger div { height: 5px; border-radius: 6px; background: #fff; margin: 2.2px 0; transition: all .32s cubic-bezier(.6,-0.28,.74,.05);}
.hamburger.active div:nth-child(1) { transform: rotate(44deg) translateY(10px);}
.hamburger.active div:nth-child(2) { opacity: 0;}
.hamburger.active div:nth-child(3) { transform: rotate(-44deg) translateY(-10px);}
.dropdown-menu {
    position: fixed; 
    top: 70px;       
    right: 20px;     
    z-index: 2005;  
    display: none;
    flex-direction: column;
    background: #1877ff;
    padding: 10px 0;
    border-radius: 14px;
    min-width: 160px;
    max-width: 90vw;
    box-shadow: 0 8px 21px #53e3b844;
}
@keyframes menuFadeIn { from {opacity:0; margin-top:-12px;} to{opacity:1; margin-top:0;}}
.dropdown-menu a {
    color: #fff; padding:13px 22px; font-size:1.08rem; border-bottom:1px solid #76e7b855; text-decoration:none; transition:background .15s;
    position: relative;
    overflow: visible;
}
.dropdown-menu a:last-child { border-bottom:none; }
.dropdown-menu a:hover {background: #53e3b8; color: #22304e;}

@keyframes badgePulse { to { background:#53e3b8; color:#fff;} }
.main-content { max-width: 740px; margin: 68px auto 0 auto; background: rgba(255,255,255,0.92); border-radius: 26px;
    box-shadow: 0 11px 56px #0764ff29; padding: 36px 16px 34px 16px; z-index: 2; position: relative; backdrop-filter: blur(2px);}
.hero-simple { text-align: center; margin-bottom: 18px;}
.hero-simple h1 { color: #1876ff; font-size: 2.15rem; margin: 0 0 8px 0; font-weight: 900; letter-spacing: 0.7px; animation: slideInTop 1.2s;}
@keyframes slideInTop { from { opacity: 0; transform: translateY(-45px);} to {opacity:1; transform: translateY(0);}}
.hero-simple p { color: #323374; margin: 0; font-size: 1.16rem; font-weight: 500; animation: fadeIn 1.8s;}
@keyframes fadeIn { from {opacity: 0;} to {opacity: 1;} }
.search-section { margin: 32px 0 20px 0; background: linear-gradient(110deg, #fafdff 75%, #daf0fc 100%);
    box-shadow: 0 7px 22px #8beefd50; padding: 24px 14px; border-radius: 14px;}
.search-form { display: flex; gap: 15px; flex-wrap: wrap; align-items: center;}
.form-group { display: flex; flex-direction: column; min-width: 145px; flex: 1;}
.form-group label { font-size: 1rem; color: #1877ff; font-weight: bold; margin-bottom: 4px;}
.form-group input,.form-group select { padding: 9px 10px; font-size: 1rem; border-radius: 7px; border: 1.5px solid #76e7b8;
    background: #f1fbfe; font-weight: 500; box-shadow: 0 1px 7px #8beefd22; transition: box-shadow .16s, border-color .14s;}
.form-group input:focus,.form-group select:focus { outline: none; border-color: #4a72e5; box-shadow: 0 4px 17px #8beefd44; }
.search-btn {
    padding: 13px 28px;
    background: linear-gradient(90deg,#1877ff,#53e3b8);
    color: #fff;
    border: none;
    border-radius: 17px;
    font-weight: 800;
    font-size: 1.07rem;
    cursor: pointer;
    box-shadow: 0 5px 24px #53e3b866;
    margin-top: 14px;
    letter-spacing: 0.5px;
    transition: background .19s, box-shadow .17s, transform .11s;
    animation: pulseGlow 2.4s infinite;
    position: relative;
    overflow: visible;
}
@keyframes pulseGlow {0%,100%{box-shadow: 0 0 28px #53e3b844;} 50%{box-shadow: 0 0 38px #1877ff66;} }
.search-btn:hover { background: linear-gradient(90deg,#53e3b8,#1877ff); transform: translateY(-2px) scale(1.07);}
.stats-summary { margin: 24px 0 18px 0; display: flex; gap: 35px; justify-content: center; font-size: 1.09rem; color: #1368ae; font-weight: 800; text-shadow: 0 4px 17px #8beefd22; }
.cards-area { margin-top: 24px; }
.bus-card {
    background: rgba(255,255,255,0.97);
    border-radius: 17px;
    box-shadow: 0 9px 28px #6ec6ff1f;
    border: 2px solid #54e3b866;
    padding: 23px 17px 19px 23px;
    margin-bottom: 17px;
    transition: box-shadow .18s, border .14s, transform .13s, background .22s;
    position: relative;
    overflow: hidden;
    animation: cardPop .9s cubic-bezier(.31,.68,.42,1.56);
    opacity: 0.995;
}
@keyframes cardPop { from {opacity: 0; transform: scale(.93);} to {opacity: .995; transform: scale(1);} }
.bus-card:before {
    content:"";
    position:absolute;top:0;right:0;width:85px;height:100%;background:linear-gradient(120deg,#8beefd22 10%,transparent 100%);
    opacity:.93;z-index:1;pointer-events:none;
}
.bus-card:hover {
    box-shadow: 0 18px 58px #1877ff32;
    background: linear-gradient(111deg,#fafdff 85%, #8beefd29);
    border-color: #0764ff88;
    transform: translateY(-7px) scale(1.03);
}
.bus-card:after {
    content:"";
    position:absolute;top:0;left:0;
    width:100%;height:100%;
    background: radial-gradient(ellipse at top left, #53e3b824 2%, transparent 95%);
    opacity:0;
    transition: opacity .3s;
    z-index:0;
    pointer-events:none;
}
.bus-card:hover:after { opacity:1; }
.bus-card-header { display: flex; align-items: center; gap: 11px; color:#4a72e5; font-weight: 800; font-size: 1.21rem; margin-bottom: 2px; margin-top: 2px;}
.bus-card-header .station { font-size: 1.07rem; letter-spacing: .6px;}
.route-indicator { font-size: .99rem; background: #8beefd; color: #165cd8; border-radius: 13px; padding: 3px 11px; font-weight: 800;}
.time-section { margin-top: 3px; }
.time-label { font-weight: 700; color: #1876ff }
.bus-number { color: #53e3b8; font-weight: 700; margin-top: 4px; }
.seats-available { color:#1877ff; font-weight: 800; margin-top:4px;}
.amenities {
    display: flex;
    gap: 11px;
    flex-wrap: wrap;
    margin: 10px 0 4px 0;
    font-size: .99rem;
}
.amenity { 
    background: #eafffa; color: #1877ff; border-radius: 8px; padding: 6px 11px; 
    display: flex; align-items: center; gap: 5px; animation: fadeInAmen .3s;
}
@keyframes fadeInAmen { from {opacity:.2;} to {opacity:1;} }
.book-section { margin-top: 8px;}
.book {
    background: linear-gradient(93deg,#1877ff 27%,#53e3b8 100%);
    color: #fff;
    border-radius: 13px;
    padding: 10px 32px;
    font-weight: 900;
    font-size:1.07rem;
    text-decoration: none;
    border: none;
    display: inline-block;
    box-shadow: 0 3px 22px #76e7b843;
    letter-spacing: .8px;
    transition: background .19s, transform .11s, box-shadow .13s, outline .14s;
    overflow: hidden;
    position: relative;
    cursor: pointer;
    outline: none;
    z-index: 2;
}
.book:after {
    content: '';
    position: absolute;
    left: 50%; top: 50%;
    transform: translate(-50%,-50%) scale(0);
    width: 200%; height: 200%;
    background: radial-gradient(circle,#53e3b8 40%,transparent 80%);
    opacity: 0.42;
    pointer-events: none;
    transition: transform 0.38s cubic-bezier(.5,1.6,.6,.88), opacity .41s;
    z-index: 1;
}
.book.ripple:after {
    transform: translate(-50%,-50%) scale(1);
    opacity: 0;
    transition: transform 0.6s cubic-bezier(.5,1.96,.56,.93), opacity .49s;
}
.book:active {
  outline: 0;
  transform: scale(.976);
}
.book span.text {
    position: relative;
    z-index: 3;
    font-family: Montserrat,sans-serif;
    font-weight: 900;
    letter-spacing: 1.3px;
}
@media (max-width: 700px) {
    .main-content {padding:10px 1vw;}
    .stats-summary { flex-direction: column; gap: 7px; }
    .bus-logo-wrap { margin-left: 2vw;}
}
</style>
</head>
<body>
<div class="top-curve">
  <canvas id="busParticles"></canvas>
</div>
<header>
  <div class="bus-logo-wrap">
    <svg id="mmbc-bus-hero" viewBox="0 0 140 54" width="120" height="52" fill="none">
      <g>
        <rect x="8" y="20" width="122" height="20" rx="9" fill="#1877ff"/>
        <rect x="23" y="23" width="86" height="13" rx="5" fill="#eafffa"/>
        <circle cx="33" cy="43" r="7" fill="#323374"/>
        <circle cx="107" cy="43" r="7" fill="#323374"/>
        <circle cx="33" cy="43" r="3.5" fill="#8beefd"/>
        <circle cx="107" cy="43" r="3.5" fill="#8beefd"/>
        <rect x="36" y="25" width="18" height="7" rx="2" fill="#1877ff" opacity="0.22"/>
        <rect x="60" y="25" width="14" height="7" rx="2" fill="#1877ff" opacity="0.22"/>
        <rect x="78" y="25" width="11" height="7" rx="2" fill="#1877ff" opacity="0.22"/>
      </g>
    </svg>
  </div>
  <div class="header-title">MMBC BUS</div>
  <nav>
    <a href="about.html">About</a>
    <a href="analytic.php">Dashboard</a>
    <a href="rates.html">Rates</a>
  </nav>
  <div class="hamburger" id="hamburger">
    <div></div>
    <div></div>
    <div></div>
  </div>
  <div class="dropdown-menu" id="dropdownMenu">
      <a href="about.html"><i class="fas fa-info-circle"></i> About</a>
      <a href="analytic.php"><i class="fas fa-chart-bar"></i> Dashboard</a>
      <a href="rates.html"><i class="fas fa-tag"></i> Rates</a>
      <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
      <a href="help.html"><i class="fas fa-question-circle"></i> FAQs</a>
      <a href="live-gps.php"><i class="fas fa-map-marked-alt"></i> Live GPS</a>
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Log out</a>
  </div>
</header>
<div class="main-content">
  <div class="hero-simple">
      <h1 data-animate="neon">Travel With MMBC</h1>
      <p class="pulse" style="color:#53e3b8;font-weight:700;letter-spacing:0.6px;">Enjoy booking with style and speed!</p>
  </div>
  <div class="search-section">
      <form class="search-form" method="GET">
          <div class="form-group">
              <label for="search_time">Date</label>
              <input type="date" name="search_time" id="search_time" value="<?= htmlspecialchars($search_date); ?>">
          </div>
          <div class="form-group">
              <label for="destination">Destination</label>
              <select name="destination" id="destination">
                  <option value="">All Destinations</option>
                  <?php foreach ($destinations as $dest): ?>
                      <option value="<?= htmlspecialchars($dest); ?>" <?= $destination_filter == $dest ? 'selected' : ''; ?>>
                          <?= htmlspecialchars($dest); ?>
                      </option>
                  <?php endforeach; ?>
              </select>
          </div>
          <button type="submit" class="search-btn"><i class="fas fa-search"></i> Search</button>
      </form>
  </div>
  <div class="stats-summary">
    <span id="bus-count"><i class="fas fa-bus"></i> <?= $total_buses; ?> buses</span>
    <span id="seat-count"><i class="fas fa-chair"></i> <?= $total_seats; ?> seats</span>
    <span id="dest-count"><i class="fas fa-map-marker-alt"></i> <?= $total_dest; ?> destinations</span>
  </div>
  <div class="cards-area">
      <?php foreach ($schedules as $row):
      $bus_id = $row['bus_id'];
      $seat_query = $conn->query("SELECT COUNT(*) AS available_seats FROM seats WHERE bus_id='$bus_id' AND status='available'");
      $available = 0;
      if ($seat_query && $seat_query->num_rows > 0) {
          $available = $seat_query->fetch_assoc()['available_seats'];
      }
      $is_today = (date('Y-m-d', strtotime($row['timedeparture'])) === date('Y-m-d'));
      ?>
      <div class="bus-card">
          <div class="bus-card-header">
            <span class="station"><?= htmlspecialchars($row['destination']); ?></span>
            <span class="route-indicator"><i class="fas fa-route"></i> MMBC</span>
          </div>
          <div class="time-section">
              <span class="time-label">Departs:</span> <?= date("h:i A", strtotime($row['timedeparture'])); ?>
          </div>
          <div class="bus-number">
            <i class="fas fa-bus"></i> <?= htmlspecialchars($row['bus_number']); ?>
          </div>
          <div class="seats-available">
              <i class="fas fa-chair"></i> <?= $available; ?> seats left
          </div>
          <div class="amenities">
              <span class="amenity"><i class="fas fa-snowflake"></i> AC</span>
              <span class="amenity"><i class="fas fa-wifi"></i> WiFi</span>
              <span class="amenity"><i class="fas fa-tv"></i> TV</span>
              <span class="amenity"><i class="fas fa-shield-alt"></i> GPS</span>
          </div>
          <div class="book-section">
            <?php if (!$is_today): ?>
                <a href="book.php?busno=<?= urlencode($row['bus_number']); ?>" class="book"><span class="text">Book Now</span></a>
            <?php else: ?>
                <button class="book" style="opacity:0.6;cursor:not-allowed;" disabled><span class="text">Booking Closed</span></button>
            <?php endif; ?>
          </div>
      </div>
      <?php endforeach; ?>
  </div>
</div>
<script>
const hamburger = document.getElementById('hamburger');
const dropdownMenu = document.getElementById('dropdownMenu');
hamburger.addEventListener('click', () => {
    hamburger.classList.toggle('active');
    dropdownMenu.style.display = dropdownMenu.style.display === 'flex' ? 'none' : 'flex';
});
window.addEventListener('resize', ()=>{
    if(window.innerWidth>1) { dropdownMenu.style.display = 'none'; hamburger.classList.remove('active'); }
});
if(document.querySelector('[data-animate="neon"]')) {
    setInterval(()=>{
        document.querySelector('[data-animate="neon"]').style.textShadow =
            "0 0 8px #8beefd,0 0 20px #53e3b8,0 0 0px #1877ff";
    }, 1500);
    setInterval(()=>{
        document.querySelector('[data-animate="neon"]').style.textShadow =
            "0 0 2px #1877ff,0 0 18px #53e3b8";
    }, 3500);
}

const canvas = document.getElementById('busParticles');
const ctx = canvas.getContext('2d');
function resizeCanvas() {
  canvas.width = window.innerWidth;
  canvas.height = 155;
}
resizeCanvas();
window.addEventListener('resize',resizeCanvas);

let particles = [];
for(let i=0;i<22;i++){
  particles.push({
    x: Math.random()*canvas.width,
    y: Math.random()*canvas.height,
    r: Math.random()*5+1.6,
    dx: Math.random()*1.2+0.5,
    dy: Math.random()*1.1+0.2,
    c: ["#8beefd","#53e3b8","#6e6df9"][Math.floor(Math.random()*3)]
  });
}

const busIcons = [
  { x:-60, y:38, speed:1.7, angle:0 },
  { x:-180, y:98, speed:2.0, angle:0 }
];

function drawBusIcon(x, y, angle) {
  ctx.save();
  ctx.translate(x, y);
  ctx.rotate(angle);
  ctx.fillStyle = "#1877ff";
  ctx.fillRect(-16,-8,36,18); 
  ctx.fillStyle = "#8beefd";
  ctx.fillRect(-13,-4,18,8); 
  ctx.beginPath();
  ctx.arc(-8,8,5,0,2*Math.PI);
  ctx.arc(17,8,5,0,2*Math.PI);
  ctx.fillStyle="#323374";
  ctx.fill();
  ctx.beginPath();
  ctx.arc(18,-7,2.4,0,2*Math.PI);
  ctx.arc(18,7,2.4,0,2*Math.PI);
  ctx.fillStyle = Math.floor(Date.now()/500)%2==0 ? "#f6ff00" : "#fff5";
  ctx.globalAlpha = 0.68;
  ctx.fill();
  ctx.globalAlpha = 1;
  ctx.restore();
}

function animateBusIcons() {
  for (let bus of busIcons) {
    bus.x += bus.speed;
    if (bus.x > canvas.width+38) bus.x = -44;
    bus.angle = Math.sin(bus.x/120) * 0.12;
    drawBusIcon(bus.x, bus.y, bus.angle);
  }
}

function enhancedAnimateParticles() {
  ctx.clearRect(0,0,canvas.width,canvas.height);

  for(let i=0; i<canvas.width; i+=72){
    ctx.beginPath();
    ctx.rect(i+(Date.now()/17)%72, 143,20,7);
    ctx.fillStyle = "#fff";
    ctx.globalAlpha = 0.32;
    ctx.fill();
    ctx.globalAlpha = 1;
  }

  animateBusIcons();

  for(let p of particles){
    ctx.beginPath();
    ctx.arc(p.x,p.y,p.r,0,2*Math.PI);
    ctx.fillStyle = p.c;
    ctx.globalAlpha = 0.88;
    ctx.fill();
    p.x += p.dx; p.y += p.dy;
    if(p.x>canvas.width) p.x=0;
    if(p.y>canvas.height) p.y=0;
  }
  ctx.globalAlpha=1;
  requestAnimationFrame(enhancedAnimateParticles);
}
enhancedAnimateParticles();

function animateStatCount(id, finalCount) {
  let span=document.getElementById(id);
  let i=0,val=Number(finalCount);
  let interval=setInterval(()=>{
    if(i<val) { span.innerHTML=span.innerHTML.replace(/\d+/,++i);}
    else { span.innerHTML=span.innerHTML.replace(/\d+/,val)+''; clearInterval(interval);}
  },31);
}
animateStatCount('bus-count', <?= $total_buses; ?>);
animateStatCount('seat-count', <?= $total_seats; ?>);
animateStatCount('dest-count', <?= $total_dest; ?>);

document.querySelectorAll('.book').forEach(btn=>{
  btn.addEventListener('click',function(e){
    btn.classList.remove('ripple');
    void btn.offsetWidth;
    btn.classList.add('ripple');
    setTimeout(()=>btn.classList.remove('ripple'),600)
  });
});
</script>
</body>
</html>
