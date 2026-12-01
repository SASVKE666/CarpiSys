@echo off
setlocal

:: Ir siempre a la raiz del proyecto (C:\laragon\www\carpisy)
cd /d "%~dp0.."

:: -- Verificar que cloudflared existe -----------------------------------------
if not exist "scripts\cloudflared.exe" (
    echo.
    echo ERROR: No se encuentra scripts\cloudflared.exe
    echo Ejecuta primero: scripts\cloudflared-descargar.bat
    echo.
    pause
    exit /b 1
)

:: -- 1. Arrancar MySQL 8.4.3 (si no esta corriendo ya) -------------------------
echo.
echo [1/3] Iniciando MySQL 8.4.3...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    start "MySQL 8.4.3 CarpiSys" /min "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe" --datadir="C:\laragon\data\mysql-8.4" --port=3306
    timeout /t 4 /nobreak >nul
    echo MySQL iniciado.
) else (
    echo MySQL ya estaba corriendo.
)

:: -- 2. Arrancar php artisan serve --------------------------------------------
echo.
echo [2/3] Iniciando servidor PHP en el puerto 8000 (red local y tunel)...
start "CarpiSys PHP" /min cmd /c "php artisan serve --host=0.0.0.0 --port=8000"
timeout /t 3 /nobreak >nul

:: -- 3. Abrir tunel Cloudflare ------------------------------------------------
echo.
echo [3/3] Abriendo tunel Cloudflare...
echo Copia la URL https://....trycloudflare.com que aparecera abajo:
echo.
scripts\cloudflared.exe tunnel --metrics 127.0.0.1:20241 --url http://127.0.0.1:8000