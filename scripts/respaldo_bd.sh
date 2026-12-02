#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | respaldo_bd.sh
# Respaldo comprimido de las bases del portal y de WordPress,
# con rotación (se conservan los últimos N días).
# Credenciales: /root/.my.cnf  (nunca dentro del script)
#   [client]
#   user=root
#   password=********
# Programar: crontab -e  ->  0 2 * * * /opt/enlaza/scripts/respaldo_bd.sh
# =============================================================
set -euo pipefail

DESTINO="/srv/enlaza/respaldos"
# La base de WordPress se toma de wp-config.php (si no, "wordpress")
WP_BD=$(grep -oP "DB_NAME',\s*'\K[^']+" /var/www/html/wp-config.php 2>/dev/null || echo wordpress)
BASES=(enlaza_pice "$WP_BD")
DIAS=7
FECHA=$(date +%Y%m%d_%H%M%S)
LOG="/var/log/enlaza/respaldos.log"

mkdir -p "$DESTINO" "$(dirname "$LOG")"
chmod 750 "$DESTINO"

for bd in "${BASES[@]}"; do
  archivo="${DESTINO}/${bd}_${FECHA}.sql.gz"
  if mysqldump --single-transaction --routines --triggers "$bd" | gzip > "$archivo"; then
    echo "$(date '+%F %T') OK    $bd -> $archivo ($(du -h "$archivo" | cut -f1))" | tee -a "$LOG"
  else
    echo "$(date '+%F %T') ERROR $bd" | tee -a "$LOG"
    rm -f "$archivo"
  fi
done

# Rotación
borrados=$(find "$DESTINO" -name '*.sql.gz' -mtime +"$DIAS" -print -delete | wc -l)
echo "$(date '+%F %T') Rotación: $borrados respaldo(s) con más de $DIAS días eliminados" | tee -a "$LOG"
echo "Respaldos actuales:"
ls -lh "$DESTINO" | tail -n +2
