@echo off
setlocal EnableExtensions DisableDelayedExpansion
pushd "%~dp0" || (
    echo Could not open the project folder. Check that it is accessible.
    pause
    exit /b 1
)

rem Run the PowerShell section below using the Windows built-in interpreter.
rem Keep paths and configuration values out of cmd.exe command expansion.
set "RENTAL_LAUNCHER=%~f0"
powershell.exe -NoLogo -NoProfile -NonInteractive -Command "$ErrorActionPreference = 'Stop'; $text = [IO.File]::ReadAllText($env:RENTAL_LAUNCHER); & ([scriptblock]::Create(($text -split '(?m)^# BEGIN POWERSHELL', 2)[1]))"
set "result=%errorlevel%"
popd
if not "%result%"=="0" pause
exit /b %result%

# BEGIN POWERSHELL
function Find-DockerDesktop {
    $cli = Get-Command docker.exe -ErrorAction SilentlyContinue
    $locations = @(
        "$env:ProgramFiles\Docker\Docker"
        "$env:LOCALAPPDATA\Programs\DockerDesktop"
        # Support custom installations with resources\bin on PATH.
        if ($cli) { Join-Path (Split-Path $cli.Source) '..\..' }
    )
    foreach ($folder in $locations) {
        $desktop = Join-Path $folder 'Docker Desktop.exe'
        if (Test-Path -LiteralPath $desktop -PathType Leaf -ErrorAction SilentlyContinue) {
            $env:PATH = "$folder\resources\bin;$env:PATH"
            return $desktop
        }
    }
    throw 'Install Docker Desktop for Windows with Docker Compose, then run this file again.'
}

function Test-DockerEngine {
    # Limit each probe as well as the overall wait. Only the probe can be stopped.
    $probe = New-Object System.Diagnostics.Process
    $probe.StartInfo.FileName = (Get-Command docker.exe).Source
    $probe.StartInfo.Arguments = 'version --format "{{.Server.Os}}"'
    $probe.StartInfo.UseShellExecute = $false
    $probe.StartInfo.CreateNoWindow = $true
    $probe.StartInfo.RedirectStandardOutput = $true
    $probe.StartInfo.RedirectStandardError = $true
    try {
        $null = $probe.Start()
        $output = $probe.StandardOutput.ReadToEndAsync()
        $null = $probe.StandardError.ReadToEndAsync()
        if (-not $probe.WaitForExit(5000)) {
            $probe.Kill()
            return $false
        }
        if ($probe.ExitCode -ne 0) { return $false }
        if ($output.Result.Trim() -ne 'linux') {
            throw 'Switch Docker Desktop to Linux containers, then try again.'
        }
        return $true
    } finally {
        $probe.Dispose()
    }
}

function Get-AppPort {
    # Compose validates the required variables and resolves APP_PORT (default 8080).
    # Capture the rendered configuration privately because it contains passwords.
    $config = docker compose config --format json
    if ($LASTEXITCODE -ne 0) {
        throw 'Check .env against .env.example. Set DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD and MYSQL_ROOT_PASSWORD. APP_PORT is optional.'
    }
    $port = ($config -join "`n" | ConvertFrom-Json).services.app.ports[0].published
    if ($port -notmatch '^[0-9]{1,5}$' -or [int]$port -lt 1 -or [int]$port -gt 65535) {
        throw 'Set APP_PORT in .env to a number from 1 to 65535, or omit it to use 8080.'
    }
    return [int]$port
}

function Get-ServiceId($service) {
    # Include stopped containers because migrate exits after applying pending changes.
    $id = docker compose ps --all --quiet $service
    if ($LASTEXITCODE -ne 0 -or -not $id) {
        throw "Could not find the $service container. Check Docker Desktop and retry."
    }
    return $id
}

function Wait-ForApplication($port) {
    $db = Get-ServiceId db
    $migrate = Get-ServiceId migrate
    $app = Get-ServiceId app
    $timer = [Diagnostics.Stopwatch]::StartNew()
    while ($timer.Elapsed.TotalSeconds -lt 90) {
        $states = docker inspect --format '{{json .State}}' $db $migrate $app
        if ($LASTEXITCODE -ne 0) { throw 'Cannot read container status. Check Docker Desktop.' }
        $database, $migration, $web = $states | ForEach-Object { $_ | ConvertFrom-Json }
        if ($database.Status -in 'dead','exited' -or $database.Health.Status -eq 'unhealthy') {
            throw 'MySQL is unavailable. Check the db logs and verify that .env matches your existing database credentials.'
        }
        if ($migration.Status -eq 'dead' -or ($migration.Status -eq 'exited' -and $migration.ExitCode -ne 0)) {
            throw 'Database migration failed. Open the migrate logs in Docker Desktop for details.'
        }
        if ($web.Status -in 'dead','exited') {
            throw 'The application stopped. Check the app logs in Docker Desktop.'
        }
        if ($database.Health.Status -eq 'healthy' -and $migration.Status -eq 'exited' -and $web.Status -eq 'running') {
            try {
                # Apache redirects the project root to the login page.
                $response = Invoke-WebRequest -UseBasicParsing -Uri "http://127.0.0.1:$port/" -TimeoutSec 4
                if ($response.StatusCode -eq 200) { return }
            } catch {
                # Apache may still be starting. Retry until the deadline.
            }
        }
        Start-Sleep -Seconds 2
    }
    throw "Startup timed out on port $port. Check the db, migrate and app logs in Docker Desktop."
}

try {
    Write-Host 'Car Rental Management System'
    Write-Host '[1/5] Checking project files and Docker Desktop...'
    if (-not (Test-Path -LiteralPath 'docker-compose.yml' -PathType Leaf)) {
        throw 'Place start-docker.bat next to docker-compose.yml in the project folder.'
    }
    if (-not (Test-Path -LiteralPath '.env' -PathType Leaf)) {
        throw 'Copy .env.example to .env in the project folder. Fill in DB_PASSWORD and MYSQL_ROOT_PASSWORD, then run this file again.'
    }
    $desktop = Find-DockerDesktop
    if (-not (Get-Command docker.exe -ErrorAction SilentlyContinue)) {
        throw 'Docker CLI is missing. Repair Docker Desktop and reopen this file.'
    }
    docker compose version
    if ($LASTEXITCODE -ne 0) { throw 'Docker Compose is required. Install or update Docker Desktop.' }

    Write-Host '[2/5] Checking .env and the Compose configuration...'
    # Scope Compose to this project and exclude the demo profile, even if inherited.
    $env:COMPOSE_FILE = 'docker-compose.yml'
    $env:COMPOSE_ENV_FILES = '.env'
    $env:COMPOSE_PROFILES = 'default'
    $port = Get-AppPort

    Write-Host '[3/5] Waiting for the Docker Engine (up to 3 minutes)...'
    if (-not (Get-Process -Name 'Docker Desktop' -ErrorAction SilentlyContinue)) {
        Write-Host 'Starting Docker Desktop...'
        Start-Process -FilePath $desktop
    }
    $timer = [Diagnostics.Stopwatch]::StartNew()
    while (-not (Test-DockerEngine)) {
        if ($timer.Elapsed.TotalSeconds -ge 180) {
            throw 'Docker Engine did not start. Open Docker Desktop, complete any setup prompts and try again.'
        }
        Start-Sleep -Seconds 3
    }

    Write-Host '[4/5] Building and starting services. Compose will wait for MySQL and migrations...'
    docker compose up --build -d
    if ($LASTEXITCODE -ne 0) {
        throw 'Compose could not start the project. Review the error above and the db and migrate logs in Docker Desktop.'
    }

    Write-Host '[5/5] Verifying database health, migration success and HTTP access...'
    Wait-ForApplication $port
    $url = "http://localhost:$port/"
    Write-Host "Ready! Opening $url"
    try { Start-Process -FilePath $url }
    catch { throw "Could not open the browser. Open $url manually." }
} catch {
    Write-Host ""
    Write-Host "Startup error: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
exit 0
