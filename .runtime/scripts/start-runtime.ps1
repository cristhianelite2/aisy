$ErrorActionPreference = 'Stop'

$RuntimeRoot = Split-Path -Parent $PSScriptRoot
$PgCtl = Join-Path $RuntimeRoot 'pgsql\bin\pg_ctl.exe'
$PgData = Join-Path $RuntimeRoot 'pgsql-data'
$PgLog = Join-Path $RuntimeRoot 'pgsql.log'
$VenvPy = Join-Path $RuntimeRoot 'odoo-venv\Scripts\python.exe'
$OdooBin = Join-Path $RuntimeRoot 'odoo\odoo-bin'
$OdooConf = Join-Path $RuntimeRoot 'odoo.conf'
$WaDir = Join-Path $RuntimeRoot 'wa-gateway'
$WaLog = Join-Path $WaDir 'wa-gateway.log'

function Test-Port([int]$port) {
    return [bool](Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)
}

# 1. Start PostgreSQL (:5439)
if (-not (Test-Port 5439)) {
    Write-Host "Starting PostgreSQL (:5439)..." -ForegroundColor Cyan
    & $PgCtl -D $PgData -l $PgLog -o "-p 5439" start | Out-Null
    for ($i = 0; $i -lt 15; $i++) {
        if (Test-Port 5439) { break }
        Start-Sleep -Seconds 1
    }
}

# 2. Start Odoo 17 (:8069)
if (-not (Test-Port 8069)) {
    Write-Host "Starting Odoo 17 (:8069)..." -ForegroundColor Cyan
    Start-Process -FilePath $VenvPy -ArgumentList @($OdooBin, '-c', $OdooConf) -WorkingDirectory $RuntimeRoot -WindowStyle Hidden | Out-Null
    for ($i = 0; $i -lt 30; $i++) {
        if (Test-Port 8069) { break }
        Start-Sleep -Seconds 1
    }
}

# 3. Start WhatsApp QR Gateway (:8085)
if (-not (Test-Port 8085)) {
    Write-Host "Starting WhatsApp QR Gateway (:8085)..." -ForegroundColor Cyan
    $vbs = Join-Path $env:TEMP 'aisy-wa-gateway.vbs'
    Set-Content -LiteralPath $vbs -Encoding ASCII -Value @"
Set shell = CreateObject("WScript.Shell")
shell.CurrentDirectory = "$WaDir"
shell.Run "cmd.exe /d /c ""node server.js >> """"$WaLog"""" 2>&1""", 0, False
"@
    Start-Process -FilePath 'wscript.exe' -ArgumentList "`"$vbs`"" -WorkingDirectory $WaDir | Out-Null
    for ($i = 0; $i -lt 15; $i++) {
        if (Test-Port 8085) { break }
        Start-Sleep -Seconds 1
    }
}

# 4. Queue worker (análisis de sitios de prospectos), reiniciado cada hora para liberar memoria
$AppRoot = Split-Path -Parent $RuntimeRoot
$Artisan = Join-Path $AppRoot 'artisan'
$Php = 'D:\Apps\xampp\php\php.exe'
if (-not (Test-Path -LiteralPath $Php)) { $Php = (Get-Command php -ErrorAction SilentlyContinue).Source }
$worker = Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" | Where-Object { $_.CommandLine -match 'aisy\\artisan.*queue:work' }
if (-not $worker -and $Php) {
    Write-Host "Starting queue worker..." -ForegroundColor Cyan
    $WorkerLog = Join-Path $AppRoot 'storage\logs\worker.log'
    $cmd = "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -Command `"while (`$true) { & '$Php' '$Artisan' queue:work --sleep=3 --tries=1 --max-time=3600 --memory=512 *>> '$WorkerLog'; Start-Sleep -Seconds 2 }`""
    (New-Object -ComObject WScript.Shell).Run($cmd, 0, $false) | Out-Null
}

& (Join-Path $PSScriptRoot 'status-runtime.ps1')
