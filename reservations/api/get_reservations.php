<?php
use Models\Reservation;

require_once __DIR__ . '/functions.php';

$user = bookingUser();
// Load the related records together and restrict customers to their own bookings.
$query = Reservation::with(['customer:user_id,name', 'vehicle']);
if (!isRentalStaff($user)) {
    $query->where('customer_id', $user['user_id']);
}
$reservations = $query->orderByDesc('created_at')->orderByDesc('reservation_id')->get();

$bookings = [];
foreach ($reservations as $booking) {
    // Keep the flat response and the two decimal places used for rental totals.
    $row = $booking->attributesToArray();
    $row['customer_name'] = $booking->customer->name;
    $row += $booking->vehicle->only(['make', 'model', 'year', 'car_type', 'plate_number', 'price_per_day']);
    $start = new DateTimeImmutable($booking->start_date);
    $days = $start->diff(new DateTimeImmutable($booking->end_date))->days;
    $row['estimated_total'] = number_format($days * $row['price_per_day'], 2, '.', '');
    $row['actions'] = bookingActions($booking, $user);
    $bookings[] = $row;
}
sendResponse(true, 'Reservations loaded.', ['reservations' => $bookings, 'today' => date('Y-m-d')]);
