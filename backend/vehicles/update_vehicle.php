<?php
require_once '../includes/functions.php';

checkStaff();

$vehicleId = (int) ($_POST['vehicle_id'] ?? 0);
$make = trim($_POST['make'] ?? '');
$model = trim($_POST['model'] ?? '');
$year = trim($_POST['year'] ?? '');
$plateNumber = strtoupper(trim($_POST['plate_number'] ?? ''));
$carType = $_POST['car_type'] ?? '';
$pricePerDay = trim($_POST['price_per_day'] ?? '');
$status = $_POST['status'] ?? '';

$stmt = $pdo->prepare('SELECT vehicle_id FROM vehicles WHERE vehicle_id = ?');
$stmt->execute([$vehicleId]);
if (!$stmt->fetch()) {
    sendResponse(false, 'Vehicle not found.');
}

$error = validateVehicle($make, $model, $year, $plateNumber, $carType, $pricePerDay, $status);
if ($error != '') {
    sendResponse(false, $error);
}

if (plateExists($plateNumber, $vehicleId)) {
    sendResponse(false, 'This plate number is already used by another vehicle.');
}

$stmt = $pdo->prepare('UPDATE vehicles SET make = ?, model = ?, year = ?, plate_number = ?, car_type = ?, price_per_day = ?, status = ? WHERE vehicle_id = ?');
$stmt->execute([$make, $model, $year, $plateNumber, $carType, $pricePerDay, $status, $vehicleId]);

sendResponse(true, 'Vehicle updated successfully.');
