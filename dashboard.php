<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}
if (($_SESSION['user_role'] ?? 'user') !== 'admin') {
    header('Location: book-room.php'); exit;
}
require_once 'config/db.php';

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$page_title = 'Dashboard';
$total_rooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$available_rooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn();
$active_tenants = $pdo->query("SELECT COUNT(*) FROM tenants WHERE status='active'")->fetchColumn();

include 'includes/header.php';
?>
<h2 style="margin-bottom:20px;">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>

<div class="cards">
    <div class="card">
        <div class="number"><?php echo $total_rooms; ?></div>
        <div>Total Rooms</div>
    </div>
    <div class="card">
        <div class="number"><?php echo $available_rooms; ?></div>
        <div>Available Rooms</div>
    </div>
    <div class="card">
        <div class="number"><?php echo $active_tenants; ?></div>
        <div>Active Tenants</div>
    </div>
</div>

<div class="cards" style="grid-template-columns:repeat(2,1fr); margin-bottom:24px;">
    <div class="stack-card">
        <h3>🌤 Weather — Karachi</h3>
        <div id="weather">Loading weather...</div>
    </div>
    <div class="stack-card">
        <h3>🏠 Hostel Insights</h3>
        <div id="hostelInsights">Loading hostel insights...</div>
    </div>
</div>

<script>
fetch('api/weather.php')
  .then(r => r.json())
  .then(d => {
    document.getElementById('weather').innerHTML =
      '<img src="https://openweathermap.org/img/wn/' + d.weather[0].icon + '.png">' +
      ' <strong>' + Math.round(d.main.temp) + '°C</strong> — ' + d.weather[0].description;
  })
  .catch(() => {
    document.getElementById('weather').textContent = 'Weather data unavailable.';
  });

fetch('api/hostel-insights.php')
    .then(r => r.json())
    .then(d => {
        document.getElementById('hostelInsights').innerHTML =
            '<div class="stack-list">' +
            '<div class="stack-item"><strong>Occupancy:</strong> ' + d.occupancyRate + '%</div>' +
            '<div class="stack-item"><strong>Available:</strong> ' + d.availableRooms + ' rooms</div>' +
            '<div class="stack-item">' + d.message + '</div>' +
            '</div>';
    })
    .catch(() => {
        document.getElementById('hostelInsights').textContent = 'Hostel insights unavailable.';
    });
</script>

<?php include 'includes/footer.php'; ?>
