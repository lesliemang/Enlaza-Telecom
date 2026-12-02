#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | claves_portal.sh
# Deja el portal con SOLO 3 usuarios (admin, tecnico, consulta)
# y pide por teclado la contraseña de cada uno (mínimo 8 caracteres).
# Uso: sudo /opt/enlaza/scripts/claves_portal.sh
# =============================================================
set -uo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Ejecutar como root (sudo)."; exit 1; }
export PICE_CONFIG=/var/www/html/portal/config.php
CREAR=/opt/enlaza/scripts/crear_usuario_portal.php

# Quitar cualquier otro usuario del portal
mysql enlaza_pice -e "DELETE FROM usuarios WHERE usuario NOT IN ('admin','tecnico','consulta');" 2>/dev/null \
  || echo "(aviso) no se pudieron borrar otros usuarios; se continúa"

pedir() { # usuario "Nombre" rol
  while true; do
    echo
    echo "== Usuario: $1 (rol $3)"
    php "$CREAR" "$1" "$2" "$3" && break
    echo "   Intente de nuevo (mínimo 8 caracteres)."
  done
}

pedir admin    "Administrador NOC"   admin
pedir tecnico  "Tecnico de campo"    tecnico
pedir consulta "Usuario de consulta" consulta

echo
echo "Usuarios del portal:"
mysql enlaza_pice -e "SELECT usuario, nombre, rol, activo FROM usuarios ORDER BY id;"
