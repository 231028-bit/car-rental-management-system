<?php
use Models\User;

require_once '../includes/functions.php';

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email == '' || $password == '') {
    sendResponse(false, 'Please enter your email and password.');
}

$user = User::where('email', $email)->first();

if (!$user) {
    sendResponse(false, 'Invalid email or password.');
}

// Verify the original hash before reporting a disabled account.
$passwordHash = $user->password;
if (isDeactivated($passwordHash)) {
    $passwordHash = substr($passwordHash, 1);
}

if (!password_verify($password, $passwordHash)) {
    sendResponse(false, 'Invalid email or password.');
}

if (isDeactivated($user->password)) {
    sendResponse(false, 'Your account has been deactivated. Please contact the administrator.');
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user->user_id;
$_SESSION['role'] = $user->role;

if ($user->role == 'Administrator') {
    $redirect = 'user-management.html';
} else {
    $redirect = 'profile.html';
}

sendResponse(true, 'Login successful.', ['redirect' => $redirect]);
