<?php
require_once __DIR__ . '/functions.php';

checkStaff();
$stmt = $pdo->query("SELECT user_id, name FROM users WHERE role = 'Customer' AND password NOT LIKE '!%' ORDER BY name, user_id");
sendResponse(true, 'Customers loaded.', ['customers' => $stmt->fetchAll()]);
