#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | pice_estado.sh
# Recolector de estado de servicios para el Portal PICE.
# Corre como servicio systemd (root) y cada 5 s escribe
# /var/lib/pice/estado.json con el estado real de systemd y Docker.
# Apache solo LEE este archivo: no necesita permisos de root.
# =============================================================
set -u

SALIDA_DIR="/var/lib/pice"
SALIDA="${SALIDA_DIR}/estado.json"
INTERVALO="${INTERVALO:-5}"
UNIDADES=(httpd mariadb sshd docker firewalld crond)
CONTENEDORES=(enlaza-kuma)

mkdir -p "$SALIDA_DIR"
chmod 755 "$SALIDA_DIR"

while true; do
  json='{"generado":"'"$(date '+%Y-%m-%d %H:%M:%S')"'","servicios":{'
  sep=''
  for u in "${UNIDADES[@]}"; do
    est=$(systemctl is-active "$u" 2>/dev/null)
    json+="${sep}\"${u}\":\"${est:-unknown}\""
    sep=','
  done
  for c in "${CONTENEDORES[@]}"; do
    if command -v docker >/dev/null 2>&1 && \
       [ "$(docker inspect -f '{{.State.Running}}' "$c" 2>/dev/null)" = "true" ]; then
      est="active"
    else
      est="inactive"
    fi
    json+="${sep}\"contenedor:${c}\":\"${est}\""
  done
  json+='}}'

  # Escritura atómica: se escribe en un temporal y se renombra
  tmp=$(mktemp "${SALIDA_DIR}/.estado.XXXX")
  printf '%s\n' "$json" > "$tmp"
  chmod 644 "$tmp"
  mv -f "$tmp" "$SALIDA"
  sleep "$INTERVALO"
done
