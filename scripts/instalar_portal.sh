#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | instalar_portal.sh
# Despliega el Portal PICE en Rocky Linux 8 o 9 (Apache + PHP + MariaDB).
# Requisitos previos: httpd, php, php-mysqlnd, mariadb-server instalados y activos.
# Uso (desde la carpeta del repositorio clonado):
#   sudo ./scripts/instalar_portal.sh
# Es seguro ejecutarlo varias veces (actualiza el código, no borra datos).
# =============================================================
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecutar como root (sudo)."; exit 1; }

REPO="$(cd "$(dirname "$0")/.." && pwd)"
WEB="/var/www/html/portal"
OPT="/opt/enlaza"

echo "==> 1. Copiando scripts y Docker a $OPT"
mkdir -p "$OPT"
cp -r "$REPO/scripts" "$REPO/docker" "$OPT/"
chmod 750 "$OPT"/scripts/*.sh

echo "==> 2. Copiando el portal a $WEB (se conserva config.php)"
mkdir -p "$WEB"
rsync -a --delete --exclude 'config.php' "$REPO/portal/" "$WEB/"

echo "==> 3. Base de datos"
mysql < "$REPO/db/schema.sql"
mysql < "$REPO/db/datos_iniciales.sql"

if [ ! -f "$WEB/config.php" ]; then
  read -r -s -p "    Nueva contraseña para el usuario de BD 'pice_app': " CLAVE_BD; echo
  CB="${CLAVE_BD//\'/\\\'}"
  for H in localhost 127.0.0.1; do
    mysql -e "CREATE USER IF NOT EXISTS 'pice_app'@'$H' IDENTIFIED BY '$CB';
              ALTER USER 'pice_app'@'$H' IDENTIFIED BY '$CB';
              GRANT SELECT, INSERT, UPDATE, DELETE ON enlaza_pice.* TO 'pice_app'@'$H';"
  done
  mysql -e "FLUSH PRIVILEGES;"
  CLAVE_BD="$CLAVE_BD" php -r '
    $c = file_get_contents($argv[1]);
    $c = str_replace("CAMBIAR_ESTA_CLAVE", addcslashes(getenv("CLAVE_BD"), "\\\x27"), $c);
    file_put_contents($argv[2], $c);' "$WEB/config.example.php" "$WEB/config.php"
  echo "    config.php creado."
fi
chown -R apache:apache "$WEB"
chmod 600 "$WEB/config.php"

echo "==> 4. SELinux: permitir a Apache conectarse por red (pruebas de puerto) y a la BD"
if command -v setsebool >/dev/null && [ "$(getenforce)" != "Disabled" ]; then
  setsebool -P httpd_can_network_connect 1
  setsebool -P httpd_can_network_connect_db 1
  semanage fcontext -a -t httpd_sys_content_t '/var/lib/pice(/.*)?' 2>/dev/null || true
fi

echo "==> 5. Servicio recolector pice-estado"
mkdir -p /var/lib/pice
cp "$OPT/scripts/pice-estado.service" /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now pice-estado
systemctl restart pice-estado
command -v restorecon >/dev/null && restorecon -R /var/lib/pice "$WEB" || true

echo "==> 6. Usuario administrador del portal"
if [ "$(mysql -N -e 'SELECT COUNT(*) FROM enlaza_pice.usuarios')" = "0" ]; then
  PICE_CONFIG="$WEB/config.php" php "$OPT/scripts/crear_usuario_portal.php" admin "Administrador NOC" admin
  echo "    Puede crear más usuarios desde el portal (Administración)."
fi

systemctl reload httpd
IP=$(hostname -I | awk '{print $1}')
echo
echo "Listo. Portal: http://${IP}/portal"
