<?php
require_once '../includes/functions.php';
require_once __DIR__ . '/VehiclePrototype.php';
// Return a draft only. The existing create_vehicle.php saves it after validation.

checkStaff();
$vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE vehicle_id = ?');
$stmt->execute([$vehicleId]);
$vehicle = $stmt->fetch();
if (!$vehicle) {
    sendResponse(false, 'Vehicle not found');
}

// from VehiclePrototype.php
$prototype = new VehiclePrototype($vehicle);
$copy = $prototype->duplicate();
sendResponse(true, 'Vehicle draft copied', ['vehicle' => $copy]);
