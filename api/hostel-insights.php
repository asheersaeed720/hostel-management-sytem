<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$totalRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$availableRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn();
$occupiedRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status='occupied'")->fetchColumn();
$activeTenants = (int)$pdo->query("SELECT COUNT(*) FROM tenants WHERE status='active'")->fetchColumn();

$occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100) : 0;

$suggestions = [
    'Occupancy is healthy. Keep one room type open for walk-in tenants.',
    'Available stock is low. Consider promoting a room upgrade offer.',
    'You have spare rooms. Good time to allocate pending tenants.',
    'Balanced capacity. Review maintenance for vacant rooms.'
];

$messageIndex = $totalRooms > 0 ? min(3, (int)floor($occupancyRate / 25)) : 3;

echo json_encode([
    'status' => 'ok',
    'source' => 'local-dummy',
    'totalRooms' => $totalRooms,
    'availableRooms' => $availableRooms,
    'occupiedRooms' => $occupiedRooms,
    'activeTenants' => $activeTenants,
    'occupancyRate' => $occupancyRate,
    'message' => $suggestions[$messageIndex],
    'updatedAt' => date('Y-m-d H:i:s'),
]);