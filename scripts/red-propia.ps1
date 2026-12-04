# Enciende la red WiFi propia de CarpiSys (zona con cobertura inalambrica movil de Windows),
# para que los celulares se conecten a esta computadora sin router ni internet.
#
# Lo llama scripts\iniciar-sin-internet.bat. Toma el nombre y la clave de la red del archivo .env
# (CARPISYS_RED_NOMBRE y CARPISYS_RED_CLAVE); si no hay clave, crea una y la guarda alli.
#
# Codigos de salida: 0 encendida, 2 sin conexion de red que compartir, 3 la tarjeta WiFi no
# admite la zona con cobertura, 4 Windows no pudo encenderla.

param([string]$EnvFile = (Join-Path $PSScriptRoot '..\.env'))
$ErrorActionPreference = 'Stop'

function Leer-Env([string]$clave) {
    if (-not (Test-Path $EnvFile)) { return $null }
    $linea = Get-Content $EnvFile | Where-Object { $_ -match "^\s*$clave\s*=" } | Select-Object -Last 1
    if (-not $linea) { return $null }
    return ($linea -replace "^\s*$clave\s*=\s*", '').Trim().Trim('"').Trim("'")
}

function Guardar-Env([string]$clave, [string]$valor) {
    $lineas = @()
    if (Test-Path $EnvFile) { $lineas = @(Get-Content $EnvFile) }
    $hallada = $false
    $lineas = @($lineas | ForEach-Object {
        if ($_ -match "^\s*$clave\s*=") { $hallada = $true; "$clave=$valor" } else { $_ }
    })
    if (-not $hallada) { $lineas += "$clave=$valor" }
    # UTF-8 sin BOM: Laravel no entiende un .env que empieza con BOM
    $ruta = [System.IO.Path]::GetFullPath($EnvFile)
    [System.IO.File]::WriteAllLines($ruta, [string[]]$lineas, (New-Object System.Text.UTF8Encoding $false))
}

$ssid = Leer-Env 'CARPISYS_RED_NOMBRE'
if (-not $ssid) { $ssid = 'CarpiSys'; Guardar-Env 'CARPISYS_RED_NOMBRE' $ssid }

$clave = Leer-Env 'CARPISYS_RED_CLAVE'
if (-not $clave -or $clave.Length -lt 8) {
    # 10 caracteres sin letras que se confundan (0/O, 1/l)
    $alfabeto = 'abcdefghjkmnpqrstuvwxyz23456789'.ToCharArray()
    $clave = -join (1..10 | ForEach-Object { $alfabeto | Get-Random })
    Guardar-Env 'CARPISYS_RED_CLAVE' $clave
    Write-Host "  Se creo la clave de la red y se guardo en .env"
}

# --- API de Windows para la zona con cobertura (Windows 10/11) ------------------------------
Add-Type -AssemblyName System.Runtime.WindowsRuntime
$metodos = [System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object { $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 }
$asTaskOp     = $metodos | Where-Object { $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1' } | Select-Object -First 1
$asTaskAction = $metodos | Where-Object { $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncAction' } | Select-Object -First 1
function Esperar($operacion, [Type]$tipo) {
    $tarea = $asTaskOp.MakeGenericMethod($tipo).Invoke($null, @($operacion))
    $tarea.Wait(-1) | Out-Null
    return $tarea.Result
}
function EsperarAccion($accion) {
    $tarea = $asTaskAction.Invoke($null, @($accion))
    $tarea.Wait(-1) | Out-Null
}

[Windows.Networking.Connectivity.NetworkInformation, Windows.Networking.Connectivity, ContentType = WindowsRuntime] | Out-Null
[Windows.Networking.NetworkOperators.NetworkOperatorTetheringManager, Windows.Networking.NetworkOperators, ContentType = WindowsRuntime] | Out-Null
[Windows.Networking.NetworkOperators.NetworkOperatorTetheringOperationResult, Windows.Networking.NetworkOperators, ContentType = WindowsRuntime] | Out-Null

# Windows exige amarrar la zona a una conexion. Con internet se usa esa; sin internet, el
# adaptador de bucle invertido (KM-TEST) que se instala una sola vez (ver docs\red-propia-sin-internet.md).
$perfil = [Windows.Networking.Connectivity.NetworkInformation]::GetInternetConnectionProfile()
if (-not $perfil) {
    $loop = Get-NetAdapter -IncludeHidden -ErrorAction SilentlyContinue |
        Where-Object { $_.InterfaceDescription -like '*KM-TEST*' -or $_.InterfaceDescription -like '*Loopback*' } |
        Select-Object -First 1
    if ($loop) {
        $guid = ([string]$loop.InterfaceGuid).Trim('{}').ToLower()
        $perfil = [Windows.Networking.Connectivity.NetworkInformation]::GetConnectionProfiles() |
            Where-Object { $_.NetworkAdapter -and ([string]$_.NetworkAdapter.NetworkAdapterId).ToLower() -eq $guid } |
            Select-Object -First 1
    }
}
if (-not $perfil) {
    $perfil = [Windows.Networking.Connectivity.NetworkInformation]::GetConnectionProfiles() |
        Where-Object { $_.NetworkAdapter } | Select-Object -First 1
}
if (-not $perfil) {
    Write-Host "  No hay internet ni adaptador de bucle invertido para amarrar la red."
    Write-Host "  Instala el adaptador KM-TEST una vez (docs\red-propia-sin-internet.md, paso 1)."
    exit 2
}

try {
    $zona = [Windows.Networking.NetworkOperators.NetworkOperatorTetheringManager]::CreateFromConnectionProfile($perfil)
} catch {
    Write-Host "  Esta computadora no puede crear la red: la tarjeta WiFi no admite la zona con cobertura"
    Write-Host "  o falta el adaptador de bucle invertido. Detalle: $($_.Exception.Message)"
    exit 3
}

if ([string]$zona.TetheringOperationalState -eq 'On') {
    Write-Host "  La red ya estaba encendida."
} else {
    $config = $zona.GetCurrentAccessPointConfiguration()
    $config.Ssid = $ssid
    $config.Passphrase = $clave
    EsperarAccion ($zona.ConfigureAccessPointAsync($config))

    $resultado = Esperar ($zona.StartTetheringAsync()) ([Windows.Networking.NetworkOperators.NetworkOperatorTetheringOperationResult])
    if ([string]$resultado.Status -ne 'Success') {
        Write-Host "  Windows no pudo encender la red: $($resultado.Status) $($resultado.AdditionalErrorMessage)"
        exit 4
    }
}

Write-Host ""
Write-Host "  Red WiFi:  $ssid"
Write-Host "  Clave:     $clave"
Write-Host "  CarpiSys:  http://192.168.137.1:8000   (tambien sale como QR en Acceso Movil)"
exit 0
