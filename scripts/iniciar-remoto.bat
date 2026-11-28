@echo off
chcp 65001 >nul
cd /d "%~dp0.."

:: ============================================================================
::  CarpiSys — Acceso remoto (internet) via Cloudflare Tunnel  [GRATIS]
::
::  Requisito previo (una sola vez):
::    scripts\cloudflared-descargar.bat
::
::  Que hace este script:
::    1. Arranca MySQL 8.4.3 (si no estaba corriendo)
::    2. Arranca php artisan serve en el puerto 8000
::    3. Abre el tunel con cloudflared y muestra la URL publica
::
::  La URL cambia cada vez que reinicias. Ejemplo:
::    https://abc-xyz-123.trycloudflare.com
::
::  Para URL fija (mismo enlace siempre) necesitas una cuenta gratuita en
::  https://dash.cloudflare.com y un dominio propio. Consulta:
::  https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/
:: ============================================================================

:: ── Verificar que cloudflared existe ────────────────────────────────────────
if not exist "scripts\cloudflared.exe" (
    echo.
    echo  ERROR: No se encuentra scripts\cloudflared.exe
    echo  Ejecuta primero: scripts\cloudflared-descargar.bat
    echo.
    pause
    exit /b 1
)

:: ── 1. Arrancar MySQL 8.4.3 (si no esta corriendo ya) ───────────────────────
echo.
echo  [1/3] Iniciando MySQL 8.4.3...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    start "MySQL 8.4" /B "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe" "--defaults-file=C:\laragon\bin\mysql\mysql-8.4.3-winx64\my.ini"
    timeout /t 4 /nobreak >nul
    echo  MySQL iniciado.
) else (
    echo  MySQL ya estaba corriendo.
)

:: ── 2. Arrancar php artisan serve ────────────────────────────────────────────
echo.
echo  [2/3] Iniciando servidor PHP en 127.0.0.1:8000...
start "CarpiSys PHP" /MIN cmd /c "php artisan serve --host=127.0.0.1 --port=8000"
timeout /t 3 /nobreak >nul

:: ── 3. Abrir tunel Cloudflare ─────────────────────────────────────────────
echo.
echo  [3/3] Abriendo tunel en Cloudflare...
echo  ============================================================
echo.
echo  Busca en la pantalla una linea como esta:
echo.
echo     https://algo-random.trycloudflare.com
echo.
echo  Esa URL funciona desde CUALQUIER celular con internet.
echo  Copiala o escanea el QR en "Acceso Movil" dentro de CarpiSys.
echo.
echo  Deja esta ventana abierta mientras usen el sistema.
echo  Presiona Ctrl+C para cerrar el tunel cuando termines.
echo  ============================================================
echo.

scripts\cloudflared.exe tunnel --url http://127.0.0.1:8000
