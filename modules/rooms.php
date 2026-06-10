<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php'); exit;
}
if (($_SESSION['user_role'] ?? 'user') !== 'admin') {
    header('Location: ../book-room.php'); exit;
}
require_once '../config/db.php';

$baseUrl = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
$page_title = 'Rooms';
$success = '';
$error = '';

$filters = [
    'q' => trim($_GET['q'] ?? ''),
    'type' => trim($_GET['type'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
];

$query = "SELECT * FROM rooms WHERE 1=1";
$params = [];

if ($filters['q'] !== '') {
    $query .= " AND (room_no LIKE ? OR type LIKE ? OR status LIKE ?)";
    $search = '%' . $filters['q'] . '%';
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if ($filters['type'] !== '') {
    $query .= " AND type = ?";
    $params[] = $filters['type'];
}

if ($filters['status'] !== '') {
    $query .= " AND status = ?";
    $params[] = $filters['status'];
}

$query .= " ORDER BY room_no";

// Handle add room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $stmt = $pdo->prepare("INSERT INTO rooms (room_no, type, rent) VALUES (?, ?, ?)");
    try {
        $stmt->execute([$_POST['room_no'], $_POST['type'], $_POST['rent']]);
        $success = "Room added successfully!";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Room number already exists.";
        } else {
            $error = "Database error.";
        }
    }
}

// Handle edit room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $stmt = $pdo->prepare("UPDATE rooms SET room_no=?, type=?, rent=? WHERE id=?");
    $stmt->execute([$_POST['room_no'], $_POST['type'], $_POST['rent'], $_POST['id']]);
    $success = "Room updated successfully!";
}

// Handle delete room
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT status FROM rooms WHERE id=?");
    $stmt->execute([$id]);
    $status = $stmt->fetchColumn();
    if ($status === 'available') {
        $pdo->prepare("DELETE FROM rooms WHERE id=?")->execute([$id]);
        $success = "Room deleted successfully!";
    } else {
        $error = "Cannot delete an occupied room.";
    }
}

// Set edit room from GET
$edit_room = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id=?");
    $stmt->execute([$edit_id]);
    $edit_room = $stmt->fetch();
}

$roomTypes = $pdo->query("SELECT DISTINCT type FROM rooms ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
$roomsStmt = $pdo->prepare($query);
$roomsStmt->execute($params);
$rooms = $roomsStmt->fetchAll();

$currentQuery = array_filter($filters, static function ($value) {
    return $value !== '';
});

$roomSummary = [
    'total' => count($rooms),
    'available' => 0,
    'occupied' => 0,
];

foreach ($rooms as $room) {
    if ($room['status'] === 'available') {
        $roomSummary['available']++;
    }
    if ($room['status'] === 'occupied') {
        $roomSummary['occupied']++;
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <h2>🚪 Room Management</h2>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="summary-strip">
    <div class="summary-chip">Showing <?php echo (int)$roomSummary['total']; ?> rooms</div>
    <div class="summary-chip">Available: <?php echo (int)$roomSummary['available']; ?></div>
    <div class="summary-chip">Occupied: <?php echo (int)$roomSummary['occupied']; ?></div>
</div>

<div class="filter-bar">
    <form method="GET" class="filter-grid">
        <div class="form-group" style="margin-bottom:0;">
            <label>Search</label>
            <input type="search" id="roomSearch" name="q" placeholder="Room no, type, or status" value="<?php echo htmlspecialchars($filters['q']); ?>">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Type</label>
            <select name="type">
                <option value="">All Types</option>
                <?php foreach ($roomTypes as $roomType): ?>
                <option value="<?php echo htmlspecialchars($roomType); ?>" <?php echo $filters['type'] === $roomType ? 'selected' : ''; ?>><?php echo ucfirst(htmlspecialchars($roomType)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label>Status</label>
            <select name="status">
                <option value="">All Status</option>
                <option value="available" <?php echo $filters['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                <option value="occupied" <?php echo $filters['status'] === 'occupied' ? 'selected' : ''; ?>>Occupied</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="rooms.php" class="btn btn-sm btn-danger">Clear</a>
        </div>
    </form>
</div>

<div class="form-box" style="margin-bottom:24px;">
    <h3><?php echo (isset($edit_room) && $edit_room['id']) ? 'Edit Room' : 'Add New Room'; ?></h3>
    <form method="POST">
        <input type="hidden" name="action" value="<?php echo (isset($edit_room) && $edit_room['id']) ? 'edit' : 'add'; ?>">
        <?php if (isset($edit_room) && $edit_room['id']): ?>
        <input type="hidden" name="id" value="<?php echo (int)$edit_room['id']; ?>">
        <?php endif; ?>
        <div class="form-group">
            <label>Room No</label>
            <input type="text" name="room_no" required value="<?php echo isset($edit_room) ? htmlspecialchars($edit_room['room_no']) : ''; ?>">
        </div>
        <div class="form-group">
            <label>Type</label>
            <select name="type" required>
                <option value="single" <?php echo isset($edit_room) && $edit_room['type'] === 'single' ? 'selected' : ''; ?>>Single</option>
                <option value="double" <?php echo isset($edit_room) && $edit_room['type'] === 'double' ? 'selected' : ''; ?>>Double</option>
                <option value="triple" <?php echo isset($edit_room) && $edit_room['type'] === 'triple' ? 'selected' : ''; ?>>Triple</option>
            </select>
        </div>
        <div class="form-group">
            <label>Rent</label>
            <input type="number" step="0.01" name="rent" required value="<?php echo isset($edit_room) ? htmlspecialchars($edit_room['rent']) : ''; ?>">
        </div>
        <button type="submit" class="btn btn-primary"><?php echo (isset($edit_room) && $edit_room['id']) ? 'Update' : 'Add'; ?> Room</button>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>Room No</th>
            <th>Type</th>
            <th>Rent</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rooms)): ?>
        <tr>
            <td colspan="5">
                <div class="empty-state">No rooms match the current filters.</div>
            </td>
        </tr>
        <?php endif; ?>
        <?php foreach ($rooms as $room): ?>
        <tr data-room-row>
            <td><?php echo htmlspecialchars($room['room_no']); ?></td>
            <td><?php echo ucfirst(htmlspecialchars($room['type'])); ?></td>
            <td>Rs. <?php echo number_format($room['rent'], 2); ?></td>
            <td>
                <span class="badge badge-<?php echo $room['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $room['status'])); ?></span>
            </td>
            <td>
                <div class="table-actions">
                    <a href="?<?php echo http_build_query(array_merge($currentQuery, ['edit' => (int)$room['id']])); ?>" class="btn btn-sm btn-primary">Edit</a>
                    <?php if ($room['status'] === 'available'): ?>
                    <a href="?<?php echo http_build_query(array_merge($currentQuery, ['delete' => (int)$room['id']])); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this room?')">Delete</a>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (isset($edit_room) && $edit_room['id']): ?>
<script>
document.querySelector('.form-box').scrollIntoView({ behavior: 'smooth' });
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
