#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | crear_usuarios_sistema.sh
# Crea los usuarios y grupos del servidor con permisos diferenciados.
#   noc       -> administrador (grupo wheel: puede usar sudo)
#   webmaster -> grupo "web": edita /var/www/html, sin sudo
#   soporte   -> grupo "soporte": lee/escribe /srv/enlaza/compartido, sin sudo
# Las contraseñas se piden por teclado (no quedan en el script).
# Ejecutar como root: sudo ./crear_usuarios_sistema.sh
# =============================================================
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecutar como root (sudo)."; exit 1; }

groupadd -f web
groupadd -f soporte

crear() { # usuario "Nombre" grupos
  local u="$1" nombre="$2" grupos="$3"
  if id "$u" &>/dev/null; then
    echo "· $u ya existe, se actualizan grupos"
    usermod -aG "$grupos" "$u"
  else
    useradd -m -c "$nombre" -G "$grupos" -s /bin/bash "$u"
    echo "· Contraseña para $u:"
    passwd "$u"
    chage -M 90 "$u"   # obliga a cambiar la contraseña cada 90 días
  fi
}

crear noc       "NOC ENLAZA (administrador)" wheel,web,soporte
crear webmaster "Webmaster ENLAZA"           web
crear soporte   "Soporte técnico ENLAZA"     soporte

# Sitio web: dueño apache, grupo web con escritura (setgid para heredar el grupo)
if [ -d /var/www/html ] && id apache &>/dev/null; then
  chown -R apache:web /var/www/html
  find /var/www/html -type d -exec chmod 2775 {} \;
  find /var/www/html -type f -exec chmod 664 {} \;
  # Archivos con credenciales: solo el usuario apache
  for f in /var/www/html/portal/config.php /var/www/html/wp-config.php; do
    [ -f "$f" ] && chown apache:apache "$f" && chmod 600 "$f"
  done
else
  echo "· /var/www/html aún no existe (Apache sin instalar): vuelva a ejecutar este script después de la Fase 5."
fi

# Carpeta compartida para transferencia de archivos (SFTP/SCP)
mkdir -p /srv/enlaza/compartido
chown root:soporte /srv/enlaza/compartido
chmod 2770 /srv/enlaza/compartido

echo
echo "Resumen de usuarios y grupos:"
for u in noc webmaster soporte; do id "$u"; done
ls -ld /var/www/html /srv/enlaza/compartido
