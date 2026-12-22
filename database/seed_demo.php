<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

// Do not use the local XAMPP connection for demo data.
if (getenv('DB_HOST') !== 'db') {
    fwrite(STDERR, "Run this script with the Docker demo profile.\n");
    exit(1);
}

require 'backend/config/database.php';

$users = [
    ['Demo Admin', 'admin@example.test', '2025550101', 'Administrator', 'DEMO_ADMIN_PASSWORD'],
    ['Demo Employee', 'employee@example.test', '2025550102', 'Employee', 'DEMO_EMPLOYEE_PASSWORD'],
    ['Demo Customer', 'customer@example.test', '2025550103', 'Customer', 'DEMO_CUSTOMER_PASSWORD']
];

$vehicles = [
    ['Toyota', 'Corolla', 2023, 'PA-1001', 'Sedan', '35.00', 'Available'],
    ['Hyundai', 'Elantra', 2022, 'PA-1002', 'Sedan', '30.00', 'Available'],
    ['Kia', 'Sportage', 2024, 'PA-1003', 'SUV', '50.00', 'Available'],
    ['BMW', 'X5', 2023, 'PA-1004', 'SUV', '85.00', 'Maintenance'],
    ['Mercedes', 'C-Class', 2022, 'PA-1005', 'Luxury', '75.00', 'Unavailable'],
    ['Honda', 'Civic', 2023, 'PA-1006', 'Sedan', '40.00', 'Available'],
    ['Nissan', 'Altima', 2022, 'PA-1007', 'Sedan', '38.00', 'Available'],
    ['Ford', 'Explorer', 2024, 'PA-1008', 'SUV', '65.00', 'Available'],
    ['Audi', 'A4', 2023, 'PA-1009', 'Luxury', '70.00', 'Available'],
    ['Hyundai', 'Tucson', 2024, 'PA-1010', 'SUV', '55.00', 'Available']
];

try {
    $pdo->beginTransaction();

    foreach (['users', 'vehicles', 'reservations'] as $table) {
        if ($pdo->query("SELECT 1 FROM $table LIMIT 1 FOR UPDATE")->fetchColumn()) {
            $pdo->rollBack();
            echo "Demo skipped. The database already contains records.\n";
            exit;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, role, password) VALUES (?, ?, ?, ?, ?)');
    foreach ($users as [$name, $email, $phone, $role, $variable]) {
        $password = getenv($variable);
        if ($password === false || strlen($password) < 8) {
            $pdo->rollBack();
            fwrite(STDERR, "Set all three demo passwords to at least 8 characters.\n");
            exit(1);
        }
        $stmt->execute([$name, $email, $phone, $role, password_hash($password, PASSWORD_DEFAULT)]);
    }

    $stmt = $pdo->prepare('INSERT INTO vehicles (make, model, year, plate_number, car_type, price_per_day, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($vehicles as $vehicle) {
        $stmt->execute($vehicle);
    }

    $pdo->commit();
    echo "Demo created with 3 users and 10 vehicles.\n";
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Could not create the demo data.\n");
    exit(1);
}
