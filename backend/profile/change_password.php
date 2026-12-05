<?php
require_once '../includes/functions.php';

$user = checkLogin();
$userId = $user['user_id'];

$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$stmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$row = $stmt->fetch();

if (!password_verify($currentPassword, $row['password'])) {
    sendResponse(false, 'Current password is incorrect.');
}

$error = validatePassword($newPassword, $confirmPassword);
if ($error != '') {
    sendResponse(false, $error);
}

$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
$stmt->execute([$hashedPassword, $userId]);

sendResponse(true, 'Your password has been changed.');
