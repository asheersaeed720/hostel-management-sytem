<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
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

<div class="card" style="max-width:480px;margin-bottom:24px;">
    <h3 style="margin-bottom:12px;">🌤 Weather — Karachi</h3>
    <div id="weather">Loading weather...</div>
</div>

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
</script>

<?php include 'includes/footer.php'; ?>
