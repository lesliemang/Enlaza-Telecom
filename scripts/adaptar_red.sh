#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | adaptar_red.sh
# Cambia las IP de ejemplo (192.168.10.x) por las de su laboratorio
# en los datos iniciales y en la configuración del portal.
# Ejecutar ANTES de instalar_portal.sh, desde la carpeta del repo:
#   ./scripts/adaptar_red.sh <red/mascara> <ip_servidor> <ip_pbx1> <ip_pbx2>
#   ej: ./scripts/adaptar_red.sh 10.10.10.0/24 10.10.10.129 10.10.10.130 10.10.10.131
# =============================================================
set -euo pipefail
[ $# -eq 4 ] || { sed -n '6,8p' "$0"; exit 1; }
RED="$1"; SRV="$2"; PBX1="$3"; PBX2="$4"
PREF="$(echo "$SRV" | cut -d. -f1-3)"
REPO="$(cd "$(dirname "$0")/.." && pwd)"

for f in "$REPO/db/datos_iniciales.sql" "$REPO/portal/config.example.php" /var/www/html/portal/config.php; do
  [ -f "$f" ] || continue
  sed -i \
    -e "s#'192\.168\.10\.0/25'#'${RED}'#g" \
    -e "s#'192\.168\.10\.128/25'#'${RED}'#g" \
    -e "s#'192\.168\.10\.130'#'${PBX2}'#g" \
    -e "s#'192\.168\.10\.20'#'${PBX1}'#g" \
    -e "s#'192\.168\.10\.10'#'${SRV}'#g" \
    -e "s#'192\.168\.10\.\([0-9]*\)'#'${PREF}.\1'#g" \
    "$f"
  echo "· actualizado: $f"
done

# Si la base ya existe, actualizar también los datos cargados
if command -v mysql >/dev/null && sudo mysql -N -e 'SELECT 1 FROM enlaza_pice.sedes LIMIT 1' &>/dev/null; then
  sudo mysql enlaza_pice -e "
    UPDATE sedes SET red='${RED}' WHERE id IN (1,2);
    UPDATE equipos SET ip='${SRV}'  WHERE codigo='ENZ-SRV-001';
    UPDATE equipos SET ip='${PBX1}' WHERE codigo='ENZ-PBX-001';
    UPDATE equipos SET ip='${PBX2}' WHERE codigo='ENZ-PBX-002';
    UPDATE equipos SET ip=CONCAT('${PREF}.', SUBSTRING_INDEX(ip,'.',-1))
      WHERE ip LIKE '192.168.10.%';"
  echo "· base de datos enlaza_pice actualizada"
fi
echo "Listo. Red ${RED} · servidor ${SRV} · PBX1 ${PBX1} · PBX2 ${PBX2}"
