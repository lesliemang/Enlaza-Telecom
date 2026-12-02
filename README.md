# ENLAZA Telecom · Plataforma PICE

**Plataforma Inteligente de Comunicaciones Empresariales** — Proyecto final integrador de Comunicaciones Avanzadas.

ENLAZA Telecom es una empresa de ingeniería en telecomunicaciones (matriz Ambato, sucursal Riobamba) que integra **red, telefonía IP, servidores y soporte** para pymes con varias sedes.

![Arquitectura](docs/arquitectura.png)

## Componentes

| Producto | Propósito | Tecnología |
|---|---|---|
| Sitio corporativo | Promociona los servicios | WordPress en Apache (`/`) |
| Portal PICE | Administra la infraestructura | HTML, CSS, JS, PHP 8, MariaDB (`/portal`) |
| Inventario tecnológico | Resuelve la gestión de equipos por sede | Módulo del portal (`/portal/inventario`) |
| Telefonía IP | Comunica las sedes | 2 × Issabel/Asterisk, troncal SIP, IVR |

## Plataforma implementada

Laboratorio en VMware Workstation, red NAT **VMnet8 10.10.10.0/24** (gateway 10.10.10.2).

| Máquina | SO | IP | Servicios |
|---|---|---|---|
| `srv-enlaza` | Rocky Linux 10.3 | 10.10.10.129 | Apache, PHP 8.3, MariaDB 10.11, WordPress, Portal PICE, Docker (Uptime Kuma :3001), OpenSSH |
| `pbx1-matriz` | Issabel 5 (Asterisk 20) | 10.10.10.130 | Ext. 1001 Gerencia General, 1002 Soporte Técnico NOC, IVR (120 / 7000) |
| `pbx2-sucursal` | Issabel 5 (Asterisk 20) | 10.10.10.131 | Ext. 2001 Ventas Riobamba, 2002 Proyectos Instalación |
| Cliente | Windows (host) | 10.10.10.1 | Navegador, SSH/SCP, softphones, Wireshark |

Cada VM tiene además un **segundo adaptador en modo puente** (`red-real`, DHCP, sin ruta por defecto) para que celulares y otros equipos de la red del aula lleguen al sitio web, al portal y a las centrales. Las IP de esa red cambian según el lugar: se muestran al iniciar sesión en cada VM (`/etc/profile.d/enlaza-ip.sh`). WordPress usa `WP_HOME`/`WP_SITEURL` dinámicos, así que responde con la IP por la que se le accede. Entre servidores y centrales se usa siempre la red NAT 10.10.10.0/24.

Troncal SIP por IP entre centrales (`enlaza-matriz-sucursal` ⇄ `enlaza-sucursal-matriz`). Rutas salientes: PBX1 `2XXX` → PBX2; PBX2 `1XXX`, `120`, `7000` → PBX1.

## Estructura del repositorio

```
identidad/      Logo, isotipo y manual básico de identidad
portal/         Portal PICE (se copia a /var/www/html/portal)
  api/          metricas.php → JSON de monitoreo en vivo
  inventario/   Aplicación propia: registrar, consultar, modificar, eliminar, verificar, exportar
  admin/        Usuarios del portal y registro de accesos
  includes/     Conexión BD, sesión/roles, lectura de métricas
db/             schema.sql y datos_iniciales.sql
scripts/        Bash: instalación, recolector de estado, respaldo, reporte, carga controlada, usuarios
docker/         docker-compose.yml (Uptime Kuma)
telefonia/      Configuración paso a paso de PBX1, PBX2, troncal, IVR y captura SIP/RTP
wordpress/      Contenido de cada página y formulario de contacto
docs/           Diagrama de arquitectura
GUIA_IMPLEMENTACION.md   Montaje completo en orden
PRUEBAS_EN_VIVO.md       Guion de la demostración (checklist de la guía)
```

## Instalación rápida del portal
En el servidor Rocky Linux 9 o 10 (con Apache, PHP y MariaDB ya instalados):
```bash
git clone https://github.com/<usuario>/enlaza-pice.git
cd enlaza-pice
./scripts/adaptar_red.sh 10.10.10.0/24 10.10.10.129 10.10.10.130 10.10.10.131   # IP reales
sudo ./scripts/instalar_portal.sh
sudo /opt/enlaza/scripts/claves_portal.sh      # usuarios admin, tecnico, consulta
```
Abrir `http://<IP-servidor>/portal`. La guía completa está en [GUIA_IMPLEMENTACION.md](GUIA_IMPLEMENTACION.md).

## Scripts Bash

| Script | Función |
|---|---|
| `instalar_portal.sh` | Despliega/actualiza el portal, la base `enlaza_pice` y el servicio `pice-estado` |
| `adaptar_red.sh` | Cambia las IP de ejemplo por las del laboratorio |
| `crear_usuarios_sistema.sh` | Usuarios `noc`, `webmaster`, `soporte`, grupos y permisos |
| `claves_portal.sh` | Deja 3 usuarios del portal y pide sus contraseñas |
| `pice_estado.sh` + `pice-estado.service` | Recolector de estado de servicios (systemd) |
| `estado_servidor.sh` | Reporte de CPU, RAM, disco, servicios, contenedores, puertos y accesos |
| `respaldo_bd.sh` | Respaldo comprimido de `enlaza_pice` y de la base de WordPress (rotación 7 días) |
| `carga_controlada.sh` | Sube la CPU de forma controlada para la demostración |

Tareas programadas (`/etc/cron.d/enlaza`): respaldo diario 02:00 y reporte los lunes 07:00.

## Telefonía
- `telefonia/CONFIGURACION_ISSABEL.md`: configuración paso a paso.
- `telefonia/configurar_central.php`: aplica en cada central las extensiones de su sede, la troncal y la ruta saliente usando las funciones de IssabelPBX (`php configurar_central.php pbx1 10.10.10.131` / `pbx2 10.10.10.130`).
- En estas centrales **chan_sip (troncales) escucha en UDP 5066** y **PJSIP (extensiones) en UDP 5060**; RTP en UDP 10000–20000.
- fail2ban de cada central tiene en `ignoreip` solo las IP de la plataforma para que las centrales no se bloqueen entre sí.

## Notas para Rocky Linux 10
- No existen los módulos `dnf module enable php:8.2`; PHP 8.3 viene por defecto.
- Docker CE se instala desde el repositorio `docker-ce` para RHEL 10.

## Monitoreo real
- **CPU**: dos lecturas de `/proc/stat` separadas 300 ms.
- **RAM**: `/proc/meminfo` (MemTotal − MemAvailable).
- **Almacenamiento**: `disk_total_space()` / `disk_free_space()` de `/`.
- **Tiempo de actividad**: `/proc/uptime`. **Carga**: `/proc/loadavg`. **Red**: `/proc/net/dev`.
- **Servicios**: el servicio `pice-estado` (root) consulta `systemctl is-active` y `docker inspect` cada 5 s y escribe `/var/lib/pice/estado.json`; si no está disponible, el portal prueba el puerto TCP de cada servicio.
- El navegador consulta `api/metricas.php` cada 3 s y dibuja el historial. No hay valores fijos.

## Seguridad
- Contraseñas con `password_hash()` (bcrypt), sesión con `httponly`/`SameSite=Strict`, regeneración de ID y expiración por inactividad.
- Tokens CSRF en todos los formularios; consultas preparadas (PDO) contra inyección SQL; salida escapada contra XSS.
- Roles: **admin** (todo), **tecnico** (registrar/modificar/verificar), **consulta** (solo lectura).
- Bloqueo tras 5 intentos fallidos en 10 minutos; registro de accesos.
- Usuario de BD `pice_app` solo con SELECT/INSERT/UPDATE/DELETE sobre `enlaza_pice`.
- **Sin credenciales en el repositorio**: `portal/config.php` está en `.gitignore`.
- Servidor: SSH sin login de root, `AllowGroups wheel web soporte`, SELinux en modo *enforcing*, firewalld solo con 22, 80, 3001 y 8080.

## Equipo
| Integrante | Rol en el proyecto |
|---|---|
| *(Nombre 1)* | Infraestructura Rocky Linux, Docker, scripts |
| *(Nombre 2)* | Portal PICE y aplicación de inventario |
| *(Nombre 3)* | Telefonía IP (PBX1, PBX2, IVR) |
| *(Nombre 4)* | Sitio WordPress e identidad |
