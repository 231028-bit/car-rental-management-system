<?php
use Illuminate\Database\Capsule\Manager as Capsule;
use Models\Reservation;
use Models\User;
use Models\Vehicle;

require_once __DIR__ . '/ApiTest.php';
require_once __DIR__ . '/../../vendor/autoload.php';

final class OrmTest extends RentalIntegrationTestCase
{
    // Bind the models directly to the fixture connection, without application credentials.
    public function testRelationshipsAndSerialization(): void
    {
        $capsule = new Capsule();
        $capsule->addConnection(['driver' => 'mysql', 'database' => self::$database]);
        $capsule->getConnection()->setPdo(self::$db);
        $capsule->bootEloquent();

        try {
            $booking = Reservation::create([
                'customer_id' => 2, 'vehicle_id' => 1,
                'start_date' => $this->dateAfter(2), 'end_date' => $this->dateAfter(4),
            ])->refresh();

            self::assertSame('Pending', $booking->status);
            self::assertNotEmpty($booking->created_at);
            self::assertSame($this->email(2), $booking->customer->email);
            self::assertSame('TEST-001', $booking->vehicle->plate_number);
            self::assertTrue(User::find(2)->reservations->sole()->is($booking));
            self::assertTrue(Vehicle::find(1)->reservations->sole()->is($booking));
            self::assertArrayNotHasKey('password', $booking->customer->toArray());
            self::assertArrayNotHasKey('password', json_decode($booking->customer->toJson(), true));
            self::assertFalse($booking->customer->isFillable('role'));
        } finally {
            Reservation::unsetConnectionResolver();
        }
    }

    // Public registration and profile updates cannot grant staff privileges.
    public function testCustomerProfileAndPassword(): void
    {
        // Confirm the fixture database before submitting a public registration.
        $this->login(2, 'Customer');
        $form = [
            'name' => 'New Customer', 'email' => $this->email(5), 'phone' => '0599000005',
            'password' => 'FixturePassword1', 'confirm_password' => 'FixturePassword1',
            'role' => 'Administrator',
        ];
        $this->request('backend/auth/register.php', $form);
        $this->request('backend/auth/register.php', $form, 200, false);
        $this->request('backend/auth/login.php', $form);
        $form['name'] = 'Updated Customer';
        $this->request('backend/profile/update_profile.php', $form);
        $user = $this->request('backend/auth/check_session.php')['user'];
        self::assertSame($form['email'], $user['email']);
        self::assertSame('Customer', $user['role']);
        self::assertSame($form['name'], $user['name']);
        self::assertArrayNotHasKey('password', $user);
        $this->request('backend/profile/change_password.php', [
            'current_password' => $form['password'],
            'new_password' => 'FixturePassword2', 'confirm_password' => 'FixturePassword2',
        ]);
        $this->request('backend/auth/login.php', $form, 200, false);
        $form['password'] = 'FixturePassword2';
        $this->request('backend/auth/login.php', $form);
    }

    // Check role changes, account activation and the staff customer list.
    public function testAdminManagesAccounts(): void
    {
        $this->login(4, 'Administrator');
        $form = [
            'name' => 'Test Employee', 'email' => $this->email(5), 'phone' => '0599000005',
            'password' => 'RentalFixtureOnly123!', 'confirm_password' => 'RentalFixtureOnly123!',
            'role' => 'Employee',
        ];
        $this->request('backend/users/create_user.php', $form);
        $users = $this->request('backend/users/get_users.php')['users'];
        $created = end($users);
        self::assertSame('Employee', $created['role']);
        self::assertArrayNotHasKey('password', $created);
        $form['user_id'] = $created['user_id'];
        $form['role'] = 'Customer';
        $this->request('backend/users/update_user.php', $form);
        $this->request('backend/users/update_status.php', ['user_id' => $form['user_id'], 'is_active' => 0]);
        $customers = $this->request('reservations/api/get_customers.php')['customers'];
        self::assertCount(2, $customers);
        $this->request('backend/auth/login.php', $form, 200, false);
        $this->request('backend/users/update_status.php', ['user_id' => $form['user_id'], 'is_active' => 1]);
        $this->request('backend/auth/login.php', $form);
        self::assertSame('Customer', $this->request('backend/auth/check_session.php')['user']['role']);
    }

    // Only the same vehicle and overlapping dates should cause a conflict.
    public function testAvailabilityAndReservationDetails(): void
    {
        $this->login(1, 'Employee');
        $vehicle = $this->request('backend/vehicles/get_vehicle.php?vehicle_id=2')['vehicle'];
        $vehicle['status'] = 'Available';
        $this->request('backend/vehicles/update_vehicle.php', $vehicle);
        $form = ['customer_id' => 2, 'vehicle_id' => 1,
            'start_date' => $this->dateAfter(3), 'end_date' => $this->dateAfter(6)];
        $create = 'reservations/api/create_reservation.php';
        $id = $this->request($create, $form, 201)['reservation_id'];
        $this->request('reservations/api/update_status.php', ['reservation_id' => $id, 'status' => 'Confirmed']);
        $this->request('backend/vehicles/delete_vehicle.php', ['vehicle_id' => 1], 200, false);

        $this->login(2, 'Customer');
        $row = $this->request('reservations/api/get_reservations.php')['reservations'][0];
        self::assertSame('Fixture 2', $row['customer_name']);
        self::assertSame('TEST-001', $row['plate_number']);
        self::assertSame('105.00', $row['estimated_total']);
        self::assertArrayNotHasKey('vehicle', $row);
        self::assertArrayNotHasKey('customer', $row);
        $dates = '?start_date=' . $form['start_date'] . '&end_date=' . $form['end_date'];
        $cars = $this->request('reservations/api/check_availability.php' . $dates)['vehicles'];
        self::assertSame([2], array_column($cars, 'vehicle_id'));
        $form['vehicle_id'] = 2;
        $second = $this->request($create, $form, 201)['reservation_id'];
        $this->request('reservations/api/cancel_reservation.php', ['reservation_id' => $second]);

        $this->login(3, 'Customer');
        $this->request($create, $form, 201);
        $form['vehicle_id'] = 1;
        $this->request($create, $form, 409, false);
        $form['start_date'] = $form['end_date'];
        $form['end_date'] = $this->dateAfter(7);
        $this->request($create, $form, 201);
    }
}
