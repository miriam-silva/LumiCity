@echo off
setlocal
cd /d "%~dp0"
set "DB_HOST=127.0.0.1"
set "DB_PORT=3306"
set "DB_NAME=lumicity"
set "DB_USER=root"
set "DB_PASSWORD="
if exist "C:\xampp\php\php.exe" (set "PHP_EXE=C:\xampp\php\php.exe") else (set "PHP_EXE=php")
echo LumiCity - motor de dispositivos IoT SIMULADOS
 echo Deixe MySQL ativo no XAMPP. Uma rodada a cada 10 segundos. Feche esta janela para parar a coleta.
:loop
"%PHP_EXE%" "%~dp0motor-iot.php"
timeout /t 10 /nobreak >nul
goto loop
