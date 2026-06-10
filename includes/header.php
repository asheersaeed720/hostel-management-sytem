<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' : ''; ?>Hostel Management</title>
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">
</head>
<body>
<?php if (!isset($hideNav)): ?>
<div class="wrapper">
    <nav class="sidebar">
        <h3 style="color:#fff;margin-bottom:20px;">🏨 Hostel Admin</h3>
        <a href="<?php echo $baseUrl; ?>/dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
        <a href="<?php echo $baseUrl; ?>/modules/rooms.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'rooms.php' ? 'active' : ''; ?>">Rooms</a>
        <a href="<?php echo $baseUrl; ?>/modules/tenants.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'tenants.php' ? 'active' : ''; ?>">Tenants</a>
        <a href="<?php echo $baseUrl; ?>/logout.php" style="margin-top:20px;color:#faa;">Logout</a>
    </nav>
    <div class="main">
<?php endif; ?>
