<?php
use Models\User;

require_once '../includes/functions.php';

$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$error = validateUser($name, $email, $phone);
if ($error == '') {
    $error = validatePassword($password, $confirmPassword);
}
if ($error != '') {
    sendResponse(false, $error);
}
if (emailExists($email, 0)) {
    sendResponse(false, 'This email address is already registered.');
}
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
// Use the database default Customer role and ignore any submitted role.
User::create([
    'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $hashedPassword,
]);
sendResponse(true, 'Your account has been created. You can now sign in.');
