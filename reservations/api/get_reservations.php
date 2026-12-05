<?php
require_once __DIR__ . '/functions.php';

$user = bookingUser();
$sql = 'SELECT r.reservation_id, r.customer_id, r.vehicle_id, r.start_date, r.end_date, r.created_at, r.status,
               u.name AS customer_name, v.make, v.model, v.year, v.car_type, v.plate_number, v.price_per_day,
               DATEDIFF(r.end_date, r.start_date) * v.price_per_day AS estimated_total
        FROM reservations r
        JOIN users u ON u.user_id = r.customer_id
        JOIN vehicles v ON v.vehicle_id = r.vehicle_id';
$values = [];
if (!isRentalStaff($user)) {
    $sql .= ' WHERE r.customer_id = ?';
    $values[] = $user['user_id'];
}
$stmt = $pdo->prepare($sql . ' ORDER BY r.created_at DESC, r.reservation_id DESC');
$stmt->execute($values);
$bookings = [];
foreach ($stmt->fetchAll() as $row) {
    $row['actions'] = bookingActions($row, $user);
    $bookings[] = $row;
}
sendResponse(true, 'Reservations loaded.', ['reservations' => $bookings, 'today' => date('Y-m-d')]);
