<?php
session_start();

if (isset($_SESSION['user_id'])) {
    $redirect = ($_SESSION['user_role'] ?? 'admin') === 'admin' ? 'dashboard.php' : 'book-room.php';
    header('Location: ' . $redirect); exit;
}

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/db.php';

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'] ?? 'admin';
        $redirect = $_SESSION['user_role'] === 'admin' ? 'dashboard.php' : 'book-room.php';
        header('Location: ' . $redirect); exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Hostel Management</title>
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/style.css">
    <style>
        .login-box { max-width:400px;margin:40px auto;padding:40px;background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.1); }
        .form-group { margin-bottom:16px; }
        label { display:block;font-weight:600;margin-bottom:5px;font-size:.9rem; }
        input { width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:.95rem; }
        .btn { width:100%;padding:10px;border:none;border-radius:6px;cursor:pointer;font-size:1rem;font-weight:600;background:var(--primary);color:#fff; }
        .btn:hover { opacity:.9; }
        .alert-error { background:#fee2e2;color:#991b1b;padding:10px 14px;border-radius:7px;margin-bottom:16px;font-size:.9rem; }
    </style>
</head>
<body>
<div class="login-box">
    <h2 style="text-align:center;">🏨 Hostel Login</h2>
    <?php if ($error): ?><div class="alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required autofocus>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn">Login</button>
    </form>
    <div style="margin-top:14px;text-align:center;">
        <a href="registration.php">New user? Register here</a>
    </div>
</div>
</body>
</html>
