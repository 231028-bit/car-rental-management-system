<?php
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
    sendResponse(false, 'Please choose a valid role.');
}

if (emailExists($email, 0)) {
    sendResponse(false, 'This email address is already registered.');
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare('INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$name, $email, $hashedPassword, $phone, $role]);

sendResponse(true, 'User created successfully.');
