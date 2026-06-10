<?php
require_once 'config/db.php';

$total_rooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$available_rooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn();
$active_tenants = $pdo->query("SELECT COUNT(*) FROM tenants WHERE status='active'")->fetchColumn();
$rooms = $pdo->query("SELECT * FROM rooms ORDER BY room_no")->fetchAll();
$tenants = $pdo->query("SELECT t.*, r.room_no FROM tenants t LEFT JOIN rooms r ON t.room_id = r.id WHERE t.status='active' ORDER BY t.check_in DESC LIMIT 5")->fetchAll();

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel Management System</title>
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">
    <style>
        .hero { background: linear-gradient(135deg, var(--primary) 0%, #2a6faa 100%); color:#fff; padding:60px 40px; text-align:center; border-radius:12px; margin-bottom:28px; }
        .hero h1 { font-size:2rem; margin-bottom:12px; }
        .hero p { font-size:1.1rem; opacity:.85; margin-bottom:24px; }
        .hero .btn { font-size:1rem; padding:12px 32px; }
        .section-title { font-size:1.3rem; font-weight:700; color:var(--primary); margin-bottom:16px; padding-bottom:8px; border-bottom:2px solid var(--primary); }
        .info-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:28px; }
        .info-card { background:var(--white); border-radius:10px; padding:24px; text-align:center; box-shadow:0 2px 8px rgba(0,0,0,.07); }
        .info-card .num { font-size:2rem; font-weight:700; color:var(--primary); }
        .info-card .label { color:#666; font-size:.9rem; margin-top:4px; }
        .weather-box { background:var(--white); border-radius:10px; padding:24px; box-shadow:0 2px 8px rgba(0,0,0,.07); max-width:400px; }
        .footer-note { text-align:center; color:#888; font-size:.8rem; padding:30px 0 10px; }
        @media(max-width:768px) { .info-grid, .cards { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<div class="main" style="max-width:960px; margin:0 auto;">

    <div class="hero">
        <h1>🏨 Hostel Management System</h1>
        <p>University OEL — Manage rooms, tenants &amp; more</p>
        <a href="<?php echo $baseUrl; ?>/login.php" class="btn btn-primary" style="background:var(--accent);">Admin Login →</a>
    </div>

    <div style="margin-bottom:28px;">
        <div class="section-title">🌤 Weather — Karachi</div>
        <div id="weather" style="font-size:1.2rem;">Loading...</div>
    </div>

    <div class="info-grid">
        <div class="info-card">
            <div class="num"><?php echo $total_rooms; ?></div>
            <div class="label">Total Rooms</div>
        </div>
        <div class="info-card">
            <div class="num" style="color:var(--success);"><?php echo $available_rooms; ?></div>
            <div class="label">Available Rooms</div>
        </div>
        <div class="info-card">
            <div class="num" style="color:var(--accent);"><?php echo $active_tenants; ?></div>
            <div class="label">Active Tenants</div>
        </div>
    </div>

    <?php if (!empty($rooms)): ?>
    <div style="margin-bottom:28px;">
        <div class="section-title">🚪 All Rooms</div>
        <table>
            <thead>
                <tr><th>Room No</th><th>Type</th><th>Rent</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                <tr>
                    <td><?php echo htmlspecialchars($room['room_no']); ?></td>
                    <td><?php echo ucfirst(htmlspecialchars($room['type'])); ?></td>
                    <td>Rs. <?php echo number_format($room['rent'], 2); ?></td>
                    <td><span class="badge badge-<?php echo $room['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $room['status'])); ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($tenants)): ?>
    <div style="margin-bottom:28px;">
        <div class="section-title">👤 Active Tenants</div>
        <table>
            <thead>
                <tr><th>Name</th><th>Phone</th><th>Room</th><th>Check-in</th></tr>
            </thead>
            <tbody>
                <?php foreach ($tenants as $tenant): ?>
                <tr>
                    <td><?php echo htmlspecialchars($tenant['name']); ?></td>
                    <td><?php echo htmlspecialchars($tenant['phone']); ?></td>
                    <td><?php echo $tenant['room_no'] ? htmlspecialchars($tenant['room_no']) : '—'; ?></td>
                    <td><?php echo htmlspecialchars($tenant['check_in']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="footer-note">
        © <?php echo date('Y'); ?> Hostel Management System — University OEL
    </div>

</div>

<script>
fetch('<?php echo $baseUrl; ?>/api/weather.php')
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
</body>
</html>
