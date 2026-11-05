@echo off
setlocal
cd /d "%~dp0"
set "DB_HOST=127.0.0.1"
set "DB_PORT=3306"
set "DB_NAME=lumicity"
set "DB_USER=root"
set "DB_PASSWORD="
if exist "%~dp0google-config.local.cmd" call "%~dp0google-config.local.cmd"
if exist "C:\xampp\php\php.exe" (
  set "PHP_EXE=C:\xampp\php\php.exe"
) else (
  set "PHP_EXE=php"
)
echo.
echo =============================================================
echo LUMICITY - ambiente LOCAL de desenvolvimento
 echo Inicie o MySQL/MariaDB no XAMPP e importe database\schema.sql
 echo Acesse: http://127.0.0.1:8085
 echo Use Ctrl+C para encerrar o servidor.
echo =============================================================
echo.
"%PHP_EXE%" -S 127.0.0.1:8085 -t "%~dp0"
pause
