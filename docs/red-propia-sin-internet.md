# CarpiSys sin router ni internet: red WiFi propia

La computadora donde corre CarpiSys crea su propia red WiFi (la *zona con cobertura inalámbrica móvil*
de Windows). Los celulares se conectan a esa red y abren CarpiSys. No hace falta router, módem ni internet,
y los datos se quedan en esa computadora.

## Qué se necesita

- Windows 10 u 11 con tarjeta WiFi.
- Que la tarjeta admita la zona con cobertura. Para saberlo: **Configuración → Red e Internet →
  Zona con cobertura inalámbrica móvil**. Si la opción aparece, sirve.
- Hasta 8 dispositivos conectados a la vez (límite de Windows).

## Preparación (una sola vez)

### 1. Adaptador de bucle invertido (solo si se va a encender sin internet)

Windows no deja encender la zona con cobertura si no hay una conexión que "compartir". El truco es
instalar un adaptador de red virtual de Microsoft que hace las veces de esa conexión:

1. Clic derecho en Inicio → **Administrador de dispositivos**.
2. Selecciona el nombre de la computadora (la primera línea) y en el menú **Acción → Agregar hardware heredado**.
3. **Siguiente → Instalar el hardware que seleccione manualmente de una lista (avanzado) → Siguiente**.
4. Elige **Adaptadores de red → Siguiente**.
5. Fabricante **Microsoft**, modelo **Adaptador de bucle invertido KM-TEST de Microsoft** → Siguiente → Finalizar.

No se configura nada más. Si la computadora tiene internet al arrancar, el script usa esa conexión y este
adaptador no se necesita, pero conviene tenerlo para el día que falle el internet.

### 2. Permitir CarpiSys en el firewall

En **PowerShell como administrador**, una vez:

```
netsh advfirewall firewall add rule name="CarpiSys red propia" dir=in action=allow protocol=TCP localport=8000 remoteip=192.168.137.0/24
```

Solo deja pasar a los dispositivos conectados a la red propia (192.168.137.x).

### 3. Que la red no se apague sola

En **Zona con cobertura inalámbrica móvil**, apaga *Ahorro de energía* ("cuando no haya dispositivos
conectados, desactivar automáticamente la zona con cobertura").

## Uso diario

1. Doble clic en `scripts\iniciar-sin-internet.bat`. Enciende la red, MySQL y CarpiSys, y muestra el
   nombre y la clave de la red. La primera vez crea una clave y la guarda en `.env`
   (`CARPISYS_RED_NOMBRE`, `CARPISYS_RED_CLAVE`; puedes cambiarlas ahí).
2. En la computadora, entra a CarpiSys como administrador → **Acceso Móvil**. Aparece *Red propia de
   CarpiSys* con dos QR:
   - **1 · Conecta el celular a la red**: la cámara del celular lo lee y se une al WiFi.
   - **2 · Abre CarpiSys**: abre `http://192.168.137.1:8000`.
3. El celular puede avisar que la red "no tiene internet". Es normal: elige quedarte conectado.

Deja abierta la ventana del script mientras se use el sistema.

## Si no funciona

| Mensaje del script | Qué hacer |
|---|---|
| No hay internet ni adaptador de bucle invertido | Haz el paso 1 de la preparación. |
| La tarjeta WiFi no admite la zona con cobertura | La tarjeta no sirve para esto: usa el plan B. |
| Windows no pudo encender la red | Revisa que el WiFi esté encendido y que el modo avión esté apagado; vuelve a intentar. |

**Plan B:** cualquier aparato que cree una red sirve igual, sin internet: un router barato sin conectar a
nada, o la zona de acceso de un celular con los datos apagados. Conecta la computadora y los celulares a esa
red y arranca con `scripts\iniciar-red-local.bat`; en Acceso Móvil aparecen las direcciones de *Red local*.
