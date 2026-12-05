<?php
require_once '../includes/functions.php';

checkStaff();

$make = trim($_POST['make'] ?? '');
$model = trim($_POST['model'] ?? '');
$year = trim($_POST['year'] ?? '');
$plateNumber = strtoupper(trim($_POST['plate_number'] ?? ''));
$carType = $_POST['car_type'] ?? '';
$pricePerDay = trim($_POST['price_per_day'] ?? '');
$status = $_POST['status'] ?? '';

$error = validateVehicle($make, $model, $year, $plateNumber, $carType, $pricePerDay, $status);
if ($error != '') {
    sendResponse(false, $error);
}

if (plateExists($plateNumber, 0)) {
    sendResponse(false, 'This plate number is already registered.');
}

$stmt = $pdo->prepare('INSERT INTO vehicles (make, model, year, plate_number, car_type, price_per_day, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$make, $model, $year, $plateNumber, $carType, $pricePerDay, $status]);

sendResponse(true, 'Vehicle added successfully.');
