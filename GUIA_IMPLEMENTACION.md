# Guía de implementación en orden — ENLAZA Telecom · PICE

Siga las fases en orden; cada una termina con una **comprobación**. Los comandos sirven para **Rocky Linux 8.10 y 9** como usuario con `sudo`. Donde vea `192.168.10.x`, use las IP reales de su red (cámbielas también en `portal/config.php` y `db/datos_iniciales.sql`).

| Fase | Qué se monta | Punto de la guía del docente |
|---|---|---|
| 0 | Plan de VMs y red | 3.7 |
| 1 | Rocky Linux identificado con la empresa | 3.2 |
| 2 | Usuarios y permisos | 3.2 |
| 3 | SSH y transferencia de archivos | 3.2 |
| 4 | Apache, PHP, MariaDB | 3.2 |
| 5 | Sitio WordPress | 3.3 |
| 6 | Portal PICE + aplicación de inventario | 3.4 y 3.5 |
| 7 | Docker | 3.2 |
| 8 | Scripts Bash y tareas programadas | 3.2 |
| 9 | Git / GitHub | 3.2 |
| 10 | Telefonía IP (2 × Issabel) | 3.6 |
| 11 | Verificación final | 4 |

---

## Fase 0 · Plan de máquinas virtuales

| VM | SO | IP | RAM / CPU / disco | Función |
|---|---|---|---|---|
| srv-enlaza | Rocky Linux 9 (minimal) | 192.168.10.10 | 2 GB / 2 / 30 GB | Apache, PHP, MariaDB, WordPress, Portal, Docker |
| pbx1-matriz | Issabel 4 o 5 | 192.168.10.20 | 1–2 GB / 1 / 20 GB | Central matriz, ext. 1XXX, IVR |
| pbx2-sucursal | Issabel 4 o 5 | 192.168.10.130 | 1–2 GB / 1 / 20 GB | Central sucursal, ext. 2XXX |
| Cliente | Windows/Linux del equipo | 192.168.10.50 (DHCP vale) | — | Navegador, SSH, WinSCP, softphones, Wireshark |

- Adaptador de red de las 3 VMs en **modo puente (bridged)** para que el docente y los celulares las alcancen.
- Gateway 192.168.10.1 y DNS 8.8.8.8 (o los del laboratorio).

---

## Fase 1 · Servidor Rocky Linux identificado con la empresa

```bash
# Nombre del servidor
sudo hostnamectl set-hostname srv-enlaza.enlaza.local

# IP fija (ver el nombre de la conexión con: nmcli con show)
sudo nmcli con mod "enp0s3" ipv4.method manual ipv4.addresses 192.168.10.10/24 \
     ipv4.gateway 192.168.10.1 ipv4.dns "8.8.8.8 1.1.1.1"
sudo nmcli con up "enp0s3"

# Actualizar y herramientas básicas
sudo dnf -y update
sudo dnf -y install epel-release
sudo dnf -y install git rsync tar wget nano tcpdump policycoreutils-python-utils
sudo timedatectl set-timezone America/Guayaquil

# Identificación de la empresa en cada ingreso (SSH y consola)
sudo tee /etc/motd >/dev/null <<'EOF'
 =====================================================
   ENLAZA Telecom · Servidor de servicios srv-enlaza
   Plataforma PICE · Acceso solo personal autorizado
 =====================================================
EOF
sudo cp /etc/motd /etc/issue.net
sudo sed -i 's/^#\?Banner.*/Banner \/etc\/issue.net/' /etc/ssh/sshd_config
```
**Comprobación:** `hostnamectl`, `ip a`, `ping -c2 192.168.10.1` y `ping -c2 192.168.10.10` desde el cliente.

---

## Fase 2 · Usuarios y permisos

Clonar el repositorio (o copiarlo) en el servidor:
```bash
cd ~ && git clone https://github.com/<usuario>/enlaza-pice.git
cd enlaza-pice
sudo ./scripts/crear_usuarios_sistema.sh     # pide contraseña para noc, webmaster y soporte
```
Queda así:

| Usuario | Grupos | Puede |
|---|---|---|
| noc | wheel, web, soporte | administrar con `sudo` |
| webmaster | web | editar `/var/www/html`, sin `sudo` |
| soporte | soporte | leer/escribir `/srv/enlaza/compartido`, sin `sudo` |

> Vuelva a ejecutar el script **después de la Fase 5** para que aplique los permisos sobre WordPress.

**Comprobación (demostración de permisos):**
```bash
su - soporte -c 'sudo whoami'                    # → "soporte is not in the sudoers file"
su - soporte -c 'touch /var/www/html/x.txt'      # → Permiso denegado
su - soporte -c 'touch /srv/enlaza/compartido/ok.txt && ls -l /srv/enlaza/compartido'
su - noc -c 'sudo whoami'                        # → root
```

---

## Fase 3 · SSH y transferencia de archivos

> Antes de esto, confirme que su usuario de trabajo está en el grupo `wheel` (`id $USER`); si no, quedará fuera de SSH.
```bash
# Funciona en Rocky 8 y 9
sudo sed -i 's/^#\?PermitRootLogin.*/PermitRootLogin no/; s/^#\?MaxAuthTries.*/MaxAuthTries 4/' /etc/ssh/sshd_config
grep -q '^AllowGroups' /etc/ssh/sshd_config || echo 'AllowGroups wheel web soporte' | sudo tee -a /etc/ssh/sshd_config
sudo sshd -t && sudo systemctl restart sshd
sudo firewall-cmd --permanent --add-service=ssh && sudo firewall-cmd --reload
```
**Desde el cliente:**
```bash
ssh noc@192.168.10.10                                   # administración remota
scp informe.pdf soporte@192.168.10.10:/srv/enlaza/compartido/   # enviar
scp soporte@192.168.10.10:/srv/enlaza/compartido/ok.txt .        # recibir
```
En Windows también sirve **WinSCP** (protocolo SFTP, puerto 22).

*(Opcional, mejor práctica)* llave SSH: `ssh-keygen -t ed25519` y `ssh-copy-id noc@192.168.10.10`.

---

## Fase 4 · Apache, PHP y MariaDB

```bash
# PHP 8.2 (WordPress y el portal necesitan 8.1 o superior; Rocky 8 trae 7.2 por defecto)
sudo dnf -y module reset php
sudo dnf -y module enable php:8.2
sudo dnf -y install httpd php php-fpm php-mysqlnd php-mbstring php-xml php-gd \
                    php-intl php-zip php-opcache mariadb-server

sudo systemctl enable --now httpd php-fpm mariadb
sudo firewall-cmd --permanent --add-service=http && sudo firewall-cmd --reload

sudo mysql_secure_installation     # clave de root, quitar anónimos y la BD test
```
Guardar la clave de root de MariaDB para los scripts (no va al repositorio):
```bash
sudo tee /root/.my.cnf >/dev/null <<'EOF'
[client]
user=root
password=LA_CLAVE_DE_ROOT
EOF
sudo chmod 600 /root/.my.cnf
```
**Comprobación:** `systemctl status httpd mariadb php-fpm`; desde el cliente abrir `http://192.168.10.10` (página de prueba de Apache); `echo '<?php phpinfo();' | sudo tee /var/www/html/info.php` → abrir `/info.php` y luego **borrarlo** (`sudo rm /var/www/html/info.php`).

---

## Fase 5 · Sitio WordPress

```bash
# Base de datos de WordPress
sudo mysql -e "CREATE DATABASE wordpress CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
               CREATE USER 'wp_enlaza'@'localhost' IDENTIFIED BY 'OTRA_CLAVE_FUERTE';
               GRANT ALL ON wordpress.* TO 'wp_enlaza'@'localhost'; FLUSH PRIVILEGES;"

# Descargar WordPress en la raíz web
cd /tmp && wget https://wordpress.org/latest.tar.gz && tar xzf latest.tar.gz
sudo rsync -a /tmp/wordpress/ /var/www/html/
sudo rm -f /var/www/html/index.html
sudo chown -R apache:apache /var/www/html

# Permitir enlaces permanentes (.htaccess)
sudo sed -i '/<Directory "\/var\/www\/html">/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/httpd/conf/httpd.conf

# SELinux: WordPress puede escribir solo en wp-content (subidas, plugins)
sudo semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/html/wp-content(/.*)?"
sudo restorecon -Rv /var/www/html
sudo setsebool -P httpd_can_network_connect 1     # descargar plugins/temas
sudo systemctl restart httpd
```
1. Abrir `http://192.168.10.10` → asistente: BD `wordpress`, usuario `wp_enlaza`, servidor `localhost`, prefijo `enz_`.
2. Título **ENLAZA Telecom**, usuario administrador del sitio (no use "admin").
3. **Apariencia → Temas → Añadir nuevo tema → Subir tema** → `wordpress/enlaza-telecom.zip` → Activar. El tema crea solo las páginas Inicio, Nosotros, Servicios, Soluciones y Contacto, el menú con el botón **Portal → /portal/** y la portada (detalle en `wordpress/INSTALAR_TEMA.md`).
4. **Apariencia → Personalizar → Datos de ENLAZA**: teléfono, correo, direcciones y nombres de los integrantes. El formulario de Contacto ya funciona sin plugins: los mensajes quedan en el menú **Mensajes** del escritorio.
5. Ejecutar de nuevo `sudo ./scripts/crear_usuarios_sistema.sh` (aplica permisos y protege `wp-config.php`).

**Comprobación:** navegar todas las páginas desde el cliente y desde un celular; enviar el formulario y verlo en *wp-admin → Mensajes*.

---

## Fase 6 · Portal PICE y aplicación de inventario

```bash
cd ~/enlaza-pice
sudo ./scripts/instalar_portal.sh
```
El script, en orden: copia scripts a `/opt/enlaza`, copia el portal a `/var/www/html/portal`, crea la base `enlaza_pice` con datos iniciales, crea el usuario de BD `pice_app` (pide la clave y genera `config.php`), ajusta SELinux, instala y arranca el servicio **pice-estado** y crea el usuario **admin** del portal (pide la clave).

Luego, desde el portal (**Administración**), cree un usuario `tecnico` y uno `consulta` para demostrar los roles.

**Comprobación:**
- `http://192.168.10.10/portal` → iniciar sesión.
- `systemctl status pice-estado` activo y `cat /var/lib/pice/estado.json` muestra los servicios.
- En el Dashboard, CPU/RAM cambian cada 3 s y los servicios salen con **fuente: systemd**.
- Si algo falla: `sudo tail -f /var/log/httpd/error_log /var/log/php-fpm/www-error.log` y `sudo ausearch -m avc -ts recent` (bloqueos de SELinux).

---

## Fase 7 · Docker (servicio en contenedor)

```bash
sudo dnf -y install dnf-plugins-core
sudo dnf config-manager --add-repo https://download.docker.com/linux/rhel/docker-ce.repo
# --allowerasing reemplaza podman/runc que trae Rocky 8
sudo dnf -y install --allowerasing docker-ce docker-ce-cli containerd.io docker-compose-plugin
sudo systemctl enable --now docker
sudo usermod -aG docker noc            # noc usa docker sin sudo (cerrar y abrir sesión)

cd /opt/enlaza/docker
sudo docker compose up -d
sudo firewall-cmd --permanent --add-port=3001/tcp && sudo firewall-cmd --reload
```
Abrir `http://192.168.10.10:3001`, crear la cuenta de Uptime Kuma y agregar monitores: **PBX1** (TCP 192.168.10.20:443), **PBX2** (TCP 192.168.10.130:443), **Sitio web** (HTTP `http://192.168.10.10`).

**Comprobación:** `docker ps` (contenedor `enlaza-kuma` Up); en el portal, *Uptime Kuma (Docker)* = Operativo.

---

## Fase 8 · Scripts Bash y tareas programadas

| Script | Para qué | Uso |
|---|---|---|
| `estado_servidor.sh` | Reporte de CPU, RAM, disco, servicios, contenedores, puertos y usuarios | `sudo /opt/enlaza/scripts/estado_servidor.sh` |
| `respaldo_bd.sh` | Respaldo comprimido de `enlaza_pice` y `wordpress`, rotación 7 días | `sudo /opt/enlaza/scripts/respaldo_bd.sh` |
| `carga_controlada.sh` | Sube la CPU de forma controlada (se detiene sola) | `sudo /opt/enlaza/scripts/carga_controlada.sh 45` |
| `crear_usuarios_sistema.sh` | Usuarios, grupos y permisos | Fase 2 |
| `instalar_portal.sh` | Despliegue/actualización del portal | Fase 6 |
| `pice_estado.sh` | Recolector de estado (lo ejecuta systemd) | automático |

Programar respaldo diario y reporte semanal:
```bash
sudo crontab -e
# respaldo 02:00 todos los días
0 2 * * * /opt/enlaza/scripts/respaldo_bd.sh >/dev/null 2>&1
# reporte lunes 07:00
0 7 * * 1 /opt/enlaza/scripts/estado_servidor.sh --guardar >/dev/null 2>&1
```
**Comprobación:** ejecutar `respaldo_bd.sh` y `ls -lh /srv/enlaza/respaldos`.

---

## Fase 9 · Git y GitHub

En el equipo donde editan el código:
```bash
git config --global user.name "Nombre Apellido"
git config --global user.email "correo@ejemplo.com"
cd enlaza-pice
git init && git add . && git commit -m "Plataforma PICE de ENLAZA Telecom"
git branch -M main
git remote add origin https://github.com/<usuario>/enlaza-pice.git
git push -u origin main        # usar un Personal Access Token como contraseña
```
Antes de cada `push` verifique que no se suba ninguna clave: `git status` no debe mostrar `config.php`, `wp-config.php` ni `.my.cnf` (están en `.gitignore`).

Para actualizar el servidor después de un cambio: `cd ~/enlaza-pice && git pull && sudo ./scripts/instalar_portal.sh`.

Cada integrante debe tener commits propios (sirve para la defensa individual).

---

## Fase 10 · Telefonía IP

Seguir **`telefonia/CONFIGURACION_ISSABEL.md`**: extensiones 1001/1002 en PBX1 y 2001/2002 en PBX2, troncal SIP entre centrales, rutas salientes 2XXX y 1XXX, IVR en 7000, softphones y captura de SIP/RTP con Wireshark.

Si las IP de sus centrales son otras, actualice `centrales` en `/var/www/html/portal/config.php` para que el portal muestre su estado real. Si agregan extensiones, regístrelas también en **Telefonía IP → Agregar extensión** del portal (directorio corporativo).

---

## Fase 11 · Verificación final
Ensayar completo **`PRUEBAS_EN_VIVO.md`** al menos una vez con cronómetro (15 minutos de demostración).

### Problemas frecuentes
| Síntoma | Causa probable | Solución |
|---|---|---|
| Portal: "Falta portal/config.php" | No se ejecutó el instalador | `sudo ./scripts/instalar_portal.sh` |
| Error de conexión a la BD | Clave de `pice_app` distinta a `config.php` | Corregir `config.php` o recrear el usuario |
| Servicios con "fuente: TCP" y Docker "Desconocido" | `pice-estado` detenido o SELinux | `systemctl restart pice-estado`; `restorecon -Rv /var/lib/pice` |
| Centrales "Sin respuesta" estando encendidas | Apache no puede abrir conexiones | `setsebool -P httpd_can_network_connect 1`; revisar IP en `config.php` |
| Llamada entre centrales no timbra | Troncal no conecta | `sip show peers` en ambas; revisar `host=` y firewall UDP 5060 |
| Llamada sin audio | RTP bloqueado | Abrir UDP 10000–20000; `nat=no` en extensiones de la misma LAN |
| Enlaces de WordPress dan 404 | `.htaccess` ignorado | `AllowOverride All` y reiniciar httpd |
