#!/usr/bin/env bash
# ENLAZA Telecom | clave_usuario.sh
# Cambia la contraseña de UN usuario del portal (admin, tecnico o consulta).
# Pide la clave dos veces. Uso: sudo /opt/enlaza/scripts/clave_usuario.sh consulta
set -u
[ "$(id -u)" -eq 0 ] || { echo "Ejecutar como root (sudo)."; exit 1; }
case "${1:-}" in
  admin)    NOMBRE="Administrador NOC" ;;
  tecnico)  NOMBRE="Tecnico de campo" ;;
  consulta) NOMBRE="Usuario de consulta" ;;
  *) echo "Uso: sudo $0 admin|tecnico|consulta"; exit 1 ;;
esac
until PICE_CONFIG=/var/www/html/portal/config.php php /opt/enlaza/scripts/crear_usuario_portal.php "$1" "$NOMBRE" "$1"; do
  echo "Intente de nuevo."
done
mysql enlaza_pice -e "DELETE FROM accesos WHERE evento='login_fallido' AND fecha > NOW() - INTERVAL 10 MINUTE" 2>/dev/null
echo "Listo: ya puede entrar al portal como '$1'."
