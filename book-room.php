<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: registration.php'); exit;
}

if (($_SESSION['user_role'] ?? 'user') === 'admin') {
    header('Location: dashboard.php'); exit;
}

require_once 'config/db.php';

$hideNav = true;
$page_title = 'Book Room';
$success = '';
$error = '';

$userStmt = $pdo->prepare('SELECT id, name, phone, email FROM users WHERE id = ?');
$userStmt->execute([$_SESSION['user_id']]);
$user = $userStmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: registration.php'); exit;
}

$activeBookingStmt = $pdo->prepare(
    'SELECT t.*, r.room_no, r.type, r.rent
     FROM tenants t
     LEFT JOIN rooms r ON t.room_id = r.id
     WHERE t.user_id = ? AND t.status = "active"
     ORDER BY t.id DESC
     LIMIT 1'
);
$activeBookingStmt->execute([$user['id']]);
$activeBooking = $activeBookingStmt->fetch();

$availableRooms = $pdo->query('SELECT * FROM rooms WHERE status = "available" ORDER BY room_no')->fetchAll();
$selectedRoomId = (int)($_GET['room_id'] ?? ($_POST['room_id'] ?? 0));

$selectedRoom = null;
if ($selectedRoomId) {
    $selectedRoomStmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ? AND status = "available"');
    $selectedRoomStmt->execute([$selectedRoomId]);
    $selectedRoom = $selectedRoomStmt->fetch();
}

if (isset($_GET['registered'])) {
    $success = 'Account created successfully. Choose a room below to continue.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $roomId = (int)($_POST['room_id'] ?? 0);
    $checkIn = $_POST['check_in'] ?? '';
    $cnic = trim($_POST['cnic'] ?? '');

    if ($activeBooking) {
        $error = 'You already have an active room booking.';
    } elseif ($roomId <= 0) {
        $error = 'Please select a room.';
    } elseif ($checkIn === '') {
        $error = 'Please choose a check-in date.';
    } else {
        $roomStmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ? AND status = "available"');
        $roomStmt->execute([$roomId]);
        $room = $roomStmt->fetch();

        if (!$room) {
            $error = 'That room is no longer available.';
        } else {
            try {
                $pdo->beginTransaction();

                $insertStmt = $pdo->prepare('INSERT INTO tenants (name, phone, cnic, room_id, user_id, check_in, status) VALUES (?, ?, ?, ?, ?, ?, "active")');
                $insertStmt->execute([
                    $user['name'],
                    $user['phone'],
                    $cnic !== '' ? $cnic : null,
                    $room['id'],
                    $user['id'],
                    $checkIn,
                ]);

                $updateStmt = $pdo->prepare('UPDATE rooms SET status = "occupied" WHERE id = ? AND status = "available"');
                $updateStmt->execute([$room['id']]);

                if ($updateStmt->rowCount() === 0) {
                    throw new RuntimeException('Room became unavailable during booking.');
                }

                $pdo->commit();
                header('Location: book-room.php?success=1'); exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Could not complete your booking. Please try again.';
            }
        }
    }
}

if (isset($_GET['success'])) {
    $success = 'Your room has been booked successfully.';
}

$userBookingStmt = $pdo->prepare(
    'SELECT t.check_in, t.booked_at, r.room_no, r.type, r.rent
     FROM tenants t
     INNER JOIN rooms r ON r.id = t.room_id
     WHERE t.user_id = ? AND t.status = "active"
     ORDER BY t.id DESC
     LIMIT 1'
);
$userBookingStmt->execute([$user['id']]);
$currentBooking = $userBookingStmt->fetch();

include 'includes/header.php';
?>

<div class="public-shell">
    <div class="auth-grid">
        <div class="auth-hero">
            <span class="badge" style="background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.18);">Room booking</span>
            <h1>Book an available room in a few quick steps.</h1>
            <p>Pick a room, choose your check-in date, and we will reserve it against your registered account.</p>
            <div class="hero-stats">
                <div class="hero-stat"><strong><?php echo count($availableRooms); ?></strong><span>Rooms available now</span></div>
                <div class="hero-stat"><strong><?php echo htmlspecialchars($user['name']); ?></strong><span>Logged in user</span></div>
                <div class="hero-stat"><strong>1</strong><span>Active booking limit</span></div>
            </div>
            <div class="auth-links">
                <a href="registration.php" class="btn btn-primary">Register new user</a>
                <a href="logout.php" class="btn btn-primary">Logout</a>
            </div>
        </div>

        <div class="auth-card">
            <h2>Your booking</h2>
            <?php if ($success): ?><div class="notice notice-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="notice notice-warning"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <?php if ($currentBooking): ?>
                <div class="booking-summary">
                    <h3>Current active room</h3>
                    <div class="summary-row"><span>Room</span><strong><?php echo htmlspecialchars($currentBooking['room_no']); ?></strong></div>
                    <div class="summary-row"><span>Type</span><strong><?php echo ucfirst(htmlspecialchars($currentBooking['type'])); ?></strong></div>
                    <div class="summary-row"><span>Rent</span><strong>Rs. <?php echo number_format($currentBooking['rent'], 2); ?></strong></div>
                    <div class="summary-row"><span>Check-in</span><strong><?php echo htmlspecialchars($currentBooking['check_in']); ?></strong></div>
                </div>
                <div class="notice notice-info">You already have an active booking. Contact admin if you need to change rooms.</div>
            <?php else: ?>
                <form method="POST" id="booking-form">
                    <div class="form-group">
                        <label>Room</label>
                        <select name="room_id" required>
                            <option value="">Choose an available room</option>
                            <?php foreach ($availableRooms as $room): ?>
                                <option value="<?php echo (int)$room['id']; ?>" <?php echo $selectedRoomId === (int)$room['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($room['room_no']); ?> - <?php echo ucfirst(htmlspecialchars($room['type'])); ?> - Rs. <?php echo number_format($room['rent'], 2); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Check-in Date</label>
                        <input type="date" name="check_in" required value="<?php echo htmlspecialchars($_POST['check_in'] ?? date('Y-m-d')); ?>">
                    </div>
                    <div class="form-group">
                        <label>CNIC (optional)</label>
                        <input type="text" name="cnic" value="<?php echo htmlspecialchars($_POST['cnic'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;background:var(--success);">Confirm Booking</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div style="margin-top:24px;">
        <div class="page-header">
            <h2 style="margin:0;">Available rooms</h2>
        </div>
        <?php if (empty($availableRooms)): ?>
            <div class="empty-state">No rooms are currently available.</div>
        <?php else: ?>
            <div class="room-grid">
                <?php foreach ($availableRooms as $room): ?>
                    <div class="room-card">
                        <h4>Room <?php echo htmlspecialchars($room['room_no']); ?></h4>
                        <div class="room-meta">
                            Type: <?php echo ucfirst(htmlspecialchars($room['type'])); ?><br>
                            Rent: Rs. <?php echo number_format($room['rent'], 2); ?><br>
                            Status: Available
                        </div>
                        <div class="room-actions">
                            <a href="book-room.php?room_id=<?php echo (int)$room['id']; ?>#booking-form" class="btn btn-sm btn-primary">Select Room</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>