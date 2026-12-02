# Guion de pruebas de aceptación en vivo — ENLAZA Telecom

**Tiempos:** 5 min presentación · 15 min demostración · 5 min defensa individual.
Antes de empezar: las 3 VMs encendidas, `estado_servidor.sh` sin servicios detenidos, softphones registrados, Wireshark abierto, pestañas del navegador listas (sitio, portal, GitHub, Uptime Kuma).

| # | Prueba del docente | Quién | Qué hacer y decir | Resultado esperado |
|---|---|---|---|---|
| 1 | Presentar la empresa y acceder al sitio desde un cliente | (Integrante 4) | Desde el cliente y desde un celular abrir `http://192.168.10.10` | Sitio ENLAZA con logo y menú |
| 2 | Navegar secciones y probar contacto | (Integrante 4) | Recorrer Inicio → Nosotros → Servicios → Soluciones → Contacto; enviar el formulario; en wp-admin abrir *Mensajes* | Mensaje recibido y guardado |
| 3 | SSH y transferir un archivo | (Integrante 1) | `ssh noc@192.168.10.10` (se ve el banner ENLAZA); `scp prueba.txt soporte@192.168.10.10:/srv/enlaza/compartido/` y traerlo de vuelta | Ingreso remoto y archivo transferido en ambos sentidos |
| 4 | Verificar servicios, usuarios y permisos | (Integrante 1) | `sudo /opt/enlaza/scripts/estado_servidor.sh`; `id soporte`; `su - soporte -c 'sudo whoami'` (falla) y `ls -ld /srv/enlaza/compartido` | Servicios activos; usuarios con permisos distintos |
| 5 | Contenedor, script y repositorio | (Integrante 1) | `docker ps`; abrir `:3001`; ejecutar `respaldo_bd.sh`; mostrar GitHub (commits de cada integrante, README, sin claves) | Contenedor Up, respaldo creado, repo actualizado |
| 6 | Iniciar y cerrar sesión en el portal | (Integrante 2) | Entrar con `admin`; luego cerrar sesión y entrar con `consulta` para mostrar que no ve botones de editar ni Administración | Roles diferenciados |
| 7 | Indicadores reales y variación de carga | (Integrante 2) | Portal → Monitoreo. En SSH: `sudo /opt/enlaza/scripts/carga_controlada.sh 45`. Comparar con `top` en la terminal | La CPU sube en la gráfica y vuelve a bajar al terminar |
| 8 | Detectar la detención de un servicio no crítico y restaurarlo | (Integrante 2) | `docker stop enlaza-kuma` → en ≤ 5 s el portal marca *Uptime Kuma (Docker)* en **rojo, Detenido** y "4 de 5". Restaurar: `docker start enlaza-kuma` → vuelve a verde | Detección y recuperación visibles |
| 9 | Registrar, consultar, modificar o eliminar | (Integrante 2) | Inventario → *Registrar equipo* (ej. switch de la sucursal). Probar la validación con una IP de otra sede. Buscar por código, editar el estado a *Mantenimiento*, *Verificar* disponibilidad, eliminar con admin | Validaciones y CRUD completos |
| 10 | Resultados y persistencia en MariaDB | (Integrante 2) | Mostrar tarjetas por sede, historial del equipo, exportar CSV. En SSH: `sudo mysql enlaza_pice -e "SELECT codigo,estado,ip FROM equipos; SELECT * FROM movimientos ORDER BY id DESC LIMIT 5;"` | Los datos están en la BD |
| 11 | Llamadas locales y entre centrales; IVR | (Integrante 3) | 1001 → 1002 (local), 2001 → 2002 (local), 1001 → 2001 (entre centrales), 1002 → 7000 y tecla 1 (IVR → Ventas en sucursal) | Todas timbran con audio |
| 12 | Directorio e identificar SIP y RTP | (Integrante 3) | Portal → Telefonía IP (centrales en línea, directorio). Wireshark durante una llamada: filtro `sip` (INVITE, 180, 200 OK, BYE) y `rtp`; *Telephony → VoIP Calls → Flow Sequence* | Señalización y voz identificadas |

## Preguntas probables en la defensa (prepare su respuesta)
- ¿De dónde salen los datos de CPU y RAM? → `/proc/stat` y `/proc/meminfo`, leídos por PHP en `includes/metricas.php`; el navegador los pide cada 3 s a `api/metricas.php`.
- ¿Cómo sabe el portal que un servicio está detenido? → `pice-estado` (root) ejecuta `systemctl is-active` y `docker inspect` cada 5 s y escribe un JSON; Apache solo lo lee. Si falta, prueba el puerto TCP.
- ¿Por qué Apache no ejecuta `systemctl` directamente? → Principio de mínimo privilegio y SELinux: el usuario `apache` no debe tener permisos de root.
- ¿Cómo se protegen las contraseñas? → `password_hash` (bcrypt), nunca en texto plano; credenciales de BD fuera del repositorio.
- ¿Cómo evitan inyección SQL? → Consultas preparadas PDO con parámetros.
- ¿Qué valida la aplicación? → Formato de código, IPv4 válida y dentro de la red de la sede, MAC, puerto 1–65535, fecha no futura, unicidad de código/serie/IP.
- ¿Diferencia entre SIP y RTP? → SIP señaliza (UDP 5060), RTP transporta la voz (UDP 10000–20000).
- ¿Cómo viaja una llamada 1001 → 2001? → PBX1 compara el patrón `2XXX` de la ruta saliente, la envía por la troncal SIP a PBX2, que la entrega a la extensión 2001.
- Cambios en vivo que puede pedir el docente: agregar una extensión 1003 en Issabel y en el directorio; agregar un tipo o campo al inventario; cambiar el intervalo de actualización (`setInterval(actualizar, 3000)` en `assets/app.js`); abrir un puerto en firewalld.
