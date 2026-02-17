<?php
session_start();
include "db.php";

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>MMBC Live GPS Tracker</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');

  body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    color: #fff;
    background: radial-gradient(circle at 20% 20%, #004e92, #001f3f);
    overflow: hidden;
  }

  .particles {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: transparent;
    z-index: -1;
    overflow: hidden;
  }

  .particle {
    position: absolute;
    background: rgba(0, 136, 255, 0.7);
    border-radius: 50%;
    animation: float 10s infinite ease-in-out;
  }

  @keyframes float {
    0% { transform: translateY(0) scale(1); opacity: 1; }
    50% { transform: translateY(-100px) scale(1.5); opacity: 0.5; }
    100% { transform: translateY(0) scale(1); opacity: 1; }
  }

  header {
    text-align: center;
    padding: 15px;
    font-size: 1.8em;
    font-weight: 600;
    letter-spacing: 1px;
    color: #fff;
    background: linear-gradient(90deg, #0078ff, #00bfff);
    box-shadow: 0 4px 15px rgba(0,0,0,0.4);
  }

  .container {
    display: flex;
    height: calc(100vh - 70px);
  }

  #sidebar {
    width: 380px;
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(12px);
    padding: 20px;
    overflow-y: auto;
    box-shadow: 4px 0 20px rgba(0,0,0,0.3);
  }

  #map {
    flex: 1;
    height: 100%;
    border-left: 2px solid rgba(255,255,255,0.1);
  }

  .back-btn {
    background: linear-gradient(90deg, #ff4757, #ff6b81);
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    margin-bottom: 20px;
    transition: 0.3s;
  }

  .back-btn:hover { transform: scale(1.05); }

  .search-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
  }

  .search-bar input {
    flex: 1;
    padding: 10px;
    border-radius: 10px;
    border: none;
    outline: none;
    font-size: 14px;
  }

  .search-bar button {
    background: linear-gradient(90deg, #00bfff, #0078ff);
    border: none;
    padding: 10px 15px;
    border-radius: 10px;
    cursor: pointer;
    color: #fff;
    font-weight: 600;
    transition: 0.3s;
  }

  .search-bar button:hover {
    transform: scale(1.05);
    background: linear-gradient(90deg, #0099ff, #00ccff);
  }

  .bus-card {
    background: rgba(255,255,255,0.1);
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 15px;
    transition: all 0.3s ease;
    cursor: pointer;
  }

  .bus-card:hover {
    background: rgba(0,136,255,0.2);
    transform: translateY(-3px);
  }

  .bus-card h4 {
    margin: 0 0 5px;
    color: #00bfff;
  }

  .bus-info {
    font-size: 14px;
    line-height: 1.5;
  }

  .distance-box {
    background: rgba(0,136,255,0.15);
    padding: 12px;
    border-radius: 10px;
    margin-top: 15px;
    text-align: center;
    font-size: 15px;
    font-weight: 500;
  }

  .eta {
    margin-top: 5px;
    font-size: 14px;
    color: #ffda79;
    font-weight: 600;
  }

  .glow {
    text-shadow: 0 0 8px #00bfff, 0 0 20px #0078ff;
  }
</style>
</head>
<body>
<header>🚌 <span class="glow">MMBC Live GPS Tracker</span></header>

<div class="particles" id="particles"></div>

<div class="container">
  <div id="sidebar">
    <button class="back-btn" onclick="window.location.href='main.php'">← Back</button>
    <div class="search-bar">
      <input type="text" id="searchInput" placeholder="Search Bus Number or Destination...">
      <button onclick="searchBus()">Search</button>
    </div>
    <div id="busList"></div>
    <div id="distanceBox" class="distance-box" style="display:none;"></div>
  </div>
  <div id="map"></div>
</div>

<script>
  const particles = document.getElementById("particles");
  for (let i = 0; i < 25; i++) {
    const p = document.createElement("div");
    p.className = "particle";
    p.style.width = p.style.height = `${Math.random() * 10 + 5}px`;
    p.style.left = `${Math.random() * 100}%`;
    p.style.top = `${Math.random() * 100}%`;
    p.style.animationDuration = `${Math.random() * 8 + 5}s`;
    particles.appendChild(p);
  }

  const map = L.map('map').setView([14.5995, 120.9842], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
  }).addTo(map);

  let busMarkers = {};
  let allBuses = [];
  let selectedBus = null;
  let userMarker = null;

  async function updateBusLocations() {
    const res = await fetch('get_bus_locations.php');
    const buses = await res.json();
    allBuses = buses;

    if (selectedBus) {
      let bus = buses.find(b => b.bus_id === selectedBus.bus_id);
      if (bus) {
        moveBus(bus);
        showDistance(bus);
      }
    }
  }

  function moveBus(bus) {
    const latLng = [parseFloat(bus.latitude), parseFloat(bus.longitude)];
    if (busMarkers[bus.bus_id]) {
      animateBus(busMarkers[bus.bus_id], latLng);
    } else {
      const icon = L.icon({
        iconUrl: 'backgrounds/search.png',
        iconSize: [40, 40]
      });
      const marker = L.marker(latLng, { icon })
        .addTo(map)
        .bindPopup(`<b>${bus.bus_number}</b><br>Destination: ${bus.destination}<br>Status: ${bus.status}`);
      busMarkers[bus.bus_id] = marker;
    }
  }

  function animateBus(marker, newLatLng) {
    const currentLatLng = marker.getLatLng();
    const frames = 60;
    let count = 0;
    const deltaLat = (newLatLng[0] - currentLatLng.lat) / frames;
    const deltaLng = (newLatLng[1] - currentLatLng.lng) / frames;
    const interval = setInterval(() => {
      count++;
      marker.setLatLng([
        currentLatLng.lat + deltaLat * count,
        currentLatLng.lng + deltaLng * count
      ]);
      if (count === frames) clearInterval(interval);
    }, 100);
  }

  function searchBus() {
    const query = document.getElementById('searchInput').value.toLowerCase();
    const busList = document.getElementById('busList');
    busList.innerHTML = '';

    const filtered = allBuses.filter(b =>
      b.bus_number.toLowerCase().includes(query) ||
      b.destination.toLowerCase().includes(query)
    );

    const seenBusIds = new Set(); 
    filtered.forEach(bus => {
      if (seenBusIds.has(bus.bus_id)) return;
      seenBusIds.add(bus.bus_id);

      const div = document.createElement('div');
      div.className = 'bus-card';
      div.innerHTML = `
        <h4>${bus.bus_number}</h4>
        <div class="bus-info">
          Destination: ${bus.destination}<br>
          Driver: ${bus.driver_name}<br>
          Status: ${bus.status}
        </div>
      `;
      div.onclick = () => {
        selectedBus = bus;
        Object.values(busMarkers).forEach(m => map.removeLayer(m));
        busMarkers = {};
        moveBus(bus);
        map.setView([bus.latitude, bus.longitude], 14);
        showDistance(bus);
      };
      busList.appendChild(div);
    });
  }

  function showDistance(bus) {
    const distanceBox = document.getElementById('distanceBox');
    const dist = haversine(bus.latitude, bus.longitude, bus.destination_lat, bus.destination_lng);
    const etaMinutes = (dist / (bus.speed > 0 ? bus.speed : 30)) * 60;

    distanceBox.style.display = 'block';
    distanceBox.innerHTML = `
      🧭 Distance to <b>${bus.destination}</b>: ${dist.toFixed(2)} km
      <div class='eta'>⏱️ ETA: ${etaMinutes.toFixed(1)} minutes</div>
    `;
  }

  function haversine(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2)**2 +
      Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) *
      Math.sin(dLon/2)**2;
    return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
  }

  function trackUser() {
    if (navigator.geolocation) {
      navigator.geolocation.watchPosition(pos => {
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        if (!userMarker) {
          const userIcon = L.icon({
            iconUrl: 'backgrounds/locator.png',
            iconSize: [30, 30]
          });
          userMarker = L.marker([lat, lng], { icon: userIcon })
            .addTo(map)
            .bindPopup("📍 You are here!")
            .openPopup();
        } else {
          userMarker.setLatLng([lat, lng]);
        }
      }, () => {}, { enableHighAccuracy: true });
    }
  }

  trackUser();
  updateBusLocations();
  setInterval(updateBusLocations, 5000);
</script>
</body>
</html>
