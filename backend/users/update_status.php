<?php
require_once '../includes/functions.php';

$admin = checkAdmin();

$userId = (int) ($_POST['user_id'] ?? 0);
$isActive = (int) ($_POST['is_active'] ?? 0);

if ($userId == $admin['user_id']) {
    sendResponse(false, 'You cannot deactivate your own account.');
}

$stmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    sendResponse(false, 'User not found.');
}

$passwordHash = $user['password'];

// Users are never deleted because reservations refer to them.
if ($isActive == 1) {
    if (isDeactivated($passwordHash)) {
        $passwordHash = substr($passwordHash, 1);
    }
    $message = 'Account activated.';
} else {
    if (!isDeactivated($passwordHash)) {
        $passwordHash = '!' . $passwordHash;
    }
    $message = 'Account deactivated. This user can no longer sign in.';
}

$stmt = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
$stmt->execute([$passwordHash, $userId]);

sendResponse(true, $message);
