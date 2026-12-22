<?php
use Models\Vehicle;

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

$vehicle = Vehicle::find($vehicleId);
if (!$vehicle) {
    sendResponse(false, 'Vehicle not found.');
}
$error = validateVehicle($make, $model, $year, $plateNumber, $carType, $pricePerDay, $status);
if ($error != '') {
    sendResponse(false, $error);
}
if (plateExists($plateNumber, $vehicleId)) {
    sendResponse(false, 'This plate number is already used by another vehicle.');
}
$vehicle->update([
    'make' => $make, 'model' => $model, 'year' => $year,
    'plate_number' => $plateNumber, 'car_type' => $carType,
    'price_per_day' => $pricePerDay, 'status' => $status,
]);
sendResponse(true, 'Vehicle updated successfully.');
