# ENLAZA: mostrar las IP de acceso al iniciar sesion
for d in $(ls /sys/class/net | grep -E '^(ens|eth)'); do
  ip -4 -br a show "$d" | awk '{printf "   %-8s %s\n",$1,$3}'
done
