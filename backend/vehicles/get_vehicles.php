<?php
use Models\Vehicle;

require_once '../includes/functions.php';
//Retrieves vehicles according to the authenticated user's role

$user = checkLogin();
$query = Vehicle::orderBy('vehicle_id');
if ($user['role'] == 'Customer') {
    $query->where('status', 'Available');
}
$vehicles = $query->get();
sendResponse(true, 'Vehicles loaded.', ['vehicles' => $vehicles]);
