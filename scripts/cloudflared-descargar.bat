@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo.
echo  Descargando cloudflared (tunel gratuito de Cloudflare)...
echo.

if exist "cloudflared.exe" (
    echo  cloudflared.exe ya existe. Nada que descargar.
    goto :fin
)

powershell -Command "Invoke-WebRequest -Uri 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe' -OutFile 'cloudflared.exe' -UseBasicParsing"

if exist "cloudflared.exe" (
    echo.
    echo  Descarga exitosa: scripts\cloudflared.exe
) else (
    echo.
    echo  ERROR: No se pudo descargar cloudflared.
    echo  Descargalo manualmente desde:
    echo    https://github.com/cloudflare/cloudflared/releases/latest
    echo  y guarda el .exe como: scripts\cloudflared.exe
)

:fin
echo.
pause
