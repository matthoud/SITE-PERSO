# Lancement local du portail (Windows + WAMP).
#   .\scripts\dev.ps1              démarre MariaDB, le serveur PHP et Vite
#   .\scripts\dev.ps1 artisan ...  lance une commande artisan avec le bon PHP
#                                  ex. .\scripts\dev.ps1 artisan portal:create-admin

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$php = 'C:\wamp64\bin\php\php8.3.6'
$mariadb = 'C:\wamp64\bin\mariadb\mariadb11.3.2'

# Le PHP du PATH (C:\php) n'a pas le pilote MariaDB : on place celui de WAMP devant.
$env:Path = "$php;C:\Program Files\nodejs;$env:Path"
Set-Location $root

# MariaDB sur le port 3307, démarré seulement s'il ne tourne pas déjà.
if (-not (Get-NetTCPConnection -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue)) {
    Write-Host 'Démarrage de MariaDB (port 3307)...'
    Start-Process -WindowStyle Hidden -FilePath "$mariadb\bin\mariadbd.exe" -ArgumentList @(
        '--no-defaults', "--basedir=$mariadb", "--datadir=$mariadb\data", '--port=3307',
        '--bind-address=127.0.0.1', '--character-set-server=utf8mb4', '--collation-server=utf8mb4_unicode_ci'
    )
    for ($i = 0; $i -lt 20 -and -not (Get-NetTCPConnection -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue); $i++) {
        Start-Sleep -Milliseconds 500
    }
}

if ($args.Count -gt 0 -and $args[0] -eq 'artisan') {
    $rest = @($args | Select-Object -Skip 1)
    & "$php\php.exe" artisan @rest
    exit $LASTEXITCODE
}

# Serveur PHP et Vite dans deux fenêtres ; les fermer arrête le site.
Start-Process powershell -ArgumentList '-NoExit', '-Command', "`$env:Path='$env:Path'; Set-Location '$root'; php artisan serve --host=127.0.0.1 --port=8000"
Start-Process powershell -ArgumentList '-NoExit', '-Command', "`$env:Path='$env:Path'; Set-Location '$root'; npm run dev"

Write-Host ''
Write-Host 'Site : http://127.0.0.1:8000'
Write-Host 'MariaDB reste lancé en arrière-plan (arrêt : Stop-Process -Name mariadbd).'
