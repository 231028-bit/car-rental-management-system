<?php
use Models\User;

require_once '../includes/functions.php';

checkAdmin();
$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$role = $_POST['role'] ?? '';
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$error = validateUser($name, $email, $phone);
if ($error == '') {
    $error = validatePassword($password, $confirmPassword);
}
if ($error != '') {
    sendResponse(false, $error);
}
if ($role != 'Customer' && $role != 'Employee' && $role != 'Administrator') {
    sendResponse(false, 'Please choose a valid role');
}
if (emailExists($email, 0)) {
    sendResponse(false, 'This email address is already registered.');
}
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
// Only an administrator can assign a validated role.
$user = new User([
    'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $hashedPassword,
]);
$user->role = $role;
$user->save();
sendResponse(true, 'User created successfully');
