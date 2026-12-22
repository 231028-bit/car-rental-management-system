<?php
session_start();
$role = $_SESSION['role'] ?? '';
if ($role == 'Employee' || $role == 'Administrator') {
    header('Location: rental-desk.html');
} else {
    header('Location: find-car.html');
}
exit;
