#!/usr/bin/env bash
# =============================================================
# ENLAZA Telecom | estado_servidor.sh
# Reporte rápido del servidor para el administrador.
# Uso: ./estado_servidor.sh            -> muestra en pantalla
#      ./estado_servidor.sh --guardar  -> además guarda en /var/log/enlaza/
# =============================================================
set -u
VERDE='\e[32m'; ROJO='\e[31m'; AMAR='\e[33m'; NEG='\e[1m'; FIN='\e[0m'

linea() { printf '%*s\n' 60 '' | tr ' ' '-'; }

reporte() {
  echo -e "${NEG}ENLAZA Telecom · Reporte del servidor${FIN}"
  echo "Servidor : $(hostname)  ($(hostname -I | awk '{print $1}'))"
  echo "Sistema  : $(. /etc/os-release && echo "$PRETTY_NAME") · kernel $(uname -r)"
  echo "Fecha    : $(date '+%d/%m/%Y %H:%M:%S')"
  echo "Actividad: $(uptime -p)"
  linea
  # CPU: dos lecturas de /proc/stat separadas 1 s
  read -r _ u1 n1 s1 i1 w1 x1 y1 z1 _ < /proc/stat; sleep 1
  read -r _ u2 n2 s2 i2 w2 x2 y2 z2 _ < /proc/stat
  ocup=$(( (u2+n2+s2+x2+y2+z2) - (u1+n1+s1+x1+y1+z1) ))
  tot=$(( ocup + (i2+w2) - (i1+w1) ))
  echo "CPU      : $(( tot > 0 ? 100*ocup/tot : 0 )) %   (carga: $(cut -d' ' -f1-3 /proc/loadavg))"
  free -h | awk '/^Mem:/ {print "RAM      : " $3 " usados de " $2 " (disponible " $7 ")"}'
  df -h / | awk 'NR==2 {print "Disco /  : " $3 " usados de " $2 " (" $5 ")"}'
  linea
  echo -e "${NEG}Servicios${FIN}"
  for s in httpd mariadb sshd docker firewalld crond pice-estado; do
    if systemctl is-active --quiet "$s"; then
      echo -e "  ${VERDE}●${FIN} $s activo"
    else
      echo -e "  ${ROJO}●${FIN} $s DETENIDO"
    fi
  done
  if command -v docker >/dev/null; then
    echo -e "${NEG}Contenedores${FIN}"
    docker ps -a --format '  {{.Names}}  ->  {{.Status}}  {{.Ports}}' 2>/dev/null || echo "  (sin permisos para docker)"
  fi
  linea
  echo -e "${NEG}Puertos en escucha${FIN}"
  ss -tlnp 2>/dev/null | awk 'NR>1 {print "  " $4}' | sort -u | head -15
  linea
  echo -e "${NEG}Usuarios conectados${FIN}"
  who | sed 's/^/  /'
  echo -e "${NEG}Últimos ingresos SSH${FIN}"
  last -n 5 -w 2>/dev/null | head -5 | sed 's/^/  /'
  ALERTA=$(df / | awk 'NR==2 {gsub("%",""); print $5}')
  if [ "$ALERTA" -ge 85 ]; then echo -e "${AMAR}⚠ Disco raíz al ${ALERTA}%: revisar respaldos y logs.${FIN}"; fi
}

if [ "${1:-}" = "--guardar" ]; then
  mkdir -p /var/log/enlaza
  ARCH="/var/log/enlaza/reporte_$(date +%Y%m%d_%H%M%S).txt"
  reporte | tee >(sed 's/\x1b\[[0-9;]*m//g' > "$ARCH")
  echo "Reporte guardado en $ARCH"
else
  reporte
fi
