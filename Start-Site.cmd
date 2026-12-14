@echo off
setlocal
cd /d "%~dp0"
set "DB_ROOT=%~dp0..\..\work\mariadb"
set "DB_EXE=%DB_ROOT%\mariadb-11.4.14-winx64\bin\mariadbd.exe"

where php >nul 2>&1
if errorlevel 1 (
    echo PHP is not available in PATH.
    goto failed
)

call php -r "exit(@fsockopen('127.0.0.1', 33077, $errno, $error, 0.5) ? 0 : 1);"
if errorlevel 1 (
    if not exist "%DB_EXE%" goto failed
    start "Game Sessions MariaDB" /b "%DB_EXE%" --no-defaults --datadir="%DB_ROOT%\data" --bind-address=127.0.0.1 --port=33077 --console > "%DB_ROOT%\site-db.log" 2>&1
)

call php -r "for ($i=0; $i<25; $i++) { if (@fsockopen('127.0.0.1', 33077, $errno, $error, 0.2)) { exit(0); } usleep(200000); } exit(1);"
if errorlevel 1 (
    echo MariaDB did not start. See "%DB_ROOT%\site-db.log".
    goto failed
)

set "SITE_CACHE=%TEMP%\game-sessions-%RANDOM%-%RANDOM%"
mkdir "%SITE_CACHE%"
if errorlevel 1 goto failed
set "APP_PACKAGES_CACHE=%SITE_CACHE%\packages.php"
set "APP_SERVICES_CACHE=%SITE_CACHE%\services.php"

call php artisan migrate --force
if errorlevel 1 goto failed

echo Open http://127.0.0.1:8001
cd public
call php -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
if errorlevel 1 goto failed
exit /b 0

:failed
echo Site startup failed.
pause
exit /b 1
