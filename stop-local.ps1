# stop-local.ps1 -- Stop all locally-running bookstore-cloud services
# Run from the bookstore-cloud\ directory:   .\stop-local.ps1

$pidFile = Join-Path $PSScriptRoot ".local-pids"

if (!(Test-Path $pidFile)) {
    Write-Host "No .local-pids file found. Services may not be running." -ForegroundColor Yellow
    exit 0
}

$procIds = Get-Content $pidFile | ConvertFrom-Json
$stopped = 0

foreach ($prop in $procIds.PSObject.Properties) {
    $name   = $prop.Name
    $procId = [int]$prop.Value
    try {
        $proc = Get-Process -Id $procId -ErrorAction SilentlyContinue
        if ($proc) {
            Stop-Process -Id $procId -Force
            Write-Host "Stopped $name (PID $procId)" -ForegroundColor Green
            $stopped++
        } else {
            Write-Host "$name (PID $procId) was not running" -ForegroundColor DarkGray
        }
    } catch {
        Write-Host "Could not stop $name (PID $procId): $_" -ForegroundColor Red
    }
}

Remove-Item $pidFile -Force
Write-Host ""
Write-Host "Stopped $stopped service(s). PID file removed." -ForegroundColor Cyan
