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
$page_title = 'Tenants';
$success = '';
$error = '';

$columnStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tenants' AND COLUMN_NAME = 'user_id'");
$columnStmt->execute();
$hasUserIdColumn = (int)$columnStmt->fetchColumn() > 0;

// Handle checkout
if (isset($_GET['checkout'])) {
    $id = (int)$_GET['checkout'];
    $tenant = $pdo->prepare("SELECT room_id FROM tenants WHERE id=?");
    $tenant->execute([$id]);
    $room_id = $tenant->fetchColumn();
    $pdo->prepare("UPDATE tenants SET status='checked_out' WHERE id=?")->execute([$id]);
    if ($room_id) {
        $pdo->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$room_id]);
    }
    header('Location: tenants.php?msg=checked_out'); exit;
}

// Handle add tenant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO tenants (name, phone, cnic, room_id, check_in) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['name'], $_POST['phone'], $_POST['cnic'], $_POST['room_id'] ?: null, $_POST['check_in']]);
        if ($_POST['room_id']) {
            $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=?")->execute([$_POST['room_id']]);
        }
        $pdo->commit();
        $success = "Tenant added successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Database error.";
    }
}

// Handle edit tenant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $old_room_id = $_POST['old_room_id'];
    $new_room_id = $_POST['room_id'] ?: null;

    $pdo->beginTransaction();
    try {
        // Free old room if changed
        if ($old_room_id && $old_room_id !== $new_room_id) {
            $count = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE room_id=? AND status='active' AND id!=?");
            $count->execute([$old_room_id, $_POST['id']]);
            if ($count->fetchColumn() == 0) {
                $pdo->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$old_room_id]);
            }
        }

        $stmt = $pdo->prepare("UPDATE tenants SET name=?, phone=?, cnic=?, room_id=?, check_in=? WHERE id=?");
        $stmt->execute([$_POST['name'], $_POST['phone'], $_POST['cnic'], $new_room_id, $_POST['check_in'], $_POST['id']]);

        // Mark new room occupied
        if ($new_room_id) {
            $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=?")->execute([$new_room_id]);
        }

        $pdo->commit();
        $success = "Tenant updated successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Database error.";
    }
}

// Check for URL message
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'checked_out') $success = "Tenant checked out successfully!";
    if ($_GET['msg'] === 'added') $success = "Tenant added successfully!";
}

// Determine view mode
$view_all = isset($_GET['view_all']);
$status_filter = $view_all ? '' : 'active';
$where = $status_filter ? "WHERE t.status = '$status_filter'" : "";

$tenantSelect = "SELECT t.*, r.room_no";
$tenantJoin = " FROM tenants t LEFT JOIN rooms r ON t.room_id = r.id";

if ($hasUserIdColumn) {
    $tenantSelect .= ", u.name AS user_name";
    $tenantJoin .= " LEFT JOIN users u ON t.user_id = u.id";
}

$tenants = $pdo->query($tenantSelect . $tenantJoin . " $where ORDER BY t.id DESC")->fetchAll();
$available_rooms = $pdo->query("SELECT * FROM rooms WHERE status='available' ORDER BY room_no")->fetchAll();

include '../includes/header.php';
?>

<div class="page-header">
    <h2>👤 Tenant Management</h2>
</div>

<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div style="margin-bottom:16px;">
    <?php if (!$view_all): ?>
        <a href="?view_all=1" class="btn btn-sm btn-primary">View All Tenants</a>
    <?php else: ?>
        <a href="." class="btn btn-sm btn-primary">View Active Only</a>
    <?php endif; ?>
</div>

<div class="form-box" style="margin-bottom:24px;">
    <h3>Add New Tenant</h3>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Name</label>
            <input type="text" name="name" required>
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" required>
        </div>
        <div class="form-group">
            <label>CNIC</label>
            <input type="text" name="cnic">
        </div>
        <div class="form-group">
            <label>Room</label>
            <select name="room_id">
                <option value="">-- Unassigned --</option>
                <?php foreach ($available_rooms as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>"><?php echo htmlspecialchars($r['room_no']); ?> (Rs. <?php echo number_format($r['rent'], 2); ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Check-in Date</label>
            <input type="date" name="check_in" required value="<?php echo date('Y-m-d'); ?>">
        </div>
        <button type="submit" class="btn btn-success">Add Tenant</button>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Booked By</th>
            <th>Phone</th>
            <th>CNIC</th>
            <th>Room</th>
            <th>Check-in</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($tenants as $tenant): ?>
        <tr>
            <td><?php echo htmlspecialchars($tenant['name']); ?></td>
            <td><?php echo !empty($tenant['user_name']) ? htmlspecialchars($tenant['user_name']) : '<em>Admin / Walk-in</em>'; ?></td>
            <td><?php echo htmlspecialchars($tenant['phone']); ?></td>
            <td><?php echo htmlspecialchars($tenant['cnic'] ?? '-'); ?></td>
            <td><?php echo $tenant['room_no'] ? htmlspecialchars($tenant['room_no']) : '<em>—</em>'; ?></td>
            <td><?php echo htmlspecialchars($tenant['check_in']); ?></td>
            <td>
                <span class="badge badge-<?php echo $tenant['status'] === 'active' ? 'active' : 'occupied'; ?>"><?php echo ucfirst(str_replace('_', ' ', $tenant['status'])); ?></span>
            </td>
            <td>
                <div class="table-actions">
                    <?php if ($tenant['status'] === 'active'): ?>
                    <a href="?checkout=<?php echo (int)$tenant['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Check out this tenant?')">Check-out</a>
                    <?php endif; ?>
                    <a href="#edit-<?php echo (int)$tenant['id']; ?>" class="btn btn-sm btn-primary" onclick="toggleEdit(<?php echo (int)$tenant['id']; ?>)">Edit</a>
                </div>
            </td>
        </tr>
        <?php if ($tenant['status'] === 'active'): ?>
        <tr id="edit-<?php echo (int)$tenant['id']; ?>" style="display:none;">
            <td colspan="8">
                <form method="POST" class="inline-edit-form">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo (int)$tenant['id']; ?>">
                    <input type="hidden" name="old_room_id" value="<?php echo (int)($tenant['room_id'] ?? ''); ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" required value="<?php echo htmlspecialchars($tenant['name']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone" required value="<?php echo htmlspecialchars($tenant['phone']); ?>">
                        </div>
                        <div class="form-group">
                            <label>CNIC</label>
                            <input type="text" name="cnic" value="<?php echo htmlspecialchars($tenant['cnic'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Room</label>
                            <select name="room_id">
                                <option value="">-- Unassigned --</option>
                                <?php foreach ($available_rooms as $r): ?>
                                <option value="<?php echo (int)$r['id']; ?>" <?php echo $tenant['room_id'] == $r['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['room_no']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Check-in</label>
                            <input type="date" name="check_in" required value="<?php echo htmlspecialchars($tenant['check_in']); ?>">
                        </div>
                        <div class="form-group form-actions">
                            <button type="submit" class="btn btn-success">Save</button>
                            <button type="button" class="btn btn-danger" onclick="toggleEdit(<?php echo (int)$tenant['id']; ?>)">Cancel</button>
                        </div>
                    </div>
                </form>
            </td>
        </tr>
        <?php endif; ?>
        <?php endforeach; ?>
    </tbody>
</table>

<?php include '../includes/footer.php'; ?>
