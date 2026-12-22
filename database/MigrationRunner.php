<?php
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

// Apply numbered schema changes using only the supplied connection.
class MigrationRunner
{
    private const INITIAL = [
        '001_create_users_table' => 'users',
        '002_create_vehicles_table' => 'vehicles',
        '003_create_reservations_table' => 'reservations',
    ];

    private Builder $schema;

    // Use the same database for schema changes and migration records.
    public function __construct(private Connection $db)
    {
        if (!$db->getDatabaseName() || $db->scalar('SELECT DATABASE()') !== $db->getDatabaseName()) {
            throw new RuntimeException('The active database does not match the configured connection.');
        }
        $this->schema = $db->getSchemaBuilder();
    }

    // Keep migration history separate from application data.
    private function createMigrationsTable(): void
    {
        $this->schema->create('migrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('migration', 191)->unique();
            $table->integer('batch');
            $table->dateTime('executed_at')->useCurrent();
        });
    }

    // Run pending files in numeric order and return their results.
    public function runPendingMigrations(): array
    {
        $files = glob(__DIR__ . '/migrations/[0-9]*_*.php');
        if (!$files) {
            throw new RuntimeException('No migration files found.');
        }
        // Compare the numeric prefixes even when filenames use different padding.
        usort($files, fn ($a, $b) => (int) basename($a) <=> (int) basename($b));

        $tracked = $this->schema->hasTable('migrations');
        if ($tracked && (!$this->schema->hasColumns('migrations', ['id', 'migration', 'batch', 'executed_at'])
            || !$this->schema->hasIndex('migrations', ['migration'], 'unique'))) {
            throw new RuntimeException('Incompatible migrations tracking table.');
        }
        $history = $this->db->table('migrations');
        $applied = $tracked ? $history->pluck('migration')->all() : [];

        // Check the entire legacy schema before recording any initial migration.
        $existing = $this->validateExistingSchema($applied);
        if (!$tracked) {
            $this->createMigrationsTable();
        }

        $batch = (int) $history->max('batch') + 1;
        $results = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $applied, true)) {
                continue;
            }

            try {
                if (in_array($name, $existing, true)) {
                    $results[$name] = 'Adopted';
                } else {
                    $migration = require $file;
                    $migration->up($this->schema);
                    $results[$name] = 'OK';
                }

                // Record success only after the change or baseline check.
                $history->insert(['migration' => $name, 'batch' => $batch]);
            } catch (Throwable $error) {
                // MySQL may already have committed part of the schema change.
                throw new RuntimeException("Stopped at $name. Check the schema before retrying. " . $error->getMessage(), 0, $error);
            }
        }
        return $results;
    }

    // Adopt a complete legacy database or resume a tracked initial batch.
    private function validateExistingSchema(array $applied): array
    {
        // Later migrations may change the original tables.
        if (!array_diff(array_keys(self::INITIAL), $applied)) {
            return [];
        }

        // Limit metadata checks to the selected database.
        $tables = array_column($this->schema->getTables($this->db->getDatabaseName()), null, 'name');
        $existing = array_intersect(self::INITIAL, array_keys($tables));
        foreach (self::INITIAL as $name => $table) {
            if (!isset($existing[$name])) {
                if ((!$applied && $existing) || in_array($name, $applied, true)) {
                    throw new RuntimeException("Incomplete database. Missing table $table.");
                }
                continue;
            }
            if ($tables[$table]['engine'] !== 'InnoDB'
                || ($table === 'users' && $tables[$table]['collation'] !== 'utf8mb4_general_ci')) {
                throw new RuntimeException("Incompatible engine or collation for $table.");
            }
            $this->validateColumns($table);
            $this->validateKeys($table);
        }
        return array_keys($existing);
    }

    // Check the original types, defaults, nullable phone and signed IDs.
    private function validateColumns(string $table): void
    {
        $types = [
            'users' => [
                'user_id' => 'int', 'name' => 'varchar(100)', 'email' => 'varchar(150)',
                'password' => 'varchar(255)', 'phone' => 'varchar(20)',
                'role' => "enum('Customer','Employee','Administrator')",
            ],
            'vehicles' => [
                'vehicle_id' => 'int', 'make' => 'varchar(50)', 'model' => 'varchar(50)',
                'year' => 'int', 'plate_number' => 'varchar(30)', 'car_type' => 'varchar(50)',
                'price_per_day' => 'decimal(10,2)', 'status' => "enum('Available','Maintenance','Unavailable')",
            ],
            'reservations' => [
                'reservation_id' => 'int', 'customer_id' => 'int', 'vehicle_id' => 'int',
                'start_date' => 'date', 'end_date' => 'date', 'created_at' => 'datetime',
                'status' => "enum('Pending','Confirmed','Cancelled','Completed')",
            ],
        ];
        $defaults = [
            'users.role' => 'Customer', 'vehicles.status' => 'Available',
            'reservations.status' => 'Pending', 'reservations.created_at' => 'CURRENT_TIMESTAMP',
        ];
        $columns = array_column($this->schema->getColumns($table), null, 'name');
        foreach ($types[$table] as $name => $type) {
            if (!isset($columns[$name])) {
                throw new RuntimeException("Missing column $table.$name.");
            }
            $column = $columns[$name];
            // MariaDB includes integer display widths and quotes string defaults.
            $actual = preg_replace('/^int\\(\\d+\\)$/', 'int', $column['type']);
            $default = $column['default'];
            if ($default === 'NULL') {
                $default = null;
            } elseif ($default !== null) {
                $default = trim($default, "'");
                if (strtoupper($default) === 'CURRENT_TIMESTAMP()') {
                    $default = 'CURRENT_TIMESTAMP';
                }
            }
            if ($actual !== $type || $column['nullable'] !== ($name === 'phone')
                || $column['auto_increment'] !== ($name === array_key_first($types[$table]))
                || $default !== ($defaults["$table.$name"] ?? null)
                || $column['generation'] !== null
                || ($table === 'users' && $column['collation'] && $column['collation'] !== 'utf8mb4_general_ci')) {
                throw new RuntimeException("Incompatible column $table.$name. Check its type, default and attributes.");
            }
        }
        if (count($columns) !== count($types[$table])) {
            throw new RuntimeException("Unexpected columns in $table.");
        }
    }

    // Verify the primary keys, unique values, search indexes and foreign key rules.
    private function validateKeys(string $table): void
    {
        $indexes = [
            'users' => ['primary' => ['user_id'], 'email' => ['email']],
            'vehicles' => ['primary' => ['vehicle_id'], 'plate_number' => ['plate_number']],
            'reservations' => [
                'primary' => ['reservation_id'],
                'idx_reservation_customer' => ['customer_id'],
                'idx_reservation_vehicle_dates' => ['vehicle_id', 'start_date', 'end_date', 'status'],
            ],
        ];
        $actual = array_column($this->schema->getIndexes($table), null, 'name');
        foreach ($indexes[$table] as $name => $columns) {
            $unique = $name === 'primary' || $table !== 'reservations';
            if (!isset($actual[$name]) || $actual[$name]['columns'] !== $columns || $actual[$name]['unique'] !== $unique) {
                throw new RuntimeException("Missing or incompatible index $table.$name.");
            }
        }
        if (count($actual) !== count($indexes[$table])) {
            throw new RuntimeException("Unexpected indexes in $table.");
        }

        $keys = array_column($this->schema->getForeignKeys($table), null, 'name');
        $expected = $table === 'reservations' ? [
            'fk_reservation_customer' => ['customer_id', 'users', 'user_id'],
            'fk_reservation_vehicle' => ['vehicle_id', 'vehicles', 'vehicle_id'],
        ] : [];
        foreach ($expected as $name => [$column, $parent, $id]) {
            $key = $keys[$name] ?? null;
            if (!$key || $key['columns'] !== [$column] || $key['foreign_table'] !== $parent
                || $key['foreign_schema'] !== $this->db->getDatabaseName() || $key['foreign_columns'] !== [$id]
                || $key['on_update'] !== 'cascade' || !in_array($key['on_delete'], ['restrict', 'no action'], true)) {
                throw new RuntimeException("Missing or incompatible foreign key $name.");
            }
        }
        if (count($keys) !== count($expected)) {
            throw new RuntimeException("Unexpected foreign keys in $table.");
        }
    }
}
