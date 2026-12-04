# CarpiSys en Oracle Cloud (gratis)

Con esta guía, CarpiSys queda en internet con su propia dirección `https://…` y funciona aunque la
computadora del taller esté apagada. Usa la capa **Always Free** de Oracle Cloud, que no vence, y un
subdominio gratuito de DuckDNS. El código no cambia: solo se instala en el servidor.

> **Antes de empezar, ten en cuenta:**
> - El registro en Oracle pide una tarjeta para verificar identidad. Lo que se usa en esta guía está
>   dentro de la capa gratuita.
> - La capa gratuita de servidores Arm (Ampere A1) es de **2 OCPU y 12 GB de RAM** en total, desde
>   junio de 2026. Para CarpiSys basta con 1 OCPU y 6 GB.
> - En algunas regiones sale el error *Out of capacity* al crear el servidor Arm. Se resuelve
>   reintentando más tarde o usando el servidor AMD pequeño (ver paso 2).
> - **Oracle puede reclamar servidores gratuitos inactivos**: si en 7 días el uso de CPU, de red y de
>   memoria se queda por debajo del 20 %. Un sistema con poco tráfico como CarpiSys puede caer en eso,
>   así que **baja los respaldos a tu computadora con regularidad** (paso 9).

## 1. Crear la cuenta

1. Entra a <https://www.oracle.com/cloud/free/> y crea la cuenta.
2. Elige con cuidado la **región de origen** (home region): los recursos gratuitos solo se crean ahí.
   Elige la más cercana a México que te ofrezca.

## 2. Crear el servidor

1. En la consola: **Compute → Instances → Create instance**.
2. **Image:** *Canonical Ubuntu 24.04*.
3. **Shape:** *Ampere → VM.Standard.A1.Flex* con **1 OCPU y 6 GB**. Debe decir *Always Free-eligible*.
   - Si sale *Out of capacity*, intenta en otra hora o elige *VM.Standard.E2.1.Micro* (AMD, 1 GB).
     El instalador agrega memoria de intercambio para que alcance.
4. **Add SSH keys → Generate a key pair for me** y descarga la **llave privada**. Guárdala bien:
   sin ella no puedes entrar al servidor.
5. **Create**. Cuando esté en *Running*, anota la **Public IP address**.

## 3. Abrir los puertos 80 y 443 en Oracle

En la página del servidor: **Subnet → Security Lists → Default Security List → Add Ingress Rules**:

| Campo | Valor |
|---|---|
| Source CIDR | `0.0.0.0/0` |
| IP Protocol | TCP |
| Destination Port Range | `80,443` |

El instalador abre los mismos puertos en el firewall interno del servidor. Hacen falta los dos.
**No abras el puerto 3306 (MySQL)**: la base de datos solo se usa desde el propio servidor.

## 4. Dirección gratuita con DuckDNS

1. Entra a <https://www.duckdns.org> con tu cuenta de Google o GitHub.
2. Crea un subdominio, por ejemplo `carpisys-taller` → `carpisys-taller.duckdns.org`.
3. En **current ip** pon la IP pública del paso 2 y presiona **update ip**.

Si después compras un dominio propio, apúntalo a la misma IP y vuelve a correr el instalador con ese dominio.

## 5. Entrar al servidor

Desde PowerShell en tu computadora (Windows ya trae `ssh`):

```powershell
ssh -i C:\ruta\a\tu-llave.key ubuntu@IP_PUBLICA
```

Si Windows se queja de los permisos de la llave, quita los permisos a otros usuarios en
*Propiedades → Seguridad* del archivo.

## 6. Instalar CarpiSys

Ya dentro del servidor:

```bash
curl -fsSL https://raw.githubusercontent.com/SASVKE666/carpisys/main/deploy/oracle/instalar.sh -o instalar.sh
sudo bash instalar.sh carpisys-taller.duckdns.org tu-correo@ejemplo.com
```

Tarda unos minutos. Instala PHP 8.4, Nginx, MySQL y Node; descarga CarpiSys; configura la base de datos
con una contraseña aleatoria; compila la interfaz; activa HTTPS con Let's Encrypt (el correo es para los
avisos de renovación) y programa un respaldo diario.

## 7. Crear el administrador

```bash
cd /var/www/carpisys
sudo -u www-data php artisan carpisys:crear-usuario --rol=admin
```

Entra a `https://carpisys-taller.duckdns.org` con ese correo y contraseña. Desde **Usuarios** das de alta
a los operarios.

### Varias carpinterías en el mismo servidor

Con la función de varias carpinterías (PR «Varias carpinterías por servidor»), cada carpintería ve solo
sus propios datos:

```bash
sudo -u www-data php artisan carpisys:crear-carpinteria "Carpintería López"   # muestra su número
sudo -u www-data php artisan carpisys:crear-usuario --rol=admin --carpinteria=2
```

O, para que se registren solas en `/registro`, pon `CARPISYS_REGISTRO_ABIERTO=true` en
`/var/www/carpisys/.env` y corre `sudo -u www-data php artisan config:cache`.

## 8. Pasar los datos del taller (opcional)

En la computadora del taller (PowerShell, en la carpeta del proyecto), exporta la base de Laragon.
Usa `--result-file` y no `>`: PowerShell guardaría el archivo en otra codificación y no se podría importar.

```powershell
& "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe" -u root --single-transaction --result-file=carpisys.sql carpisy
scp -i C:\ruta\a\tu-llave.key carpisys.sql ubuntu@IP_PUBLICA:~
```

En el servidor, impórtala y aplica las migraciones pendientes:

```bash
cd /var/www/carpisys
sudo mysql carpisys < ~/carpisys.sql
sudo -u www-data php artisan migrate --force
```

Esto reemplaza lo que hubiera en el servidor. Hazlo antes de empezar a usarlo, no después.

## 9. Respaldos

Cada día a las 03:30 se guarda la base en `/var/backups/carpisys` (se conservan 14 días), y el más
reciente se copia también a `/home/ubuntu/ultimo-respaldo.sql.gz`. Para bajarlo a tu computadora:

```powershell
scp -i C:\ruta\a\tu-llave.key ubuntu@IP_PUBLICA:ultimo-respaldo.sql.gz .
```

Para hacer uno en ese momento, dentro del servidor: `sudo carpisys-respaldo`.

## 10. Actualizar a una versión nueva

```bash
sudo bash /var/www/carpisys/deploy/oracle/actualizar.sh
```

Hace un respaldo, pone el sitio en mantenimiento unos segundos, descarga lo último de `main`, compila,
migra y lo vuelve a abrir.

## Si algo falla

| Síntoma | Revisa |
|---|---|
| El navegador no abre la página | La regla del paso 3 y que DuckDNS tenga la IP correcta. |
| Let's Encrypt falla al pedir el certificado | Lo mismo: debe poder entrar por el puerto 80 a tu dominio. Corrige y vuelve a correr el instalador. |
| Error 500 | `sudo tail -50 /var/www/carpisys/storage/logs/laravel.log` |
| El servidor desapareció de la consola | Oracle lo reclamó por inactividad: crea otro y restaura el último respaldo. |
