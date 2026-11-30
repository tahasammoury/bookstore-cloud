# start-local.ps1 -- Start all bookstore-cloud services using PHP built-in server (no Docker)
# Run from the bookstore-cloud\ directory:   .\start-local.ps1
# Stop with:                                  .\stop-local.ps1

$ErrorActionPreference = "Stop"

$Root  = $PSScriptRoot
$PHP   = "C:\xampp\php\php.exe"
$MySQL = "C:\xampp\mysql\bin\mysql.exe"

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Bookstore Cloud - Local Startup" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# -- 1. Verify tools -----------------------------------------------------------
if (!(Test-Path $PHP))   { Write-Error "PHP not found at $PHP. Install XAMPP."; exit 1 }
if (!(Test-Path $MySQL)) { Write-Error "MySQL not found at $MySQL. Start XAMPP MySQL."; exit 1 }

# -- 2. Load .env --------------------------------------------------------------
$EnvFile = Join-Path $Root ".env"
if (!(Test-Path $EnvFile)) { Write-Error ".env not found -- copy .env.example to .env first."; exit 1 }

$EnvVars = @{}
Get-Content $EnvFile | ForEach-Object {
    $line = $_.Trim()
    if ($line -eq "" -or $line.StartsWith("#")) { return }
    $idx = $line.IndexOf("=")
    if ($idx -lt 0) { return }
    $k = $line.Substring(0, $idx).Trim()
    $v = $line.Substring($idx + 1).Trim()
    $EnvVars[$k] = $v
}

function Get-EnvVal([string]$Key, [string]$Default) {
    if ($EnvVars.ContainsKey($Key) -and $EnvVars[$Key] -ne "") {
        return $EnvVars[$Key]
    }
    return $Default
}

$JWT_SECRET         = Get-EnvVal "JWT_SECRET"         "bookstore-cloud-dev-jwt-secret-change-me"
$PAYMENT_MODE       = Get-EnvVal "PAYMENT_MODE"       "mock"
$MAIL_MODE          = Get-EnvVal "MAIL_MODE"          "log"
$SMTP_HOST          = Get-EnvVal "SMTP_HOST"          "smtp.gmail.com"
$SMTP_PORT          = Get-EnvVal "SMTP_PORT"          "587"
$SMTP_USER          = Get-EnvVal "SMTP_USER"          ""
$SMTP_PASS          = Get-EnvVal "SMTP_PASS"          ""
$SMTP_FROM_EMAIL    = Get-EnvVal "SMTP_FROM_EMAIL"    "noreply@bookstore.local"
$SMTP_FROM_NAME     = Get-EnvVal "SMTP_FROM_NAME"     "Bookstore"
$ADMIN_NOTIFY_EMAIL = Get-EnvVal "ADMIN_NOTIFY_EMAIL" "admin@bookstore.local"
$STRIPE_SECRET_KEY  = Get-EnvVal "STRIPE_SECRET_KEY"  ""

# -- 3. Import database schemas ------------------------------------------------
Write-Host "[1/3] Importing database schemas into XAMPP MariaDB..." -ForegroundColor Yellow

$schemas = @(
    @{ file = "db\01_user_db.sql";    name = "user_db"    },
    @{ file = "db\02_catalog_db.sql"; name = "catalog_db" },
    @{ file = "db\03_cart_db.sql";    name = "cart_db"    },
    @{ file = "db\04_order_db.sql";   name = "order_db"   }
)

foreach ($s in $schemas) {
    $sqlFile = Join-Path $Root $s.file
    Write-Host "   -> Importing $($s.name) from $($s.file) ..." -NoNewline
    $cmdLine = "`"$MySQL`" -u root < `"$sqlFile`""
    $result = cmd /c $cmdLine 2>&1
    if ($LASTEXITCODE -ne 0) {
        Write-Host " FAILED" -ForegroundColor Red
        Write-Host $result
        Write-Warning "Continuing despite error -- ensure XAMPP MySQL is running."
    } else {
        Write-Host " OK" -ForegroundColor Green
    }
}

# -- 4. Build common environment block -----------------------------------------
$commonEnv = @{
    DB_HOST            = "127.0.0.1"
    DB_PORT            = "3306"
    DB_USER            = "root"
    DB_PASS            = ""
    JWT_SECRET         = $JWT_SECRET
    PAYMENT_MODE       = $PAYMENT_MODE
    MAIL_MODE          = $MAIL_MODE
    SMTP_HOST          = $SMTP_HOST
    SMTP_PORT          = $SMTP_PORT
    SMTP_USER          = $SMTP_USER
    SMTP_PASS          = $SMTP_PASS
    SMTP_FROM_EMAIL    = $SMTP_FROM_EMAIL
    SMTP_FROM_NAME     = $SMTP_FROM_NAME
    ADMIN_NOTIFY_EMAIL = $ADMIN_NOTIFY_EMAIL
    STRIPE_SECRET_KEY  = $STRIPE_SECRET_KEY
}

# -- 5. Start each service -----------------------------------------------------
Write-Host ""
Write-Host "[2/3] Starting PHP built-in servers..." -ForegroundColor Yellow

$services = @(
    @{
        name   = "user-service"
        dir    = "services\user-service"
        port   = 8001
        envAdd = @{ DB_NAME = "user_db" }
    },
    @{
        name   = "catalog-service"
        dir    = "services\catalog-service"
        port   = 8002
        envAdd = @{
            DB_NAME    = "catalog_db"
            IMAGES_DIR = Join-Path $Root "shared\images"
            BOOKS_DIR  = Join-Path $Root "shared\books"
        }
    },
    @{
        name   = "cart-service"
        dir    = "services\cart-service"
        port   = 8003
        envAdd = @{ DB_NAME = "cart_db" }
    },
    @{
        name   = "order-service"
        dir    = "services\order-service"
        port   = 8004
        envAdd = @{
            DB_NAME             = "order_db"
            CATALOG_SERVICE_URL = "http://127.0.0.1:8002"
            CART_SERVICE_URL    = "http://127.0.0.1:8003"
            NOTIFY_SERVICE_URL  = "http://127.0.0.1:8005"
        }
    },
    @{
        name   = "notification-service"
        dir    = "services\notification-service"
        port   = 8005
        envAdd = @{}
    }
)

$procIds = @{}

foreach ($svc in $services) {
    $svcDir = Join-Path $Root $svc.dir
    $addr   = "127.0.0.1:$($svc.port)"

    $allEnv = $commonEnv.Clone()
    foreach ($kv in $svc.envAdd.GetEnumerator()) { $allEnv[$kv.Key] = $kv.Value }

    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName         = $PHP
    $psi.Arguments        = "-S $addr index.php"
    $psi.WorkingDirectory = $svcDir
    $psi.UseShellExecute  = $false
    $psi.CreateNoWindow   = $false

    foreach ($kv in $allEnv.GetEnumerator()) {
        $psi.EnvironmentVariables[$kv.Key] = $kv.Value
    }

    $proc = [System.Diagnostics.Process]::Start($psi)
    $procIds[$svc.name] = $proc.Id
    Write-Host "   -> $($svc.name) PID=$($proc.Id)  listening on http://$addr" -ForegroundColor Green
}

# -- 6. Start web-ui -----------------------------------------------------------
$webPort = 8000
$webDir  = Join-Path $Root "web-ui"
$webEnv  = @{
    USER_SERVICE_URL    = "http://127.0.0.1:8001"
    CATALOG_SERVICE_URL = "http://127.0.0.1:8002"
    CART_SERVICE_URL    = "http://127.0.0.1:8003"
    ORDER_SERVICE_URL   = "http://127.0.0.1:8004"
    NOTIFY_SERVICE_URL  = "http://127.0.0.1:8005"
    JWT_SECRET          = $JWT_SECRET
    PAYMENT_MODE        = $PAYMENT_MODE
    BOOKS_DIR           = Join-Path $Root "shared\books"
}

$psi = New-Object System.Diagnostics.ProcessStartInfo
$psi.FileName         = $PHP
$psi.Arguments        = "-S 127.0.0.1:$webPort router.php"
$psi.WorkingDirectory = $webDir
$psi.UseShellExecute  = $false
$psi.CreateNoWindow   = $false
foreach ($kv in $webEnv.GetEnumerator()) { $psi.EnvironmentVariables[$kv.Key] = $kv.Value }

$webProc = [System.Diagnostics.Process]::Start($psi)
$procIds["web-ui"] = $webProc.Id
Write-Host "   -> web-ui      PID=$($webProc.Id)  listening on http://127.0.0.1:$webPort" -ForegroundColor Green

# -- 7. Save PIDs for stop script ----------------------------------------------
$pidFile = Join-Path $Root ".local-pids"
$procIds | ConvertTo-Json | Set-Content $pidFile
Write-Host ""
Write-Host "[3/3] PIDs saved to .local-pids" -ForegroundColor DarkGray
Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  All services started!" -ForegroundColor Green
Write-Host ""
Write-Host "  User site:   http://127.0.0.1:8000"
Write-Host "  Admin panel: http://127.0.0.1:8000/admin-panel"
Write-Host ""
Write-Host "  Stop with:   .\stop-local.ps1"
Write-Host "========================================" -ForegroundColor Cyan
