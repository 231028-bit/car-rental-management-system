<?php
use Models\User;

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

$user = User::find($userId);
if (!$user) {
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
$user->fill(['name' => $name, 'email' => $email, 'phone' => $phone]);
$user->role = $role;
$user->save();
sendResponse(true, 'User updated successfully.');
