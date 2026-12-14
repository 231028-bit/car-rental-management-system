<?php
ini_set('session.cookie_httponly', 1);
session_start();

require_once __DIR__ . '/../config/database.php';

function sendResponse($success, $message, $extraData = [])
{
    $response = ['success' => $success, 'message' => $message];
    $response = array_merge($response, $extraData);

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}


function checkLogin()
{
    global $pdo;

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        sendResponse(false, 'Please log in first.');
    }

    $stmt = $pdo->prepare('SELECT user_id, name, email, phone, role, password FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || isDeactivated($user['password'])) {
        session_destroy();
        http_response_code(401);
        sendResponse(false, 'Please log in first.');
    }

    unset($user['password']);
    return $user;
}

function isDeactivated($passwordHash)
{
    if (substr($passwordHash, 0, 1) == '!') {
        return true;
    }
    return false;
}

function checkAdmin()
{
    $user = checkLogin();
    if ($user['role'] != 'Administrator') {
        http_response_code(403);
        sendResponse(false, 'You do not have permission to do this.');
    }
    return $user;
}

function validateUser($name, $email, $phone)
{
    if ($name == '' || strlen($name) > 100) {
        return 'Please enter a full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        return 'Please enter a valid email address.';
    }
    if (!preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
        return 'Please enter a valid phone number.';
    }
    return '';
}

function validatePassword($password, $confirmPassword)
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if ($password !== $confirmPassword) {
        return 'Passwords do not match.';
    }
    return '';
}

function emailExists($email, $exceptUserId)
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ?');
    $stmt->execute([$email, $exceptUserId]);

    if ($stmt->fetch()) {
        return true;
    }
    return false;
}

function validateVehicle($make, $model, $year, $plateNumber, $carType, $pricePerDay, $status)
{
    $maxYear = (int) date('Y') + 1;

    if ($make == '' || strlen($make) > 50) {
        return 'Please enter the make (up to 50 characters).';
    }
    if ($model == '' || strlen($model) > 50) {
        return 'Please enter the model (up to 50 characters).';
    }
    if (!preg_match('/^[0-9]{4}$/', $year) || $year < 1990 || $year > $maxYear) {
        return 'Year must be between 1990 and ' . $maxYear . '.';
    }
    if ($plateNumber == '' || strlen($plateNumber) > 30) {
        return 'Please enter the plate number (up to 30 characters).';
    }
    if ($carType != 'Sedan' && $carType != 'SUV' && $carType != 'Hatchback' && $carType != 'Luxury' && $carType != 'Van') {
        return 'Please choose a valid car type.';
    }
    if (!is_numeric($pricePerDay) || $pricePerDay <= 0 || $pricePerDay > 10000) {
        return 'Price per day must be a number greater than 0.';
    }
    if ($status != 'Available' && $status != 'Maintenance' && $status != 'Unavailable') {
        return 'Please choose a valid status.';
    }
    return '';
}

function plateExists($plateNumber, $exceptVehicleId)
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT vehicle_id FROM vehicles WHERE plate_number = ? AND vehicle_id != ?');
    $stmt->execute([$plateNumber, $exceptVehicleId]);

    if ($stmt->fetch()) {
        return true;
    }
    return false;
}

function checkStaff()
{
    $user = checkLogin();
    if ($user['role'] != 'Employee' && $user['role'] != 'Administrator') {
        http_response_code(403);
        sendResponse(false, 'You do not have permission to do this.');
    }
    return $user;
}
