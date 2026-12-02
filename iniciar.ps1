param(
    [ValidateRange(1,65535)][int]$Puerto = 8000,
    [switch]$SoloSemillas
)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
try {
    $caithPhpCommand = Get-Command php -ErrorAction SilentlyContinue
    $caithPhp = if (Test-Path 'C:/xampp/php/php.exe') { 'C:/xampp/php/php.exe' } elseif ($caithPhpCommand) { $caithPhpCommand.Source } else { throw 'Instala PHP 8.2+ o XAMPP antes de continuar.' }
    $env:PATH = "$(Split-Path $caithPhp);$env:PATH"
    foreach ($caithDirectory in @('storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','bootstrap/cache')) {
        New-Item -ItemType Directory -Path $caithDirectory -Force | Out-Null
    }
    if (!(Test-Path '.env')) { Copy-Item '.env.example' '.env'; Write-Host 'Configuración inicial creada en .env.' }
    if (!(Test-Path 'vendor/autoload.php')) {
        $caithComposer = Get-Command composer -ErrorAction SilentlyContinue
        if (!$caithComposer) { throw 'Falta Composer. Instálalo y vuelve a ejecutar este comando.' }
        & $caithComposer.Source install --no-interaction --prefer-dist
        if ($LASTEXITCODE -ne 0) { throw 'Composer no pudo instalar las dependencias. Revisa el mensaje anterior.' }
    }
    # Only start the known local XAMPP MySQL service; never change remote services.
    $caithEnv = @{}
    Get-Content '.env' | ForEach-Object {
        if ($_ -match '^\s*(DB_CONNECTION|DB_HOST|DB_PORT)\s*=\s*(.*?)\s*$') { $caithEnv[$matches[1]] = $matches[2].Trim('"', "'") }
    }
    if ($caithEnv['DB_CONNECTION'] -eq 'mysql' -and $caithEnv['DB_HOST'] -in @('127.0.0.1','localhost') -and (!$caithEnv['DB_PORT'] -or $caithEnv['DB_PORT'] -eq '3306') -and (Test-Path 'C:/xampp/mysql/bin/mysqld.exe')) {
        $caithSocket = [Net.Sockets.TcpClient]::new()
        try { $caithSocket.Connect('127.0.0.1',3306); $caithMysqlReady = $true } catch { $caithMysqlReady = $false } finally { $caithSocket.Dispose() }
        if (!$caithMysqlReady) {
            Write-Host 'Iniciando MySQL de XAMPP...'
            Start-Process 'C:/xampp/mysql/bin/mysqld.exe' -ArgumentList '--defaults-file=C:/xampp/mysql/bin/my.ini','--standalone' -WorkingDirectory 'C:/xampp' -WindowStyle Hidden
            for ($caithAttempt=0; $caithAttempt -lt 30; $caithAttempt++) {
                Start-Sleep -Milliseconds 500
                $caithSocket = [Net.Sockets.TcpClient]::new()
                try { $caithSocket.Connect('127.0.0.1',3306); $caithMysqlReady = $true } catch { $caithMysqlReady = $false } finally { $caithSocket.Dispose() }
                if ($caithMysqlReady) { break }
            }
            if (!$caithMysqlReady) { throw 'MySQL no arrancó. Revisa su registro desde XAMPP y vuelve a intentar.' }
        }
    }
    & $caithPhp artisan config:clear
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo limpiar la configuración anterior de Laravel.' }
    $caithArguments = @('artisan','caith:demo',"--port=$Puerto")
    if ($SoloSemillas) { $caithArguments += '--solo-semillas' }
    & $caithPhp @caithArguments
    exit $LASTEXITCODE
} catch {
    Write-Host $_.Exception.Message -ForegroundColor Red
    exit 1
}
