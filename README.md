# Car Rental Management System

Software Engineering Lab

## Project Description
A web-based system for managing car rentals,
vehicle reservations, and user accounts.

## User Roles
- Customer
- Employee
- Administrator

## Technologies
- Frontend: HTML5, CSS3, JavaScript, Bootstrap 5
- Backend: PHP 8.2+ (REST API), standalone Eloquent 12
- Database: MySQL
- Development: VS Code, XAMPP

## Project Structure
- frontend/: User interface
- backend/: Backend logic and REST APIs
- database/: Database schema
- docs/: Project documentation

## Install and run

Enable `pdo_mysql` and `mbstring` in PHP. From the project root, run
`composer install` with Composer 2 to install the locked dependencies and
autoload the models in `backend/models/`.

For XAMPP, start Apache and MySQL, run the migrations below, then open
`frontend/login.html` under the project URL. The default database is `car_rental_db`.
For other environments, set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and
`DB_PASSWORD` in the PHP process environment.

For Docker Compose, configure a local `.env` using `.env.example` and run
`docker compose up --build`. The image installs Composer dependencies during
the build. Open http://localhost:8080/ unless you set a different `APP_PORT`.

## Database migrations

The numbered PHP files in `database/migrations/` create and update the schema.
Create the configured database if it does not exist. With XAMPP, run this
command from the project root in PowerShell.

```powershell
& C:\xampp\php\php.exe database/migrate.php
```

Use `php database/migrate.php` if PHP is on your PATH. Docker Compose runs
the same command automatically after MySQL is ready. The app and optional
demo seeder wait for it to succeed.

The `migrations` table records each completed filename, batch and execution
time. Repeated runs skip recorded files. A matching legacy schema is verified
and adopted with its data intact. If validation fails, inspect the reported
mismatch before retrying. MySQL can commit partial schema changes.

For a future change, add a numbered file such as `004_add_index.php` following
the existing `up(Builder $schema)` format, then rerun the command. Leave applied
files unchanged. The SQL export is a legacy reference. Only the optional
`database/seed_demo.php` script inserts demo data.
