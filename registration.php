<?php
session_start();

if (isset($_SESSION['user_id'])) {
    $redirect = ($_SESSION['user_role'] ?? 'user') === 'admin' ? 'dashboard.php' : 'book-room.php';
    header('Location: ' . $redirect); exit;
}

require_once 'config/db.php';

$hideNav = true;
$page_title = 'Register';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $phone === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $stmt->execute([$email]);

        if ($stmt->fetchColumn() > 0) {
            $error = 'That email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$name, $email, $phone, $hash, 'user']);

            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = 'user';

            header('Location: book-room.php?registered=1'); exit;
        }
    }
}

include 'includes/header.php';
?>

<div class="public-shell">
    <div class="auth-grid">
        <div class="auth-hero">
            <span class="badge" style="background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.18);">Normal user registration</span>
            <h1>Create your account and unlock room booking.</h1>
            <p>Register as a normal user, then choose an available room and confirm your stay. Admin access stays separate.</p>
            <div class="hero-stats">
                <div class="hero-stat"><strong>1</strong><span>Create account</span></div>
                <div class="hero-stat"><strong>2</strong><span>Pick a room</span></div>
                <div class="hero-stat"><strong>3</strong><span>Confirm booking</span></div>
            </div>
            <div class="auth-links">
                <a href="login.php" class="btn btn-primary">Admin Login</a>
                <a href="book-room.php" class="btn btn-primary" style="background:var(--accent);">Book Room</a>
            </div>
        </div>

        <div class="auth-card">
            <h2>Register</h2>
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;background:var(--success);">Create Account</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>