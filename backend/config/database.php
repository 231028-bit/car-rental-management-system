<?php
$dbHost = 'localhost';
$dbName = 'car_rental_db';
$dbUser = 'root';
$dbPass = '';

if (PHP_SAPI === 'cli-server' && ($testDb = getenv('RENTAL_TEST_DB')) !== false) {
    if (!preg_match('/^car_rental_test_[a-f0-9]{12}$/D', $testDb)) {
        throw new RuntimeException('Invalid test database name.');
    }
    $dbName = $testDb;
}

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Could not connect to the database.']);
    exit;
}
