#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | carga_controlada.sh
# Genera carga de CPU CONTROLADA y con tiempo límite para demostrar
# que el monitoreo del portal es real. Se detiene sola.
# Uso: ./carga_controlada.sh [segundos=45] [nucleos=todos]
# Ctrl+C la detiene de inmediato.
# =============================================================
set -u
SEG="${1:-45}"
NUC="${2:-$(nproc)}"

if ! [[ "$SEG" =~ ^[0-9]+$ ]] || [ "$SEG" -gt 300 ]; then
  echo "Indique segundos entre 1 y 300."; exit 1
fi

echo "Generando carga en $NUC núcleo(s) durante $SEG s… observe el Portal PICE (Monitoreo)."
pids=()
limpiar() { kill "${pids[@]}" 2>/dev/null; echo; echo "Carga detenida. La CPU debe volver a valores normales."; }
trap limpiar EXIT INT TERM

for _ in $(seq "$NUC"); do
  timeout "$SEG" sh -c 'while :; do :; done' &
  pids+=($!)
done

for ((i = SEG; i > 0; i--)); do
  printf '\r  Restan %3d s  · carga: %s ' "$i" "$(cut -d' ' -f1 /proc/loadavg)"
  sleep 1
done
