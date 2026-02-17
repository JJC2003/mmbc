<?php
session_start();
include "db.php"; 
$id = $_SESSION['id'] ?? null;
if (!$id) {
    header("Location: login.php");
    exit();
}
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($first_name, $last_name);
$stmt->fetch();
$stmt->close();
$name = trim($first_name . ' ' . $last_name);
$busno = $_GET['busno'] ?? '';
if (empty($busno)) {
    $res = $conn->query("SELECT bus_number FROM bus LIMIT 1");
    if ($res && $row = $res->fetch_assoc()) {
        $busno = $row['bus_number'];
    }
}
$stmt = $conn->prepare("SELECT bus_id FROM bus WHERE bus_number=?");
$stmt->bind_param("s", $busno);
$stmt->execute();
$stmt->bind_result($bus_id);
$stmt->fetch();
$stmt->close();
$occupiedSeats = [];
if ($bus_id) {
    $stmt = $conn->prepare("SELECT seat_number FROM seats WHERE bus_id=? AND status='occupied'");
    $stmt->bind_param("i", $bus_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $occupiedSeats[] = intval($row['seat_number']);
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Book Your MMBC BUS Seat</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;900&display=swap" rel="stylesheet">
<style>
body {
  margin: 0;
  min-height: 100vh;
  font-family: 'Montserrat', 'Segoe UI', Arial, sans-serif;
  background: #eaf3fa;
  color: #22304e;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow-x: hidden;
}
.bus-book-container {
  background: #fff;
  box-shadow: 0 6px 24px #0764ff14;
  border-radius: 18px;
  max-width: 630px;
  width: 99vw;
  padding: 29px 10px 22px 10px;
  position: relative;
  z-index: 10;
}
.header-title {
  font-family: 'Montserrat', Arial, sans-serif;
  color: #1877ff;
  font-weight: 900;
  font-size: 2rem;
  letter-spacing: 1.1px;
  text-align: center;
  margin-bottom: 13px;
}
.bus-book-container .legend {
  display: flex;
  gap: 16px;
  margin-bottom: 15px;
  font-size: 1rem;
  font-weight: 600;
  color: #1877ff;
  justify-content: center;
}
.legend div { display: flex; align-items: center; gap: 4px; }
.legend span { width: 17px; height: 17px; border-radius: 5px; border: 1.5px solid #76e7b8; }
.available { background: skyblue;}
.occupied { background: red !important; color: #fff;}
.selected { background: green !important; color: #fff;}
.bus-book-container .layout {
  border: 1.2px solid #cbeaff;
  border-radius: 11px;
  padding: 9px 14px 13px 14px;
  background: #f7fcfe;
  margin: 0 auto 11px auto;
  display: flex;
  justify-content: center;
}
.seats { display: flex; flex-direction: row; gap: 14px; align-items: flex-start; }
.row { display: grid; grid-template-rows: repeat(13 , 38px); gap: 7px; justify-items: center; }
.aisle { width: 32px; height: 32px; background: transparent; }
.seat {
  background: skyblue;
  width: 32px; height: 32px;
  border: 1px solid #76e7b8;
  border-radius: 7px;
  cursor: pointer;
  text-align: center;
  line-height: 32px;
  font-size: 12px;
  font-family: inherit;
  font-weight: 700;
  color: #1877ff;
  margin-bottom: 2px;
  transition: background .19s, color .14s;
}
.seat.selected {
  background: green !important;
  color: #fff !important;
}
.seat.occupied {
  background: red !important;
  color: #fff !important;
  border: 1px solid #d9d9db;
  cursor: not-allowed;
}
.driver {
  width: 32px;
  height: 36px;
  background: #1877ff;
  color: #fff;
  text-align: center;
  line-height: 36px;
  border-radius: 7px;
  font-size: 14px;
  font-weight: 700;
  border: 1.2px solid #76e7b8;
}
.bus-book-buttons {
  margin-top: 20px;
  display: flex;
  gap: 20px;
  justify-content: center;
}
.bus-book-btn {
  font-size: 1rem;
  font-weight: 700;
  padding: 11px 23px;
  border-radius: 7px;
  border: none;
  box-shadow: 0 2px 16px #76e7b818;
  background: #1877ff;
  color: #fff;
  cursor: pointer;
  transition: background .18s, transform .13s;
}
.bus-book-btn:hover {
  background: #54bfff;
  color: #1d2d3b;
  transform: scale(1.04);
}
.bus-book-btn:active {
  outline: none;
  transform: scale(.98);
}
.bus-book-btn span { position: relative; }
.bus-bg-lanes {
  position: fixed;
  left: 0;
  top: 0;
  width: 100vw;
  height: 100vh;
  pointer-events: none;
  z-index: 1;
}
@media (max-width: 900px) {
  .bus-book-container {padding:7vw;}
  .bus-book-buttons { gap: 10px;}
  .header-title { font-size: 1.2rem; }
  .bus-bg-lanes { height: 100vh; }
}
</style>
</head>
<body>
<div class="bus-bg-lanes"> 
  <svg viewBox="0 0 1400 900" width="100%" height="100%" style="position:absolute;top:0;left:0;z-index:1;">
    <rect x="80" y="0" width="65" height="900" rx="16" fill="#838383"/>
    <?php for($i = 0; $i < 9; $i++): ?>
      <rect x="107" y="<?= $i*100+18 ?>" width="8" height="42" fill="#fff" rx="3"/>
    <?php endfor; ?>
    <?php $crosswalkY = 420; ?>
    <?php for($i = 0; $i < 7; $i++): ?>
      <rect x="<?=82 + 10*$i?>" y="<?= $crosswalkY ?>" width="7" height="44" fill="#fff" rx="2"/>
    <?php endfor; ?>
    <rect x="1255" y="0" width="65" height="900" rx="16" fill="#838383"/>
    <?php for($i = 0; $i < 9; $i++): ?>
      <rect x="1281" y="<?= $i*100+46 ?>" width="8" height="42" fill="#fff" rx="3"/>
    <?php endfor; ?>
    <?php for($i = 0; $i < 7; $i++): ?>
      <rect x="<?=1257 + 10*$i?>" y="<?= $crosswalkY ?>" width="7" height="44" fill="#fff" rx="2"/>
    <?php endfor; ?>
    <g id="traffic-light-up">
      <rect x="99" y="<?= $crosswalkY-80 ?>" width="12" height="36" rx="4" fill="#222"/>
      <circle id="up-red" cx="105" cy="<?= $crosswalkY-68 ?>" r="5" fill="#bbb"/>
      <circle id="up-orange" cx="105" cy="<?= $crosswalkY-54 ?>" r="5" fill="#bbb"/>
      <circle id="up-green" cx="105" cy="<?= $crosswalkY-40 ?>" r="5" fill="#bbb"/>
    </g>
    <g id="traffic-light-down">
      <rect x="1269" y="<?= $crosswalkY-80 ?>" width="12" height="36" rx="4" fill="#222"/>
      <circle id="down-red" cx="1275" cy="<?= $crosswalkY-68 ?>" r="5" fill="#bbb"/>
      <circle id="down-orange" cx="1275" cy="<?= $crosswalkY-54 ?>" r="5" fill="#bbb"/>
      <circle id="down-green" cx="1275" cy="<?= $crosswalkY-40 ?>" r="5" fill="#bbb"/>
    </g>
    <g id="animated-buses-up"></g>
    <g id="animated-buses-down"></g>
    <g id="animated-pedestrians-up"></g>
    <g id="animated-pedestrians-down"></g>
  </svg>
</div>
<div class="bus-book-container">
  <div class="header-title">
    Choose Your Seat: <?= htmlspecialchars($busno) ?>
  </div>
  <div class="legend">
    <div><span class="driver"></span> Driver</div>
    <div><span class="available"></span> Available</div>
    <div><span class="occupied"></span> Occupied</div>
    <div><span class="selected"></span> Selected</div>
  </div>
  <div class="layout">
    <div class="seats" id="seats"></div>
  </div>
  <div class="bus-book-buttons">
    <button id="backBtn" class="bus-book-btn"><span><i class="fa fa-arrow-left"></i> Back</span></button>
    <button id="proceedBtn" class="bus-book-btn"><span>Proceed to Payment <i class="fa fa-credit-card"></i></span></button>
  </div>
</div>
<script>
const seatsContainer = document.getElementById("seats");
let selectedSeats = [];
const busno = "<?= $busno ?>";
const layout = [
  ["driver",1,3,5,7,9,11,13,15,17,19,21,45],
  [null,2,4,6,8,10,12,14,16,18,20,22,46],
  [null,null,null,null,null,null,null,null,null,null,null,null,47],
  [null,23,25,27,29,31,33,35,37,39,41,43,48],
  [null,24,26,28,30,32,34,36,38,40,42,44,49]
];
layout.forEach(rowSeats => {
  const row = document.createElement("div");
  row.classList.add("row");
  rowSeats.forEach(num => {
    if (num === null) {
      const empty = document.createElement("div");
      empty.classList.add("aisle");
      row.appendChild(empty);
    } else if (num === "driver") {
      const driver = document.createElement("div");
      driver.classList.add("driver");
      driver.textContent = "D";
      row.appendChild(driver);
    } else {
      const seat = document.createElement("div");
      seat.classList.add("seat");
      seat.textContent = num;
      seat.addEventListener("click", () => {
        if (seat.classList.contains("occupied")) return;
        seat.classList.toggle("selected");
        const idx = selectedSeats.indexOf(num);
        if (idx > -1) selectedSeats.splice(idx, 1);
        else selectedSeats.push(num);
      });
      row.appendChild(seat);
    }
  });
  seatsContainer.appendChild(row);
});
async function fetchOccupiedSeats() {
  try {
    const res = await fetch(`get_occupied_seats.php?busno=${busno}`);
    const occupiedSeats = await res.json();
    document.querySelectorAll(".seat").forEach(seat => {
      const num = parseInt(seat.textContent);
      if (occupiedSeats.includes(num)) {
        seat.classList.add("occupied");
        seat.classList.remove("selected");
      } else {
        seat.classList.remove("occupied");
      }
    });
  } catch (e) {
    console.error("Failed to load occupied seats", e);
  }
}
fetchOccupiedSeats();
setInterval(fetchOccupiedSeats, 3000);
document.getElementById("backBtn").addEventListener("click", () => {
  window.location.href = "main.php";
});
document.getElementById("proceedBtn").addEventListener("click", () => {
  if (selectedSeats.length === 0) {
    alert("Please select at least one seat first.");
    return;
  }
  window.location.href = `payment.php?busno=${busno}&seatno=${encodeURIComponent(selectedSeats.join(','))}`;
});

document.addEventListener('DOMContentLoaded', () => {
  const busesUpGroup = document.getElementById('animated-buses-up');
  const busesDownGroup = document.getElementById('animated-buses-down');
  const pedUpGroup = document.getElementById('animated-pedestrians-up');
  const pedDownGroup = document.getElementById('animated-pedestrians-down');
  const crosswalkY = 420;
  const stopYUp = crosswalkY-22, stopYDown = crosswalkY+37;
  const upRed = document.getElementById('up-red');
  const upGreen = document.getElementById('up-green');
  const upOrange = document.getElementById('up-orange');
  const downRed = document.getElementById('down-red');
  const downGreen = document.getElementById('down-green');
  const downOrange = document.getElementById('down-orange');
  const laneXUp = 80, laneXDown = 1255;
  const upBusColors = [
    { body: "#E91E63", window: "#fff", wheel: "#333", busno: "U1" },
    { body: "#3ED09A", window: "#fff", wheel: "#222", busno: "U2" },
    { body: "#54bfff", window: "#fff", wheel: "#1d2d3b", busno: "U3" }
  ];
  const downBusColors = [
    { body: "#FF9800", window: "#fff", wheel: "#444", busno: "D1" },
    { body: "#6C63FF", window: "#fff", wheel: "#444", busno: "D2" },
    { body: "#eab456", window: "#fff", wheel: "#1d2d3b", busno: "D3" }
  ];
  function busSVG(x, y, color, busno, dir=1) {
    let group = '';
    if(dir === 1){ 
      group = `
      <g>
        <ellipse cx="${x+16}" cy="${y+41}" rx="4" ry="2" fill="${color.wheel}" />
        <ellipse cx="${x+31}" cy="${y+41}" rx="4" ry="2" fill="${color.wheel}" />
        <rect x="${x+9}" y="${y}" width="22" height="37" rx="7" fill="${color.body}" stroke="#333" stroke-width="2"/>
        <rect x="${x+12}" y="${y+7}" width="16" height="8" rx="2" fill="${color.window}" stroke="#eee" stroke-width="1"/>
        <rect x="${x+12}" y="${y+17}" width="16" height="6" rx="1.5" fill="${color.window}" stroke="#eee" stroke-width="1"/>
        <ellipse cx="${x+15}" cy="${y+3.5}" rx="1.3" ry="0.8" fill="#ffe574" />
        <ellipse cx="${x+31}" cy="${y+3.5}" rx="1.3" ry="0.8" fill="#ffe574" />
        <rect x="${x+15}" y="${y+28}" width="11" height="5" rx="1" fill="#fff"/>
        <text x="${x+20.5}" y="${y+32.5}" font-size="6" fill="#1c1c1c" font-family="Montserrat" text-anchor="middle" font-weight="bold">${busno}</text>
      </g>`;
    }else{ 
      group = `
      <g>
        <ellipse cx="${x+16}" cy="${y-3}" rx="4" ry="2" fill="${color.wheel}" />
        <ellipse cx="${x+31}" cy="${y-3}" rx="4" ry="2" fill="${color.wheel}" />
        <rect x="${x+9}" y="${y-37}" width="22" height="37" rx="7" fill="${color.body}" stroke="#333" stroke-width="2"/>
        <rect x="${x+12}" y="${y-15}" width="16" height="8" rx="2" fill="${color.window}" stroke="#eee" stroke-width="1"/>
        <rect x="${x+12}" y="${y-23}" width="16" height="6" rx="1.5" fill="${color.window}" stroke="#eee" stroke-width="1"/>
        <ellipse cx="${x+15}" cy="${y-33}" rx="1.3" ry="0.8" fill="#ffe574" />
        <ellipse cx="${x+31}" cy="${y-33}" rx="1.3" ry="0.8" fill="#ffe574" />
        <rect x="${x+15}" y="${y-37}" width="11" height="5" rx="1" fill="#fff"/>
        <text x="${x+20.5}" y="${y-33.5}" font-size="6" fill="#1c1c1c" font-family="Montserrat" text-anchor="middle" font-weight="bold">${busno}</text>
      </g>`;
    }
    return group;
  }
  let upBuses = [
    {y:880, color:upBusColors[0], busno:"U1", speed:-2.0},
    {y:670, color:upBusColors[1], busno:"U2", speed:-2.2},
    {y:120, color:upBusColors[2], busno:"U3", speed:-1.8}
  ];
  let downBuses = [
    {y:60, color:downBusColors[0], busno:"D1", speed:1.8},
    {y:400, color:downBusColors[1], busno:"D2", speed:2.1},
    {y:800, color:downBusColors[2], busno:"D3", speed:1.9}
  ];
  function pedSVG(x, y, color, headColor) {
    return `
      <g>
        <ellipse cx="${x}" cy="${y-2}" rx="5" ry="7" fill="${color}"/>
        <circle cx="${x}" cy="${y-11}" r="6" fill="${headColor}"/>
      </g>
    `;
  }
  let pedUp = [
    {x:80,y:crosswalkY+35,dx:1.7,waiting:true,color:"#6C63FF",head:"#ffe574"},
    {x:80,y:crosswalkY+41,dx:1.4,waiting:true,color:"#eab456",head:"#ffe574"}
  ];
  let pedDown = [
    {x:1310,y:crosswalkY+37,dx:-1.8,waiting:true,color:"#39da62",head:"#ffe574"},
    {x:1310,y:crosswalkY+46,dx:-1.6,waiting:true,color:"#49aea8",head:"#ffe574"}
  ];
  let t = 0;
  function animate() {
    t++;
    let upPhase = Math.floor((t%420)/140);
    let downPhase = Math.floor(((t+120)%420)/140);
    upRed.setAttribute('fill', upPhase===2?'#fe5e5e':"#bbb");
    upOrange.setAttribute('fill', upPhase===1?'#ffbc36':"#bbb");
    upGreen.setAttribute('fill', upPhase===0?'#2ee66a':"#bbb");
    downRed.setAttribute('fill', downPhase===2?'#fe5e5e':"#bbb");
    downOrange.setAttribute('fill', downPhase===1?'#ffbc36':"#bbb");
    downGreen.setAttribute('fill', downPhase===0?'#2ee66a':"#bbb");
    for(let i=0; i<upBuses.length;i++){
      let bus = upBuses[i];
      if(bus.y <= stopYUp && bus.y >= stopYUp-22 && upPhase===2){
      } else if(bus.y <= stopYUp+16 && bus.y > stopYUp-28 && upPhase===1){
        bus.y += -0.7; 
      } else bus.y += bus.speed;
      if(bus.y<-40) bus.y=900;
    }
    busesUpGroup.innerHTML = upBuses.map(bus=>busSVG(laneXUp, bus.y, bus, bus.busno, 1)).join('');
    for(let i=0; i<downBuses.length;i++){
      let bus = downBuses[i];
      if(bus.y+37 >= stopYDown && bus.y+37 <= stopYDown+16 && downPhase===2){
      } else if(bus.y+37 >= stopYDown-12 && bus.y+37 < stopYDown+18 && downPhase===1){
        bus.y += 0.7; 
      } else bus.y += bus.speed;
      if(bus.y>910) bus.y=60;
    }
    busesDownGroup.innerHTML = downBuses.map(bus=>busSVG(laneXDown, bus.y+37, bus, bus.busno, -1)).join('');
    let foundRedUp = upPhase===2, anyCrossingUp = false;
    for(let i=0;i<pedUp.length;i++){
      let p = pedUp[i];
      if(p.waiting && foundRedUp && !anyCrossingUp){
        p.waiting=false; anyCrossingUp=true;
      }
      if(!p.waiting){
        p.x += p.dx;
        if(p.x>150){
          p.x=80; p.waiting=true; p.y = crosswalkY+35+Math.random()*12;
        }
        anyCrossingUp=true;
      }
    }
    pedUpGroup.innerHTML = pedUp.map(p=>!p.waiting?pedSVG(p.x,p.y,p.color,p.head):"").join('');
    let foundRedDown = downPhase===2, anyCrossingDown = false;
    for(let i=0;i<pedDown.length;i++){
      let p = pedDown[i];
      if(p.waiting && foundRedDown && !anyCrossingDown){
        p.waiting=false; anyCrossingDown=true;
      }
      if(!p.waiting){
        p.x += p.dx;
        if(p.x<1260){
          p.x=1310; p.waiting=true; p.y = crosswalkY+37+Math.random()*12;
        }
        anyCrossingDown=true;
      }
    }
    pedDownGroup.innerHTML = pedDown.map(p=>!p.waiting?pedSVG(p.x,p.y,p.color,p.head):"").join('');
    requestAnimationFrame(animate);
  }
  animate();
});
</script>
</body>
</html>
