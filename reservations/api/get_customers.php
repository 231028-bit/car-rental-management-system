<?php
use Models\User;

require_once __DIR__ . '/functions.php';

checkStaff();
// Exclude accounts disabled by an administrator.
$customers = User::where('role', 'Customer')->where('password', 'not like', '!%')
    ->orderBy('name')->orderBy('user_id')->get(['user_id', 'name']);
sendResponse(true, 'Customers loaded.', ['customers' => $customers]);
