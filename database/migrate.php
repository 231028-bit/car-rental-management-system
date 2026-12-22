<?php
// Only a command-line process can change the schema.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

try {
    // Docker keeps the migration directory next to the Apache document root.
    $root = dirname(__DIR__);
    if (!is_file($root . '/backend/config/eloquent.php')) {
        $root .= '/html';
    }
    require_once $root . '/backend/config/eloquent.php';
    require_once __DIR__ . '/MigrationRunner.php';

    echo "Running database migrations...\n";
    $runner = new MigrationRunner($capsule->getConnection());
    $results = $runner->runPendingMigrations();
    foreach ($results as $name => $status) {
        echo "[$status] $name\n";
    }
    if ($results) {
        echo count($results) . " migrations completed successfully.\n";
    } else {
        echo "No pending migrations. Database is up to date.\n";
    }
    exit(0);
} catch (Throwable $error) {
    fwrite(STDERR, "Migration failed. " . $error->getMessage() . "\n");
    exit(1);
}
