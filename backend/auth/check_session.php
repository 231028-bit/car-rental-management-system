<?php
require_once '../includes/functions.php';

$user = checkLogin();

sendResponse(true, 'Logged in.', ['user' => $user]);
