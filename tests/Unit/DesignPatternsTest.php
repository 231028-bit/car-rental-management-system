<?php
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../backend/vehicles/VehiclePrototype.php';
require_once __DIR__ . '/../../reservations/api/ReservationActionStrategy.php';

final class DesignPatternsTest extends TestCase
{
    public static function vehicleStatuses(): array
    {
        return [['Available'], ['Maintenance'], ['Unavailable']];
    }

    #[DataProvider('vehicleStatuses')]
    public function testPrototypeCreatesIndependentDraft($status): void
    {
        $vehicle = [
            'vehicle_id' => 1, 'make' => 'Toyota', 'model' => 'Corolla',
            'year' => 2023, 'plate_number' => 'TEST-001', 'car_type' => 'Sedan',
            'price_per_day' => '35.00', 'status' => $status
        ];
        $original = new VehiclePrototype($vehicle);
        $copy = $original->duplicate();
        $expected = array_replace($vehicle, [
            'vehicle_id' => null, 'plate_number' => '', 'status' => 'Available'
        ]);

        self::assertNotSame($original, $copy);
        self::assertSame($expected, get_object_vars($copy));
        $copy->plate_number = 'TEST-002';
        self::assertSame($vehicle, get_object_vars($original));
    }

    public static function reservationCases(): array
    {
        // Expected flags: edit, cancel, confirm, complete. Dates: past, today, future.
        $customer = [
            'Pending'   => ['0000', '0000', '1100'],
            'Confirmed' => ['0000', '0000', '1100'],
            'Cancelled' => ['0000', '0000', '0000'],
            'Completed' => ['0000', '0000', '0000']
        ];
        $staff = [
            'Pending'   => ['0100', '1110', '1110'],
            'Confirmed' => ['0001', '1101', '1100'],
            'Cancelled' => ['0000', '0000', '0000'],
            'Completed' => ['0000', '0000', '0000']
        ];
        $dates = ['2026-12-08', '2026-12-09', '2026-12-10'];
        $labels = ['past', 'today', 'future'];
        $cases = [];
        foreach (['Customer' => $customer, 'Employee' => $staff, 'Administrator' => $staff] as $role => $rules) {
            foreach ($rules as $status => $flags) {
                foreach ($dates as $i => $date) {
                    $expected = array_combine(
                        ['can_edit', 'can_cancel', 'can_confirm', 'can_complete'],
                        array_map('boolval', str_split($flags[$i]))
                    );
                    $cases["$role / $status / " . $labels[$i]] = [$role, $status, $date, $expected];
                }
            }
        }
        return $cases;
    }

    #[DataProvider('reservationCases')]
    public function testReservationRules($role, $status, $date, $expected): void
    {
        $strategy = $role == 'Customer'
            ? new CustomerReservationStrategy()
            : new StaffReservationStrategy();
        $context = new ReservationActionContext($strategy);
        self::assertSame($expected, $context->actions([
            'status' => $status, 'start_date' => $date
        ], '2026-12-09'));
    }

    public function testContextDelegatesToMockStrategy(): void
    {
        $row = ['status' => 'Pending', 'start_date' => '2026-12-10'];
        $today = '2026-12-09';
        $expected = ['can_edit' => true, 'can_cancel' => true,
            'can_confirm' => false, 'can_complete' => false];
        $mock = $this->createMock(ReservationActionStrategy::class);
        $mock->expects($this->once())->method('actions')->with($row, $today)->willReturn($expected);
        $context = new ReservationActionContext($mock);
        self::assertSame($expected, $context->actions($row, $today));
    }
}
