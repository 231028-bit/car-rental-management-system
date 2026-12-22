<?php
use Models\User;

require_once '../includes/functions.php';

checkAdmin();

$users = User::orderBy('user_id')->get();
foreach ($users as $user) {
    // The model hides the hash when the response is serialized.
    $user->is_active = isDeactivated($user->password) ? 0 : 1;
}
sendResponse(true, 'Users loaded.', ['users' => $users]);
