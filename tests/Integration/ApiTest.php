<?php
use PHPUnit\Framework\TestCase;

final class ApiTest extends TestCase
{
    private static $admin;
    private static $db;
    private static $database;
    private static $created = false;
    private static $server;
    private static $url;
    private static $log;
    private static $suffix;
    private $http;

    //Creates the temporary database and starts a PHP test server
    public static function setUpBeforeClass(): void
    {
        self::$suffix = bin2hex(random_bytes(6));
        self::$database = 'car_rental_test_' . self::$suffix;
        $root = dirname(__DIR__, 2);
        try {
            self::$admin = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            self::$admin->exec('CREATE DATABASE `' . self::$database . '` CHARACTER SET utf8mb4');
            self::$created = true;
            self::$db = new PDO('mysql:host=localhost;dbname=' . self::$database . ';charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            self::$db->exec('SET SESSION default_storage_engine = InnoDB');

            $sql = file_get_contents($root . '/database/car_rental_db.sql');
            if ($sql === false) {
                throw new RuntimeException('Could not read the database schema.');
            }
            $sql = preg_replace('/^\s*--[^\r\n]*/m', '', $sql);
            foreach (explode(';', $sql) as $statement) {
                $statement = trim($statement);
                if (preg_match('/^(CREATE|ALTER) TABLE\s+`(users|vehicles|reservations)`/i', $statement)) {
                    self::$db->exec($statement);
                }
            }
            if ((int) self::$db->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn() !== 3) {
                throw new RuntimeException('The test database schema is incomplete.');
            }

            // Run the real PHP endpoints on a separate loopback port.
            $socket = stream_socket_server('tcp://127.0.0.1:0');
            if (!$socket) {
                throw new RuntimeException('Could not allocate a local test port.');
            }
            $address = stream_socket_get_name($socket, false);
            fclose($socket);
            self::$url = 'http://' . $address;
            self::$log = tempnam(sys_get_temp_dir(), 'rental-test-');
            $previous = getenv('RENTAL_TEST_DB');
            putenv('RENTAL_TEST_DB=' . self::$database);
            try {
                $command = [PHP_BINARY];
                if (php_ini_loaded_file()) {
                    array_push($command, '-c', php_ini_loaded_file());
                }
                array_push($command, '-S', $address, '-t', $root);
                self::$server = proc_open($command, [
                    0 => ['pipe', 'r'], 1 => ['file', self::$log, 'a'],
                    2 => ['file', self::$log, 'a']
                ], $pipes, $root);
            } finally {
                putenv($previous === false ? 'RENTAL_TEST_DB' : 'RENTAL_TEST_DB=' . $previous);
            }
            if (!is_resource(self::$server)) {
                throw new RuntimeException('Could not start the PHP test server.');
            }
            fclose($pipes[0]);
            $port = (int) substr(strrchr($address, ':'), 1);
            for ($i = 0; $i < 50; $i++) {
                if (!proc_get_status(self::$server)['running']) {
                    break;
                }
                $connection = @fsockopen('127.0.0.1', $port, $errno, $error, 0.2);
                if ($connection) {
                    fclose($connection);
                    return;
                }
                usleep(100000);
            }
            throw new RuntimeException('Test server failed to start: ' . file_get_contents(self::$log));
        } catch (Throwable $error) {
            self::tearDownAfterClass();
            throw $error;
        }
    }

    //Stops the server and removes the temporary database
    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        self::$server = null;
        self::$db = null;
        if (self::$created) {
            self::$admin->exec('DROP DATABASE `' . self::$database . '`');
            self::$created = false;
        }
        self::$admin = null;
        if (self::$log && is_file(self::$log)) {
            unlink(self::$log);
        }
    }

    //Resets and inserts fictional data before each test
    protected function setUp(): void
    {
        // Reset only the fresh test database before each test.
        self::$db->exec('DELETE FROM reservations');
        self::$db->exec('DELETE FROM vehicles');
        self::$db->exec('DELETE FROM users');
        $stmt = self::$db->prepare('INSERT INTO users (user_id, name, email, password, phone, role) VALUES (?, ?, ?, ?, ?, ?)');
        $hash = password_hash('RentalFixtureOnly123!', PASSWORD_BCRYPT);
        foreach ([1 => 'Employee', 2 => 'Customer', 3 => 'Customer', 4 => 'Administrator'] as $id => $role) {
            $stmt->execute([$id, 'Fixture ' . $id, $this->email($id), $hash, '0599000000', $role]);
        }
        self::$db->exec("INSERT INTO vehicles (vehicle_id, make, model, year, plate_number, car_type, price_per_day, status) VALUES
            (1, 'Toyota', 'Corolla', 2023, 'TEST-001', 'Sedan', 35, 'Available'),
            (2, 'Kia', 'Sportage', 2024, 'TEST-002', 'SUV', 50, 'Maintenance')");
        $this->http = null;
    }

    //Releases the test's HTTP session handle
    protected function tearDown(): void
    {
        $this->http = null;
    }

    //Generates unique fictional email addresses
    private function email($id)
    {
        return 'fixture-' . self::$suffix . '-' . $id . '@example.test';
    }

    //Sends HTTP requests and validates responses
    private function request($path, $data = null, $status = 200, $success = true)
    {
        if (!$this->http) {
            $this->http = curl_init();
            curl_setopt_array($this->http, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '',
                CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 15, CURLOPT_PROXY => '',
                CURLOPT_HTTPHEADER => ['X-Requested-With: XMLHttpRequest']
            ]);
        }
        curl_setopt($this->http, CURLOPT_URL, self::$url . '/' . $path);
        if ($data === null) {
            curl_setopt($this->http, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($this->http, CURLOPT_POST, true);
            curl_setopt($this->http, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        $body = curl_exec($this->http);
        self::assertNotFalse($body, curl_error($this->http));
        self::assertSame($status, curl_getinfo($this->http, CURLINFO_HTTP_CODE), $path . ': ' . $body);
        $json = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($success, $json['success'], $path . ': ' . $body);
        return $json;
    }

    //Authenticates a fictional user
    private function login($id, $role)
    {
        $this->http = null;
        $this->request('backend/auth/login.php', ['email' => $this->email($id), 'password' => 'RentalFixtureOnly123!']);
        $session = $this->request('backend/auth/check_session.php')['user'];
        // A unique fixture identity also guards against using the wrong database.
        self::assertSame($this->email($id), $session['email']);
        self::assertSame($id, (int) $session['user_id']);
        self::assertSame($role, $session['role']);
        self::assertArrayNotHasKey('password', $session);
    }

    //Generates dates relative to the current date
    private function dateAfter($days)
    {
        return date('Y-m-d', strtotime('+' . $days . ' days'));
    }

    //Reads a reservation status directly from the database
    private function reservationStatus($id)
    {
        $stmt = self::$db->prepare('SELECT status FROM reservations WHERE reservation_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    //Incorrect password, successful login and session information
    public function testLoginAndSession(): void
    {
        $this->request('backend/auth/login.php', ['email' => $this->email(2), 'password' => 'wrong'], 200, false);
        $this->request('backend/auth/check_session.php', null, 401, false);
        $this->login(2, 'Customer');
    }

    //Protected APIs reject unauthenticated users
    public function testUnauthenticatedRequestsReturn401(): void
    {
        $this->request('backend/vehicles/get_vehicles.php', null, 401, false);
        $this->request('reservations/api/get_reservations.php', null, 401, false);
    }

    //Customers cannot access restricted operations
    public function testCustomerCannotUseStaffOrAdminEndpoints(): void
    {
        $this->login(2, 'Customer');
        $this->request('backend/vehicles/duplicate_vehicle.php?vehicle_id=1', null, 403, false);
        $this->request('backend/vehicles/create_vehicle.php', [], 403, false);
        $this->request('backend/users/get_users.php', null, 403, false);
        self::assertSame(2, (int) self::$db->query('SELECT COUNT(*) FROM vehicles')->fetchColumn());
    }

    //Complete vehicle CRUD lifecycle
    public function testVehicleCrudLifecycle(): void
    {
        $this->login(1, 'Employee');
        $vehicle = ['make' => 'Honda', 'model' => 'Civic', 'year' => '2023',
            'plate_number' => 'TEST-CRUD', 'car_type' => 'Sedan', 'price_per_day' => '40', 'status' => 'Available'];
        $this->request('backend/vehicles/create_vehicle.php', $vehicle);
        $id = (int) self::$db->query("SELECT vehicle_id FROM vehicles WHERE plate_number = 'TEST-CRUD'")->fetchColumn();
        self::assertGreaterThan(0, $id);
        $read = $this->request('backend/vehicles/get_vehicle.php?vehicle_id=' . $id)['vehicle'];
        self::assertSame('Civic', $read['model']);
        $vehicle['vehicle_id'] = $id;
        $vehicle['price_per_day'] = '45';
        $this->request('backend/vehicles/update_vehicle.php', $vehicle);
        $read = $this->request('backend/vehicles/get_vehicle.php?vehicle_id=' . $id)['vehicle'];
        self::assertSame(45.0, (float) $read['price_per_day']);
        self::assertSame(45.0, (float) self::$db->query('SELECT price_per_day FROM vehicles WHERE vehicle_id = ' . $id)->fetchColumn());
        $this->request('backend/vehicles/delete_vehicle.php', ['vehicle_id' => $id]);
        self::assertSame(0, (int) self::$db->query('SELECT COUNT(*) FROM vehicles WHERE vehicle_id = ' . $id)->fetchColumn());
        $this->request('backend/vehicles/get_vehicle.php?vehicle_id=' . $id, null, 200, false);
    }

    //Vehicle duplication and persistence
    public function testPrototypeApiReturnsDraftAndSavesNewVehicle(): void
    {
        $this->login(4, 'Administrator');
        $this->request('backend/users/get_users.php');
        $draft = $this->request('backend/vehicles/duplicate_vehicle.php?vehicle_id=2')['vehicle'];
        self::assertNull($draft['vehicle_id']);
        self::assertSame('', $draft['plate_number']);
        self::assertSame('Available', $draft['status']);
        self::assertSame('Sportage', $draft['model']);
        self::assertSame(2, (int) self::$db->query('SELECT COUNT(*) FROM vehicles')->fetchColumn());
        $draft['plate_number'] = 'TEST-002';
        $this->request('backend/vehicles/create_vehicle.php', $draft, 200, false);
        $draft['plate_number'] = 'TEST-COPY';
        $this->request('backend/vehicles/create_vehicle.php', $draft);
        self::assertSame(3, (int) self::$db->query('SELECT COUNT(*) FROM vehicles')->fetchColumn());
        self::assertSame('Maintenance', self::$db->query('SELECT status FROM vehicles WHERE vehicle_id = 2')->fetchColumn());
        self::assertSame('Sportage', self::$db->query("SELECT model FROM vehicles WHERE plate_number = 'TEST-COPY'")->fetchColumn());
    }

    //Create, modify, cancel and prevent conflicting bookings
    public function testReservationLifecycleAndOverlap(): void
    {
        $this->login(2, 'Customer');
        $form = ['vehicle_id' => 1, 'start_date' => $this->dateAfter(5), 'end_date' => $this->dateAfter(8)];
        $id = $this->request('reservations/api/create_reservation.php', $form, 201)['reservation_id'];
        self::assertSame('Pending', $this->reservationStatus($id));
        $this->request('reservations/api/create_reservation.php', $form, 409, false);
        $form['reservation_id'] = $id;
        $form['end_date'] = $this->dateAfter(9);
        $this->request('reservations/api/update_reservation.php', $form);
        $bookings = $this->request('reservations/api/get_reservations.php')['reservations'];
        self::assertCount(1, $bookings);
        self::assertSame($form['end_date'], $bookings[0]['end_date']);
        self::assertSame(2, (int) $bookings[0]['customer_id']);
        $this->request('reservations/api/cancel_reservation.php', ['reservation_id' => $id]);
        self::assertSame('Cancelled', $this->reservationStatus($id));
        unset($form['reservation_id']);
        $this->request('reservations/api/create_reservation.php', $form, 201);
    }


    //Reservation ownership and status permissions
    public function testStrategyRejectsUnauthorizedStatusAndOwnership(): void
    {
        $stmt = self::$db->prepare("INSERT INTO reservations (reservation_id, customer_id, vehicle_id, start_date, end_date, status) VALUES (?, ?, 1, ?, ?, 'Pending')");
        $stmt->execute([1, 2, $this->dateAfter(5), $this->dateAfter(7)]);
        $stmt->execute([2, 3, $this->dateAfter(8), $this->dateAfter(10)]);
        $this->login(2, 'Customer');
        $bookings = $this->request('reservations/api/get_reservations.php')['reservations'];
        self::assertCount(1, $bookings);
        self::assertSame(1, (int) $bookings[0]['reservation_id']);
        foreach (['Confirmed', 'Completed'] as $status) {
            $this->request('reservations/api/update_status.php', ['reservation_id' => 1, 'status' => $status], 403, false);
        }
        $this->request('reservations/api/cancel_reservation.php', ['reservation_id' => 2], 404, false);
        self::assertSame('Pending', $this->reservationStatus(1));
        self::assertSame('Pending', $this->reservationStatus(2));
    }

    //Valid staff confirmation and completion
    public function testStaffCanConfirmAndCompleteOnlyEligibleReservations(): void
    {
        $stmt = self::$db->prepare("INSERT INTO reservations (reservation_id, customer_id, vehicle_id, start_date, end_date, status) VALUES (?, 2, 1, ?, ?, ?)");
        $stmt->execute([1, $this->dateAfter(5), $this->dateAfter(7), 'Pending']);
        $stmt->execute([2, $this->dateAfter(0), $this->dateAfter(2), 'Confirmed']);
        $this->login(1, 'Employee');
        $this->request('reservations/api/update_status.php', ['reservation_id' => 1, 'status' => 'Confirmed']);
        self::assertSame('Confirmed', $this->reservationStatus(1));
        $this->request('reservations/api/update_status.php', ['reservation_id' => 1, 'status' => 'Completed'], 409, false);
        self::assertSame('Confirmed', $this->reservationStatus(1));
        $this->request('reservations/api/update_status.php', ['reservation_id' => 2, 'status' => 'Completed']);
        self::assertSame('Completed', $this->reservationStatus(2));
    }
}
