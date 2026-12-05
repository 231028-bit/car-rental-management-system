<?php
require_once '../includes/functions.php';

$admin = checkAdmin();

$userId = (int) ($_POST['user_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$role = $_POST['role'] ?? '';

// An administrator cannot change their own role.
if ($userId == $admin['user_id']) {
    $role = $admin['role'];
}

$stmt = $pdo->prepare('SELECT user_id FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
if (!$stmt->fetch()) {
    sendResponse(false, 'User not found.');
}

$error = validateUser($name, $email, $phone);
if ($error != '') {
    sendResponse(false, $error);
}

if ($role != 'Customer' && $role != 'Employee' && $role != 'Administrator') {
    sendResponse(false, 'Please choose a valid role.');
}

if (emailExists($email, $userId)) {
    sendResponse(false, 'This email address is already used by another account.');
}

$stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, role = ? WHERE user_id = ?');
$stmt->execute([$name, $email, $phone, $role, $userId]);

sendResponse(true, 'User updated successfully.');
