<?php
$dbHost = getenv('DB_HOST');
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASSWORD');

// Keep the original local XAMPP settings when no database environment is supplied.
$localXampp = stripos(PHP_BINARY, DIRECTORY_SEPARATOR . 'xampp' . DIRECTORY_SEPARATOR) !== false;
if ($localXampp && $dbHost === false && $dbName === false && $dbUser === false && $dbPass === false) {
    $dbHost = 'localhost';
    $dbName = 'car_rental_db';
    $dbUser = 'root';
    $dbPass = '';
}

// Only the test server can select a disposable database.
if (PHP_SAPI === 'cli-server' && ($testDb = getenv('RENTAL_TEST_DB')) !== false) {
    if (!preg_match('/^car_rental_test_[a-f0-9]{12}$/D', $testDb)) {
        throw new RuntimeException('Invalid test database name.');
    }
    $dbName = $testDb;
}

// Share the same settings and PDO connection with Eloquent and the demo script.
$dbConfig = [
    'driver' => 'mysql',
    'host' => $dbHost,
    'port' => $dbPort,
    'database' => $dbName,
    'username' => $dbUser,
    'password' => $dbPass,
    'charset' => 'utf8mb4',
];

try {
    if (!$dbHost || !$dbName || !$dbUser || $dbPass === false || (!$localXampp && $dbPass === '')) {
        throw new PDOException('Missing database configuration.');
    }
    $dsn = "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset={$dbConfig['charset']}";
    $pdo = new PDO($dsn, $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Let CLI jobs report failed connections to Docker and the shell.
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Could not connect to the database. Check the database settings.\n");
        exit(1);
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Could not connect to the database.']);
    exit;
}
