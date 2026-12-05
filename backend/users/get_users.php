<?php
require_once '../includes/functions.php';

checkAdmin();

$stmt = $pdo->prepare('SELECT user_id, name, email, phone, role, password FROM users ORDER BY user_id');
$stmt->execute();
$rows = $stmt->fetchAll();

$users = [];
foreach ($rows as $row) {
    if (isDeactivated($row['password'])) {
        $row['is_active'] = 0;
    } else {
        $row['is_active'] = 1;
    }
    unset($row['password']);
    $users[] = $row;
}

sendResponse(true, 'Users loaded.', ['users' => $users]);
