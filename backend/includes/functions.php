<?php
use Models\User;
use Models\Vehicle;

ini_set('session.cookie_httponly', 1);
session_start();

require_once __DIR__ . '/../config/eloquent.php';

function sendResponse($success, $message, $extraData = [])
{
    $response = ['success' => $success, 'message' => $message];
    $response = array_merge($response, $extraData);

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Recheck the account on every request in case an administrator disabled it.
function checkLogin()
{
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        sendResponse(false, 'Please log in first.');
    }

    $user = User::find($_SESSION['user_id']);

    if (!$user || isDeactivated($user->password)) {
        session_destroy();
        http_response_code(401);
        sendResponse(false, 'Please log in first.');
    }

    return $user;
}

// A leading exclamation mark disables login without removing the hash.
function isDeactivated($passwordHash)
{
    if (substr($passwordHash, 0, 1) == '!') {
        return true;
    }
    return false;
}

// Restrict account management to administrators.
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

// Check whether another account already uses this email.
function emailExists($email, $exceptUserId)
{
    return User::where('email', $email)->where('user_id', '!=', $exceptUserId)->exists();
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

// Ignore the current vehicle when checking for a duplicate plate.
function plateExists($plateNumber, $exceptVehicleId)
{
    return Vehicle::where('plate_number', $plateNumber)->where('vehicle_id', '!=', $exceptVehicleId)->exists();
}

// Allow both employees and administrators to manage vehicles.
function checkStaff()
{
    $user = checkLogin();
    if ($user['role'] != 'Employee' && $user['role'] != 'Administrator') {
        http_response_code(403);
        sendResponse(false, 'You do not have permission to do this.');
    }
    return $user;
}
