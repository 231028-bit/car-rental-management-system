<?php
require_once '../includes/functions.php';

checkStaff();

$vehicleId = (int) ($_POST['vehicle_id'] ?? 0);

$stmt = $pdo->prepare('SELECT vehicle_id FROM vehicles WHERE vehicle_id = ?');
$stmt->execute([$vehicleId]);
if (!$stmt->fetch()) {
    sendResponse(false, 'Vehicle not found.');
}

// A vehicle with reservations is kept so the reservation history stays correct.
$stmt = $pdo->prepare('SELECT reservation_id FROM reservations WHERE vehicle_id = ?');
$stmt->execute([$vehicleId]);
if ($stmt->fetch()) {
    sendResponse(false, 'This vehicle has reservations and cannot be deleted. Set its status to Unavailable instead.');
}

$stmt = $pdo->prepare('DELETE FROM vehicles WHERE vehicle_id = ?');
$stmt->execute([$vehicleId]);

sendResponse(true, 'Vehicle deleted successfully.');
