<?php
require_once __DIR__ . '/functions.php';

$booking = null;
if (isset($_GET['reservation_id'])) {
    $user = bookingUser();
    $booking = findBooking(bookingId($_GET['reservation_id']), $user);
    if (!bookingActions($booking, $user)['can_edit']) {
        bookingError('This reservation can no longer be changed.', 409);
    }
}
if (!isset($_GET['start_date']) && !isset($_GET['end_date'])) {
    $start = $booking['start_date'] ?? date('Y-m-d', strtotime('tomorrow'));
    $end = $booking['end_date'] ?? date('Y-m-d', strtotime('+4 days'));
} else {
    $start = $_GET['start_date'] ?? '';
    $end = $_GET['end_date'] ?? '';
}
checkRentalDates($start, $end);
$cars = availableCars($start, $end, $booking['reservation_id'] ?? 0);
sendResponse(true, 'Availability checked.', [
    'start_date' => $start, 'end_date' => $end, 'today' => date('Y-m-d'),
    'vehicles' => $cars, 'booking' => $booking
]);
