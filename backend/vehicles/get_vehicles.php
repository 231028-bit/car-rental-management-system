<?php
require_once '../includes/functions.php';

$user = checkLogin();

// Customers only see vehicles that can be rented.
if ($user['role'] == 'Customer') {
    $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE status = 'Available' ORDER BY vehicle_id");
} else {
    $stmt = $pdo->prepare('SELECT * FROM vehicles ORDER BY vehicle_id');
}
$stmt->execute();
$vehicles = $stmt->fetchAll();

sendResponse(true, 'Vehicles loaded.', ['vehicles' => $vehicles]);
