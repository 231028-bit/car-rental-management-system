<?php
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
//we put this for prevent the customer to registering themselves as an Employee or Administrator.
$stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'Customer')");
$stmt->execute([$name, $email, $hashedPassword, $phone]);
sendResponse(true, 'Your account has been created. You can now sign in.');