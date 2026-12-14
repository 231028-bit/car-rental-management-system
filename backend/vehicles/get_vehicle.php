<?php
require_once '../includes/functions.php';
//Retrieves the information of one selected vehicle
$user = checkLogin();
$vehicleId = (int) ($_GET['vehicle_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM vehicles WHERE vehicle_id = ?');
$stmt->execute([$vehicleId]);
$vehicle = $stmt->fetch();
if (!$vehicle) {
    sendResponse(false, 'Vehicle not found.');
}
if ($user['role'] == 'Customer' && $vehicle['status'] != 'Available') {
    sendResponse(false, 'This vehicle is not available right now.');
}
sendResponse(true, 'Vehicle loaded.', ['vehicle' => $vehicle]);
