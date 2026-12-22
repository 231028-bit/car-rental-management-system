<?php
use Models\Vehicle;

require_once '../includes/functions.php';
//Retrieves the information of one selected vehicle
$user = checkLogin();
$vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
$vehicle = Vehicle::find($vehicleId);
if (!$vehicle) {
    sendResponse(false, 'Vehicle not found.');
}
if ($user['role'] == 'Customer' && $vehicle->status != 'Available') {
    sendResponse(false, 'This vehicle is not available right now.');
}
sendResponse(true, 'Vehicle loaded.', ['vehicle' => $vehicle]);
