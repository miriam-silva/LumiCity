@echo off
setlocal
cd /d "%~dp0"
set "DB_HOST=127.0.0.1"
set "DB_PORT=3306"
set "DB_NAME=lumicity"
set "DB_USER=root"
set "DB_PASSWORD="
if exist "C:\xampp\php\php.exe" ("C:\xampp\php\php.exe" "%~dp0motor-iot.php") else (php "%~dp0motor-iot.php")
pause
