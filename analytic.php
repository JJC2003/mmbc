<?php
session_start();
include "db.php";

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];
$pieLabels = [];
$pieData = [];

$sqlMonth = "
    SELECT DATE_FORMAT(transaction_date, '%M') AS month_name, COUNT(*) AS total_bookings
    FROM transactions
    WHERE user_id = ? 
      AND LOWER(payment_status) IN ('completed', 'paid', 'success', 'done')
    GROUP BY MONTH(transaction_date)
    ORDER BY MONTH(transaction_date)
";
$stmtMonth = $conn->prepare($sqlMonth);
$stmtMonth->bind_param("i", $user_id);
$stmtMonth->execute();
$resultMonth = $stmtMonth->get_result();
while ($row = $resultMonth->fetch_assoc()) {
    $pieLabels[] = $row['month_name'];
    $pieData[] = (int)$row['total_bookings'];
}
if (empty($pieLabels)) { 
    $pieLabels = ['No Data']; 
    $pieData = [1]; 
}

$barLabels = [];
$barData = [];

$sqlDay = "
    SELECT DATE_FORMAT(transaction_date, '%d %b') AS day_label, COUNT(*) AS total
    FROM transactions
    WHERE user_id = ? 
      AND MONTH(transaction_date) = MONTH(CURRENT_DATE())
      AND YEAR(transaction_date) = YEAR(CURRENT_DATE())
      AND LOWER(payment_status) IN ('completed', 'paid', 'success', 'done')
    GROUP BY DATE(transaction_date)
    ORDER BY DATE(transaction_date)
";
$stmtDay = $conn->prepare($sqlDay);
$stmtDay->bind_param("i", $user_id);
$stmtDay->execute();
$resultDay = $stmtDay->get_result();
while ($row = $resultDay->fetch_assoc()) {
    $barLabels[] = $row['day_label'];
    $barData[] = (int)$row['total'];
}
if (empty($barLabels)) { 
    $barLabels = ['No Data']; 
    $barData = [1]; 
}

$sqlSummary = "
    SELECT 
        COUNT(*) AS total_bookings,
        COALESCE(SUM(amount), 0) AS total_amount,
        (SELECT payment_method FROM transactions 
         WHERE user_id = ? 
           AND LOWER(payment_status) IN ('completed', 'paid', 'success', 'done')
         GROUP BY payment_method 
         ORDER BY COUNT(*) DESC LIMIT 1) AS top_method
    FROM transactions
    WHERE user_id = ? 
      AND LOWER(payment_status) IN ('completed', 'paid', 'success', 'done')
";
$stmtSummary = $conn->prepare($sqlSummary);
$stmtSummary->bind_param("ii", $user_id, $user_id);
$stmtSummary->execute();
$resultSummary = $stmtSummary->get_result();
$summary = $resultSummary->fetch_assoc();
$totalBookings = $summary['total_bookings'] ?? 0;
$totalAmount = number_format($summary['total_amount'] ?? 0, 2);
$topMethod = $summary['top_method'] ?? 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Dashboard - MMBC</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
  <style>
    body {
      font-family: 'Roboto', 'Montserrat', Arial, sans-serif;
      background: linear-gradient(120deg, #eaf6ff 0%, #e0e5ff 100%);
      color: #24346e;
      margin: 0;
      min-height: 100vh;
      overflow-x: hidden;
      position: relative;
    }
    #busBg {
      position:fixed; top:0; left:0; width:100vw; height:100vh;
      z-index:0; pointer-events:none;
    }
    nav {
      background: linear-gradient(90deg, #1c4980 0%, #3ea6ff 120%);
      color: #fff;
      text-align: center;
      padding: 38px 0 32px 0;
      position: relative;
      box-shadow: 0 4px 24px rgba(32,50,84,0.14);
      z-index: 2;
      border-bottom-left-radius: 24px;
      border-bottom-right-radius: 24px;
    }

    nav a {
      position: absolute;
      left: 20px;
      top: 38px;
      color: #dde5fc;
      font-size: 2rem;
      text-decoration: none;
      z-index: 3;
      transition: color 0.2s;
    }
    nav a:hover { color: #fff; }
    nav h2 {
      font-family: 'Montserrat', Arial, sans-serif;
      font-size: 2.2rem;
      font-weight: 700;
      letter-spacing: 2px;
      text-shadow: 0 2px 16px #4263b180;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin: 0;
    }
    nav h2 i {
      color: #ffe66c;
      font-size: 2rem;
      filter: drop-shadow(0 0 3px #1c4980);
    }
    .main-content {
      padding-top: 40px;
      max-width: 1200px;
      margin: 0 auto;
      position: relative;
      z-index: 1;
    }
    .summary-section {
      display: flex;
      justify-content: space-around;
      flex-wrap: wrap;
      gap: 20px;
      margin-top: 30px;
    }
    .summary-card {
      backdrop-filter: blur(8px);
      background: rgba(255, 255, 255, 0.68);
      border-radius: 17px;
      box-shadow: 0 6px 32px rgba(10,179,255,0.09);
      padding: 25px 21px;
      color: #253161;
      font-size: 1.07rem;
      text-align: center;
      border: 1.5px solid #b8d2ff33;
      transition: transform 0.2s, box-shadow 0.2s;
      flex: 1 1 250px;
    }
    .summary-card:hover {
      box-shadow: 0 9px 40px #3ea6ff60;
      transform: translateY(-3px);
    }
    .summary-card h3 {
      color: #1c4980;
      font-weight: 700;
      font-family: 'Montserrat', Arial, sans-serif;
      margin-bottom: 8px;
    }
    .summary-card p {
      font-size: 1.5rem;
      font-weight: bold;
      margin: 0;
      color: #193060;
    }
    .charts {
      display: flex;
      justify-content: space-around;
      flex-wrap: wrap;
      gap: 38px;
      margin-top: 38px;
      align-items: flex-start;
    }
    .chart-card {
      display: flex;
      flex-direction: column;
      align-items: center;
      background: rgba(255,255,255,0.65);
      border-radius: 20px;
      box-shadow: 0 6px 22px #4263b138;
      border: 1.2px solid #e3eafcaa;
      backdrop-filter: blur(9px);
      padding: 24px 0;
      min-width: 269px;
      max-width: 440px;
      flex: 1 1 320px;
      text-align: center;
      justify-content: center;
      transition: box-shadow 0.2s;
    }
    .chart-card:hover {
      box-shadow: 0 9px 38px #3ea6ff50;
    }
    .chart-title {
      color: #3583e1;
      font-weight: 700;
      font-size: 1.1rem;
      margin-bottom: 15px;
      text-shadow: 0 1px 6px #2d3c731a;
      font-family: 'Montserrat', Arial, sans-serif;
    }
    .piechart {
    width: 100%;
    max-width: 360px;
    height: 280px;
    position: relative;
    display: flex;           
    align-items: center;     
    justify-content: center; 
    margin: 0 auto;         
    }
    .barchart { width: 100%; max-width: 360px; height: 280px; position: relative; }
    @media (max-width: 900px) {
      .charts { flex-direction: column; gap: 24px; }
      .summary-section { flex-direction: column; align-items: center; }
    }
    @media (max-width: 500px) {
      nav h2 { font-size: 1.1rem;}
      .main-content { padding-top: 20px;}
      .chart-card { padding: 7px 2px; min-width: 120px;}
      .piechart, .barchart { max-width: 95vw; height: 140px;}
      nav a { font-size: 1.07rem; padding: 6px 7px;}
    }
  </style>
</head>
<body>
  <canvas id="busBg"></canvas>

  <nav>
    <a href="main.php" title="Back to Home"><i class="fas fa-circle-left"></i></a>
    <h2><i class="fas fa-bus"></i> My Dashboard</h2>
  </nav>

  <div class="main-content">
    <div class="summary-section">
      <div class="summary-card">
        <h3>Total Bookings</h3>
        <p><?php echo $totalBookings; ?></p>
      </div>
      <div class="summary-card">
        <h3>Total Amount Spent</h3>
        <p>₱<?php echo $totalAmount; ?></p>
      </div>
      <div class="summary-card">
        <h3>Most Used Payment Method</h3>
        <p><?php echo htmlspecialchars(ucfirst($topMethod)); ?></p>
      </div>
    </div>

    <div class="charts">
      <div class="chart-card">
        <div class="chart-title"><i class="fas fa-chart-pie"></i> Bookings by Month</div>
        <div class="piechart">
          <canvas id="pieChart"></canvas>
        </div>
      </div>
      <div class="chart-card">
        <div class="chart-title"><i class="fas fa-chart-bar"></i> Bookings by Day</div>
        <div class="barchart">
          <canvas id="barChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  <script>
  const busCanvas = document.getElementById('busBg');
  const busCtx = busCanvas.getContext('2d');
  function resizeBusCanvas() {
      busCanvas.width = window.innerWidth;
      busCanvas.height = window.innerHeight;
  }
  resizeBusCanvas();
  window.addEventListener('resize', resizeBusCanvas);

  let busAnim = [
      {x:-70, y:98, speed:2.1, t:0},
      {x:-220, y:185, speed:1.7, t:120},
      {x:-500, y:52, speed:1.8, t:60}
  ];
  function drawRoad(ctx, W, H) {
      ctx.save();
      ctx.strokeStyle = "#b9dfff";
      ctx.lineWidth = 9;
      ctx.setLineDash([42,40]);
      ctx.beginPath();
      ctx.moveTo(0, H*0.17);
      ctx.lineTo(W, H*0.17+16*Math.sin(Date.now()/1800));
      ctx.moveTo(0, H*0.26);
      ctx.lineTo(W, H*0.26-10*Math.sin(Date.now()/1750));
      ctx.stroke();
      ctx.setLineDash([]);
      ctx.restore();
  }
  function drawWheels(ctx, x, y) {
      ctx.beginPath();
      ctx.arc(x, y, 7.3, 0, Math.PI*2);
      ctx.fillStyle="#323374";
      ctx.fill();
      ctx.beginPath();
      ctx.arc(x, y, 3.7+2*Math.abs(Math.sin(Date.now()/720)), 0, Math.PI*2);
      ctx.fillStyle="#8beefd";
      ctx.fill();
  }
  function drawHeadlights(ctx, x, y, flicker) {
      ctx.save();
      ctx.globalAlpha=0.21+0.3*Math.abs(Math.cos(Date.now()/290+flicker));
      ctx.beginPath();
      ctx.ellipse(x+38, y-7.5, 17, 7, 0, 0, Math.PI*2);
      ctx.fillStyle="#ffffb5";
      ctx.fill();
      ctx.beginPath();
      ctx.ellipse(x+38, y+7.5, 17, 7, 0, 0, Math.PI*2);
      ctx.fillStyle="#ffffb5";
      ctx.fill();
      ctx.globalAlpha=1;
      ctx.restore();
  }
  function drawBusSimple(ctx, x, y, t, idx) {
      ctx.save();
      ctx.translate(x,y);
      ctx.rotate(0.03*Math.sin(t/53+idx));
      ctx.globalAlpha = .095;
      ctx.beginPath();
      ctx.ellipse(13,18,38,7,0,0,Math.PI*2);
      ctx.fillStyle="#1877ff";
      ctx.fill();
      ctx.globalAlpha = 1;
      ctx.fillStyle="#1877ff";
      ctx.fillRect(-11,-14,51,27);
      ctx.fillStyle="#eafffa";
      ctx.fillRect(7,-11,19,17);
      drawWheels(ctx,-6,14);
      drawWheels(ctx,30,14);
      drawHeadlights(ctx,16,0,idx*8+t/140);
      ctx.restore();
  }
  let bubbles = Array.from({length:11}).map((_,i)=>({
      x: Math.random(), y: Math.random(), r: 14+16*Math.random(),
      dx: 0.09+0.15*Math.random(), dy: 0.03+0.04*Math.random(),
      c: ["#8beefd77","#53e3b877","#6e6df966"][i%3]
  }));
  function drawBubbles(ctx,W,H) {
      for(let b of bubbles) {
          ctx.beginPath();
          ctx.arc(b.x*W, b.y*H, b.r,0,Math.PI*2);
          ctx.fillStyle = b.c;
          ctx.globalAlpha=.4+.1*Math.sin(Date.now()/2200+b.x+b.y);
          ctx.fill();
          b.x+=b.dx/W; b.y+=b.dy/H;
          if(b.x>1) b.x=0;
          if(b.y>1) b.y=0;
      }
      ctx.globalAlpha=1;
  }
  function animBusBg() {
      let W=busCanvas.width,H=busCanvas.height;
      busCtx.clearRect(0,0,W,H);
      drawRoad(busCtx, W,H);
      drawBubbles(busCtx,W,H);
      for(let i=0;i<busAnim.length;i++){
          let b=busAnim[i];
          drawBusSimple(busCtx, b.x, b.y+Math.sin(Date.now()/500+i*8)*2, Date.now()/21+b.t,i);
          b.x += b.speed;
          if(b.x>W+60) { b.x = -100-(Math.random()*160);  b.y = 38+Math.random()*H*0.32; }
      }
      requestAnimationFrame(animBusBg);
  }
  animBusBg();

  const pieLabels = <?php echo json_encode($pieLabels); ?>;
  const pieData   = <?php echo json_encode($pieData); ?>;
  const barLabels = <?php echo json_encode($barLabels); ?>;
  const barData   = <?php echo json_encode($barData); ?>;

  new Chart(document.getElementById('pieChart'), {
    type: 'pie',
    data: {
      labels: pieLabels,
      datasets: [{
        data: pieData,
        backgroundColor: ['#3ea6ff','#ffa94d','#f9c74f','#43aa8b','#577590','#9d4edd','#92b2fdff']
      }]
    },
    options: {
      plugins: {
        legend: { display: true, position: 'bottom' },
        datalabels: {
          color: '#203254', font: { weight: 'bold', size: 12 },
          formatter: (value, ctx) => ctx.chart.data.labels[ctx.dataIndex]
        }
      }
    },
    plugins: [ChartDataLabels]
  });

  new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
      labels: barLabels,
      datasets: [{
        label: 'Bookings',
        data: barData,
        backgroundColor: ['#3ea6ff','#43aa8b','#577590','#9d4edd','#ffa94d','#ff6b6b'],
        borderRadius: 7
      }]
    },
    options: {
      indexAxis: 'y',
      plugins: { legend: { display: false } },
      scales: { x: { beginAtZero: true } }
    }
  });
  </script>
</body>
</html>
