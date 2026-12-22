# Automated tests

The suite uses PHPUnit with the PHP CLI bundled with XAMPP. The two design
patterns are tested directly in `tests/Unit`. The integration suite calls the
actual PHP endpoints over HTTP and checks records in a real MariaDB/MySQL
instance. Login uses a PHP session cookie, not a JWT.

## Run locally (Windows / PowerShell)

Use PHP 8.2+ with `mbstring` and Composer 2. From the repository root,
with XAMPP MySQL running and the default local
connection (`localhost`, `root`, empty password), run:

```powershell
$php = 'C:\xampp\php\php.exe'
composer install
$version = [int](& $php -r "echo PHP_VERSION_ID;")
$major = if ($version -ge 80400) { 13 } elseif ($version -ge 80300) { 12 } elseif ($version -ge 80200) { 11 } else { throw 'PHP 8.2 or later is required for Eloquent 12.' }
$phpunit = "$env:USERPROFILE\Downloads\phpunit.phar"
Invoke-WebRequest -Uri "https://phar.phpunit.de/phpunit-$major.phar" -OutFile $phpunit
& $php $phpunit --version
```

PHPUnit requires its standard PHP extensions; the integration tests additionally
require `pdo_mysql` and `curl`. Check `& $php -m` if an extension is missing.
The PHAR is kept outside the repository. See https://phpunit.de/verify.html for
release verification and https://phpunit.de/supported-versions.html for PHP compatibility.

```powershell
& $php $phpunit --testsuite Unit --testdox --log-junit "$env:USERPROFILE\Downloads\rental-unit-results.xml"
& $php $phpunit --testsuite Integration --testdox --log-junit "$env:USERPROFILE\Downloads\rental-integration-results.xml"
```

Expected suite sizes: 40 unit cases and 19 integration cases. Passing results
must be obtained by actually running the suite; the older manual test report is
not a substitute for this automated evidence.

## Coverage

- Unit: 3 Prototype cases (one per vehicle status), 36 Strategy rule combinations
  (three roles, four statuses, three pickup-date conditions), and 1 mock-based
  context-delegation test. Neither pattern requires a database or network in
  unit tests. The mock replaces the Strategy collaborator; external services
  are not used by these units and therefore do not need mocks.
- Integration: login and session, unauthenticated requests (401), unauthorized
  role requests (403), vehicle CRUD, Prototype draft and persistence, reservation
  lifecycle and overlapping dates, Strategy permission and ownership checks,
  staff confirmation and completion rules. `OrmTest.php` also checks model
  relationships, hidden passwords, account management and availability.
  `MigrationTest.php` checks keys, migration history, repeat runs, schema
  adoption, incompatible databases and pending batches.

## Database isolation

The integration tests create a fresh database named `car_rental_test_` plus a
random suffix. They pass its PDO connection directly to Illuminate and run
`MigrationRunner` before inserting fictional users and vehicles. No SQL export
or manual migration command is required. Each migration test gets its own
disposable database. API and ORM tests start a PHP server bound to loopback.
Tests drop only the database they created when they finish normally.
They never intentionally connect the test server to `car_rental_db` or send
requests to the existing Apache application. A unique fixture login confirms
that the test server uses the test database before authenticated mutations.

The test server supplies `RENTAL_TEST_DB` automatically. Only the PHP CLI
server accepts this override. Direct model tests use the fixture PDO connection.
If a run is forcibly terminated, a disposable test database or PHP test server
may remain; inspect these before removing them. Never delete `car_rental_db`.
