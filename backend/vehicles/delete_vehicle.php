<?php
use Models\Vehicle;

require_once '../includes/functions.php';
// A vehicle with reservations is kept so the reservation history stays correct.

checkStaff();
$vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
$vehicle = Vehicle::find($vehicleId);
if (!$vehicle) {
    sendResponse(false, 'Vehicle not found.');
}
if ($vehicle->reservations()->exists()) {
    sendResponse(false, 'This vehicle has reservations and cannot be deleted. Set its status to Unavailable instead.');
}
$vehicle->delete();
sendResponse(true, 'Vehicle deleted successfully.');
