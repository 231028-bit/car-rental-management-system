<?php
require_once '../includes/functions.php';

$user = checkLogin();
$userId = $user['user_id'];

$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = trim($_POST['phone'] ?? '');

$error = validateUser($name, $email, $phone);
if ($error != '') {
    sendResponse(false, $error);
}

if (emailExists($email, $userId)) {
    sendResponse(false, 'This email address is already used by another account.');
}

// The role is not updated here, so users cannot change their own role.
$stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE user_id = ?');
$stmt->execute([$name, $email, $phone, $userId]);

sendResponse(true, 'Your profile has been updated.');
