<?php
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Builder;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/ApiTest.php';

// Check migrations without opening the application database.
final class MigrationTest extends TestCase
{
    use TemporaryRentalDatabase;

    private const INITIAL = [
        '001_create_users_table',
        '002_create_vehicles_table',
        '003_create_reservations_table',
    ];

    private MySqlConnection $connection;
    private Builder $schema;
    private MigrationRunner $runner;

    // Give each scenario its own empty database.
    protected function setUp(): void
    {
        $this->connection = self::createTestDatabase();
        $this->schema = $this->connection->getSchemaBuilder();
        $this->runner = new MigrationRunner($this->connection);
    }

    // Remove only this scenario's temporary database.
    protected function tearDown(): void
    {
        self::removeTestDatabase();
    }

    // Create the original tables without any migration history.
    private function createLegacySchema(): void
    {
        foreach (self::INITIAL as $name) {
            $migration = require __DIR__ . "/../../database/migrations/$name.php";
            $migration->up($this->schema);
        }
        $this->connection->table('users')->insert([
            'name' => 'Fixture', 'email' => 'legacy@example.test', 'password' => 'fixture',
        ]);
    }

    // Check the selected database, empty tables and first batch.
    public function testEmptyDatabaseAndHistory(): void
    {
        self::assertSame(self::$database, $this->connection->scalar('SELECT DATABASE()'));
        self::assertMatchesRegularExpression('/^car_rental_test_[a-f0-9]{12}$/D', self::$database);
        $results = $this->runner->runPendingMigrations();
        self::assertSame(self::INITIAL, array_keys($results));
        foreach (['users', 'vehicles', 'reservations'] as $table) {
            self::assertTrue($this->schema->hasTable($table));
            self::assertSame(0, $this->connection->table($table)->count());
        }
        self::assertTrue($this->schema->hasColumns('migrations', ['id', 'migration', 'batch', 'executed_at']));
        self::assertTrue($this->schema->hasIndex('migrations', ['migration'], 'unique'));
        $history = $this->connection->table('migrations')->where('batch', 1)->whereNotNull('executed_at');
        self::assertSame(self::INITIAL, $history->orderBy('id')->pluck('migration')->all());
    }

    // Check the signed IDs, unique fields and reservation links.
    public function testKeysAndIndexes(): void
    {
        $this->runner->runPendingMigrations();
        foreach (['users' => 'user_id', 'vehicles' => 'vehicle_id', 'reservations' => 'reservation_id'] as $table => $id) {
            self::assertTrue($this->schema->hasIndex($table, [$id], 'primary'));
            self::assertStringNotContainsString('unsigned', $this->schema->getColumnType($table, $id, true));
        }
        self::assertTrue($this->schema->hasIndex('users', ['email'], 'unique'));
        self::assertTrue($this->schema->hasIndex('vehicles', ['plate_number'], 'unique'));
        self::assertTrue($this->schema->hasIndex('reservations', ['vehicle_id', 'start_date', 'end_date', 'status']));
        $keys = array_column($this->schema->getForeignKeys('reservations'), null, 'name');
        self::assertCount(2, $keys);
        foreach (['customer' => ['users', 'user_id'], 'vehicle' => ['vehicles', 'vehicle_id']] as $name => [$parent, $id]) {
            $key = $keys['fk_reservation_' . $name];
            self::assertSame([$name . '_id'], $key['columns']);
            self::assertSame($parent, $key['foreign_table']);
            self::assertSame([$id], $key['foreign_columns']);
            self::assertSame('cascade', $key['on_update']);
            self::assertContains($key['on_delete'], ['restrict', 'no action']);
        }
    }

    // Repeated runs must preserve both business rows and migration history.
    public function testRepeatedRunKeepsRecords(): void
    {
        $this->runner->runPendingMigrations();
        $users = $this->connection->table('users');
        $users->insert(['name' => 'Fixture', 'email' => 'keep@example.test', 'password' => 'fixture']);
        $before = $users->first();
        $history = $this->connection->table('migrations')->orderBy('id');
        $rows = $history->get()->all();
        self::assertSame([], $this->runner->runPendingMigrations());
        self::assertEquals($rows, $history->get()->all());
        self::assertEquals([$before], $users->get()->all());
    }

    // A matching populated database can be adopted without recreating tables.
    public function testExistingSchemaIsAdopted(): void
    {
        $this->createLegacySchema();
        $users = $this->connection->table('users');
        $before = $users->get()->all();
        self::assertSame(array_fill_keys(self::INITIAL, 'Adopted'), $this->runner->runPendingMigrations());
        self::assertEquals($before, $users->get()->all());
        self::assertSame([], $this->runner->runPendingMigrations());
    }

    // Stop before recording any part of an incompatible baseline.
    public function testIncompatibleSchemaKeepsExistingData(): void
    {
        $this->createLegacySchema();
        self::$db->exec('ALTER TABLE vehicles MODIFY price_per_day DECIMAL(10,1) NOT NULL');
        try {
            $this->runner->runPendingMigrations();
            self::fail('The incompatible decimal scale was accepted.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('vehicles.price_per_day', $error->getMessage());
        }
        self::assertFalse($this->schema->hasTable('migrations'));
        self::assertSame('legacy@example.test', $this->connection->table('users')->value('email'));
    }

    // An untracked partial schema is not an empty database.
    public function testIncompleteSchemaIsRejected(): void
    {
        $migration = require __DIR__ . '/../../database/migrations/001_create_users_table.php';
        $migration->up($this->schema);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing table vehicles');
        $this->runner->runPendingMigrations();
    }

    // Simulate a tracked batch that stopped before creating reservations.
    public function testPendingMigrationUsesNextBatch(): void
    {
        $this->runner->runPendingMigrations();
        $this->schema->drop('reservations');
        $history = $this->connection->table('migrations');
        $history->where('migration', self::INITIAL[2])->delete();
        self::assertSame([self::INITIAL[2] => 'OK'], $this->runner->runPendingMigrations());
        self::assertSame(2, (int) $history->value('batch'));
        self::assertTrue($this->schema->hasTable('reservations'));
    }
}
