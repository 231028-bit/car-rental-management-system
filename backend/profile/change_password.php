<?php
require_once '../includes/functions.php';

$user = checkLogin();

$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (!password_verify($currentPassword, $user->password)) {
    sendResponse(false, 'Current password is incorrect.');
}
$error = validatePassword($newPassword, $confirmPassword);
if ($error != '') {
    sendResponse(false, $error);
}
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
$user->password = $hashedPassword;
$user->save();
sendResponse(true, 'Your password has been changed.');
