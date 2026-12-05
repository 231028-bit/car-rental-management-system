<?php
// The team's shared helper loads its database configuration relative to the working directory.
$teamIncludes = dirname(__DIR__, 2) . '/backend/includes';
$previousDirectory = getcwd();
try {
    chdir($teamIncludes);
    require_once $teamIncludes . '/functions.php';
} finally {
    chdir($previousDirectory);
}

function bookingError($message, $code = 400)
{
    global $pdo;
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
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

function findBooking($id, $user, $lock = false)
{
    global $pdo;
    $sql = 'SELECT * FROM reservations WHERE reservation_id = ?';
    $values = [$id];
    if (!isRentalStaff($user)) {
        $sql .= ' AND customer_id = ?';
        $values[] = $user['user_id'];
    }
    if ($lock) {
        $sql .= ' FOR UPDATE';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);
    $row = $stmt->fetch();
    if (!$row) {
        bookingError('Reservation not found.', 404);
    }
    return $row;
}

function bookingActions($row, $user)
{
    $today = date('Y-m-d');
    $pending = $row['status'] == 'Pending';
    $confirmed = $row['status'] == 'Confirmed';
    $staff = isRentalStaff($user);
    $beforePickup = $row['start_date'] > $today;
    $canEdit = ($pending || $confirmed) && ($beforePickup || ($staff && $row['start_date'] == $today));
    return [
        'can_edit' => $canEdit,
        'can_cancel' => $canEdit || ($staff && $pending),
        'can_confirm' => $staff && $pending && $row['start_date'] >= $today,
        'can_complete' => $staff && $confirmed && $row['start_date'] <= $today
    ];
}

function availableCars($start, $end, $excludeId = 0, $vehicleId = 0)
{
    global $pdo;
    // Return day is free for the next rental. An edit ignores only the booking being edited.
    $sql = "SELECT v.vehicle_id, v.make, v.model, v.year, v.car_type, v.price_per_day
            FROM vehicles v
            WHERE v.status = 'Available'
              AND NOT EXISTS (
                  SELECT 1 FROM reservations r
                  WHERE r.vehicle_id = v.vehicle_id
                    AND r.status IN ('Pending', 'Confirmed')
                    AND r.start_date < ? AND r.end_date > ?
                    AND r.reservation_id <> ?
              )";
    $values = [$end, $start, $excludeId];
    if ($vehicleId) {
        $sql .= ' AND v.vehicle_id = ?';
        $values[] = $vehicleId;
    }
    $stmt = $pdo->prepare($sql . ' ORDER BY v.price_per_day, v.make, v.model, v.vehicle_id');
    $stmt->execute($values);
    return $stmt->fetchAll();
}

function checkCarForBooking($vehicleId, $start, $end, $excludeId = 0)
{
    global $pdo;
    // All booking writes that claim a car take this lock before checking its dates.
    $stmt = $pdo->prepare('SELECT status FROM vehicles WHERE vehicle_id = ? FOR UPDATE');
    $stmt->execute([$vehicleId]);
    if ($stmt->fetchColumn() !== 'Available' || !availableCars($start, $end, $excludeId, $vehicleId)) {
        bookingError('This car is no longer available for those dates. Search again to choose another car.', 409);
    }
}

function saveBooking($editing)
{
    global $pdo;
    requireBookingPost();
    $user = bookingUser();
    $start = $_POST['start_date'] ?? '';
    $end = $_POST['end_date'] ?? '';
    checkRentalDates($start, $end);
    $vehicleId = bookingId($_POST['vehicle_id'] ?? '');
    $id = $editing ? bookingId($_POST['reservation_id'] ?? '') : 0;
    $customerId = $user['user_id'];

    $pdo->beginTransaction();
    if ($editing) {
        $row = findBooking($id, $user, true);
        if (!bookingActions($row, $user)['can_edit']) {
            bookingError('This reservation can no longer be changed.', 409);
        }
    } elseif (isRentalStaff($user)) {
        $customerId = bookingId($_POST['customer_id'] ?? '');
        $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ? AND role = 'Customer' FOR UPDATE");
        $stmt->execute([$customerId]);
        $hash = $stmt->fetchColumn();
        if (!$hash || isDeactivated($hash)) {
            bookingError('Choose an active customer account.');
        }
    }
    checkCarForBooking($vehicleId, $start, $end, $id);

    if ($editing) {
        $stmt = $pdo->prepare('UPDATE reservations SET vehicle_id = ?, start_date = ?, end_date = ? WHERE reservation_id = ?');
        $stmt->execute([$vehicleId, $start, $end, $id]);
        $message = 'Reservation updated.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO reservations (customer_id, vehicle_id, start_date, end_date, status)
                               VALUES (?, ?, ?, ?, 'Pending')");
        $stmt->execute([$customerId, $vehicleId, $start, $end]);
        $id = (int) $pdo->lastInsertId();
        $message = 'Reservation created.';
    }
    $pdo->commit();
    http_response_code($editing ? 200 : 201);
    sendResponse(true, $message, ['reservation_id' => $id]);
}

function changeBookingStatus($status, $staffOnly)
{
    global $pdo;
    requireBookingPost();
    $user = $staffOnly ? checkStaff() : bookingUser();
    $actions = ['Confirmed' => 'can_confirm', 'Completed' => 'can_complete', 'Cancelled' => 'can_cancel'];
    if (!is_string($status) || !isset($actions[$status])) {
        bookingError('Choose a valid reservation action.');
    }
    $id = bookingId($_POST['reservation_id'] ?? '');
    $pdo->beginTransaction();
    $row = findBooking($id, $user, true);
    if (!bookingActions($row, $user)[$actions[$status]]) {
        bookingError('This action is no longer available for this reservation.', 409);
    }
    if ($status == 'Confirmed') {
        checkCarForBooking($row['vehicle_id'], $row['start_date'], $row['end_date'], $id);
    }
    $stmt = $pdo->prepare('UPDATE reservations SET status = ? WHERE reservation_id = ?');
    $stmt->execute([$status, $id]);
    $pdo->commit();
    sendResponse(true, 'Reservation ' . strtolower($status) . '.', ['reservation_id' => $id]);
}
