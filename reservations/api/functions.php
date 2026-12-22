<?php
use Illuminate\Database\Capsule\Manager as Capsule;
use Models\Reservation;
use Models\User;
use Models\Vehicle;

require_once __DIR__ . '/../../backend/includes/functions.php';
require_once __DIR__ . '/ReservationActionStrategy.php';

// Roll back any unfinished booking changes before sending the error.
function bookingError($message, $code = 400)
{
    $connection = Capsule::connection();
    if ($connection->transactionLevel() > 0) {
        $connection->rollBack();
    }
    http_response_code($code);
    sendResponse(false, $message);
}

set_exception_handler(function ($error) {
    error_log('Rental Desk reservation request: ' . $error->getMessage());
    bookingError('The reservation request could not be completed. Please refresh and try again.', 500);
});

function requireBookingPost()
{
    if ($_SERVER['REQUEST_METHOD'] != 'POST') {
        header('Allow: POST');
        bookingError('Please submit the reservation form.', 405);
    }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
        bookingError('Please submit this request from Rental Desk.', 403);
    }
}

function bookingId($value)
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        bookingError('Please select a valid record.');
    }
    return $id;
}

function bookingUser()
{
    if (!isset($_SESSION['user_id'])) {
        bookingError('Please sign in first.', 401);
    }
    return checkLogin();
}

function isRentalStaff($user)
{
    return $user['role'] == 'Employee' || $user['role'] == 'Administrator';
}

function validRentalDate($value)
{
    if (!is_string($value) || !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value)) {
        return false;
    }
    list($year, $month, $day) = explode('-', $value);
    return checkdate((int) $month, (int) $day, (int) $year);
}

function checkRentalDates($start, $end)
{
    if (!validRentalDate($start) || !validRentalDate($end)) {
        bookingError('Choose a valid pick-up date and return date.');
    }
    if ($start < date('Y-m-d')) {
        bookingError('Pick-up must be today or later.');
    }
    if ($end <= $start) {
        bookingError('The return date must be after the pick-up date.');
    }
}

// Limit customers to their own bookings and lock the row before changes.
function findBooking($id, $user, $lock = false)
{
    $query = Reservation::query();
    if (!isRentalStaff($user)) {
        $query->where('customer_id', $user['user_id']);
    }
    if ($lock) {
        $query->lockForUpdate();
    }
    $booking = $query->find($id);
    if (!$booking) {
        bookingError('Reservation not found.', 404);
    }
    return $booking;
}

// Pass the same array of booking fields to the existing strategy.
function bookingActions($booking, $user)
{
    $strategy = isRentalStaff($user)
        ? new StaffReservationStrategy()
        : new CustomerReservationStrategy();
    $context = new ReservationActionContext($strategy);
    return $context->actions($booking->attributesToArray(), date('Y-m-d'));
}

// Find available vehicles without overlapping active reservations.
function availableCars($start, $end, $excludeId = 0, $vehicleId = 0)
{
    $cars = Vehicle::where('status', 'Available')
        ->whereDoesntHave('reservations', function ($query) use ($start, $end, $excludeId) {
            // Return day is free for the next rental. Ignore only the booking being edited.
            $query->whereIn('status', ['Pending', 'Confirmed'])
                ->where('start_date', '<', $end)
                ->where('end_date', '>', $start)
                ->where('reservation_id', '!=', $excludeId);
        });
    if ($vehicleId) {
        $cars->where('vehicle_id', $vehicleId);
    }
    return $cars->orderBy('price_per_day')->orderBy('make')->orderBy('model')->orderBy('vehicle_id')
        ->get(['vehicle_id', 'make', 'model', 'year', 'car_type', 'price_per_day'])->toArray();
}

// Check the selected car again inside the transaction.
function checkCarForBooking($vehicleId, $start, $end, $excludeId = 0)
{
    // Lock the vehicle before checking its dates so competing bookings wait.
    $vehicle = Vehicle::lockForUpdate()->find($vehicleId);
    if (!$vehicle || $vehicle->status !== 'Available' || !availableCars($start, $end, $excludeId, $vehicleId)) {
        bookingError('This car is no longer available for those dates. Search again to choose another car.', 409);
    }
}

// Create or edit a booking only after checking permissions and availability.
function saveBooking($editing)
{
    requireBookingPost();
    $user = bookingUser();
    $start = $_POST['start_date'] ?? '';
    $end = $_POST['end_date'] ?? '';
    checkRentalDates($start, $end);
    $vehicleId = bookingId($_POST['vehicle_id'] ?? '');
    $id = $editing ? bookingId($_POST['reservation_id'] ?? '') : 0;
    $customerId = $user['user_id'];

    // Keep all locks until the booking has been saved.
    $connection = Capsule::connection();
    $connection->beginTransaction();
    if ($editing) {
        $booking = findBooking($id, $user, true);
        if (!bookingActions($booking, $user)['can_edit']) {
            bookingError('This reservation can no longer be changed.', 409);
        }
    } elseif (isRentalStaff($user)) {
        $customerId = bookingId($_POST['customer_id'] ?? '');
        // Keep the customer active while staff create the reservation.
        $customer = User::where('role', 'Customer')->lockForUpdate()->find($customerId);
        if (!$customer || !$customer->password || isDeactivated($customer->password)) {
            bookingError('Choose an active customer account.');
        }
    }
    checkCarForBooking($vehicleId, $start, $end, $id);

    if (!$editing) {
        $booking = new Reservation();
        $booking->customer_id = $customerId;
        $booking->status = 'Pending';
    }
    $booking->vehicle_id = $vehicleId;
    $booking->start_date = $start;
    $booking->end_date = $end;
    $booking->save();
    $connection->commit();

    $id = $booking->reservation_id;
    $message = $editing ? 'Reservation updated.' : 'Reservation created.';
    http_response_code($editing ? 200 : 201);
    sendResponse(true, $message, ['reservation_id' => $id]);
}

// Apply only status changes allowed by the reservation strategy.
function changeBookingStatus($status, $staffOnly)
{
    requireBookingPost();
    $user = $staffOnly ? checkStaff() : bookingUser();
    $actions = ['Confirmed' => 'can_confirm', 'Completed' => 'can_complete', 'Cancelled' => 'can_cancel'];
    if (!is_string($status) || !isset($actions[$status])) {
        bookingError('Choose a valid reservation action.');
    }
    $id = bookingId($_POST['reservation_id'] ?? '');
    // Lock the booking while checking and updating its status.
    $connection = Capsule::connection();
    $connection->beginTransaction();
    $booking = findBooking($id, $user, true);
    if (!bookingActions($booking, $user)[$actions[$status]]) {
        bookingError('This action is no longer available for this reservation.', 409);
    }
    if ($status == 'Confirmed') {
        checkCarForBooking($booking->vehicle_id, $booking->start_date, $booking->end_date, $id);
    }
    $booking->status = $status;
    $booking->save();
    $connection->commit();
    sendResponse(true, 'Reservation ' . strtolower($status) . '.', ['reservation_id' => $id]);
}
