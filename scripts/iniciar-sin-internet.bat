@echo off
setlocal
chcp 65001 >nul
:: CarpiSys sin router ni internet: la computadora crea su propia red WiFi y los celulares
:: se conectan a ella. Guía de la primera vez: docs\red-propia-sin-internet.md
cd /d "%~dp0.."

echo.
echo [1/3] Encendiendo la red WiFi propia de CarpiSys...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0red-propia.ps1"
if errorlevel 1 (
    echo.
    echo  No se pudo crear la red. Revisa docs\red-propia-sin-internet.md
    echo  Plan B: enciende la zona de acceso de un celular ^(con los datos apagados^) o un router,
    echo  conecta esta computadora y los celulares a esa red y usa scripts\iniciar-red-local.bat
    echo.
    pause
    exit /b 1
)

echo.
echo [2/3] Iniciando MySQL...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    start "MySQL CarpiSys" /min "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe" --datadir="C:\laragon\data\mysql-8.4" --port=3306
    timeout /t 4 /nobreak >nul
    echo MySQL iniciado.
) else (
    echo MySQL ya estaba corriendo.
)

echo.
echo [3/3] Iniciando CarpiSys en el puerto 8000...
echo  Conecta el celular a la red de arriba y abre http://192.168.137.1:8000
echo  Deja esta ventana abierta mientras se use el sistema. Ctrl+C para detenerlo.
echo.
php artisan config:clear >nul 2>&1
php artisan serve --host=0.0.0.0 --port=8000
