<?php
use Models\Vehicle;

require_once '../includes/functions.php';
require_once __DIR__ . '/VehiclePrototype.php';
// Return a draft only. The existing create_vehicle.php saves it after validation.

checkStaff();
$vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
$vehicle = Vehicle::find($vehicleId);
if (!$vehicle) {
    sendResponse(false, 'Vehicle not found');
}

// The prototype expects an array of vehicle fields.
$prototype = new VehiclePrototype($vehicle->toArray());
$copy = $prototype->duplicate();
sendResponse(true, 'Vehicle draft copied', ['vehicle' => $copy]);
