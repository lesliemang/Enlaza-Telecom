# Telefonía IP de ENLAZA Telecom — Configuración de las dos centrales Issabel

## Topología

| Central | Sede | IP (ejemplo) | Extensiones | Troncal hacia la otra central |
|---|---|---|---|---|
| **PBX1** | Matriz Ambato | 192.168.10.20 | 1001 Gerencia · 1002 Soporte | `enlaza-matriz-sucursal` → 192.168.10.130 |
| **PBX2** | Sucursal Riobamba | 192.168.10.130 | 2001 Ventas · 2002 Proyectos | `enlaza-sucursal-matriz` → 192.168.10.20 |

> En el laboratorio todas las VMs comparten la red 192.168.10.0/24. El plan de direccionamiento reserva **192.168.10.0/25 para la matriz** y **192.168.10.128/25 para la sucursal**, listo para separarse con un router o VPN en producción. Si su red es otra, cambie las IP en este documento, en `portal/config.php` y en `db/datos_iniciales.sql`.

Los menús que se indican son de Issabel 4/5: **PBX → PBX Configuration**. Después de cada bloque pulse la barra roja **Apply Config**.

---

## 1. Datos básicos de cada central
1. Instalar Issabel en cada VM (ISO oficial), con IP fija: `nmtui` o en la instalación.
2. Cambiar el nombre del host: PBX1 `pbx1-matriz.enlaza.local`, PBX2 `pbx2-sucursal.enlaza.local`.
3. Entrar a `https://<IP>` con el usuario `admin`.

## 2. Extensiones (Extensions → Add Extension → Generic SIP Device)

| Central | User Extension | Display Name | Secret |
|---|---|---|---|
| PBX1 | 1001 | Gerencia General | *(clave fuerte, no la suban a GitHub)* |
| PBX1 | 1002 | Soporte Tecnico NOC | *(clave fuerte)* |
| PBX2 | 2001 | Ventas Riobamba | *(clave fuerte)* |
| PBX2 | 2002 | Proyectos Instalacion | *(clave fuerte)* |

En cada extensión: **NAT = No** (misma LAN), **dtmfmode = rfc2833**.

## 3. Troncal SIP entre centrales (Trunks → Add SIP Trunk)

### En PBX1
- **Trunk Name:** `enlaza-matriz-sucursal`
- **Outbound CallerID:** dejar vacío (se envía la extensión)
- **PEER Details → Trunk Name:** `pbx2`
```
type=friend
host=192.168.10.130
context=from-internal
qualify=yes
insecure=port,invite
disallow=all
allow=ulaw&alaw
dtmfmode=rfc2833
canreinvite=no
```
- Dejar **USER Details** y **Register String** vacíos (troncal por IP, sin registro).

### En PBX2
- **Trunk Name:** `enlaza-sucursal-matriz`
- **PEER Details → Trunk Name:** `pbx1`
```
type=friend
host=192.168.10.20
context=from-internal
qualify=yes
insecure=port,invite
disallow=all
allow=ulaw&alaw
dtmfmode=rfc2833
canreinvite=no
```

> `context=from-internal` permite que la llamada que llega por la troncal marque directamente una extensión local. Como la troncal solo acepta tráfico de la IP de la otra central (`host=`), es aceptable en la red interna. En producción se usaría `from-trunk` + rutas entrantes.

Verificación en la consola (**Tools → Asterisk CLI** o `asterisk -rvvv`):
```
sip show peers          # pbx2 / pbx1 debe aparecer "OK (x ms)"
```

## 4. Rutas salientes (Outbound Routes → Add Route)

| Central | Route Name | Dial Pattern | Trunk |
|---|---|---|---|
| PBX1 | `a-sucursal` | `2XXX` | enlaza-matriz-sucursal |
| PBX2 | `a-matriz` | `1XXX` | enlaza-sucursal-matriz |

Con esto 1001 marca 2001 y la llamada cruza la troncal.

## 5. IVR corporativo (en PBX1)

### 5.1 Grabación
Texto del mensaje (grabarlo con voz de un integrante o con un generador de voz):

> «Gracias por llamar a ENLAZA Telecom, conectamos tus sedes. Para Ventas, marque 1. Para Soporte técnico, marque 2. Para Proyectos e instalaciones, marque 3. Para Gerencia, marque 4.»

Convertir a formato telefónico (8 kHz, mono, 16 bits) en cualquier Linux:
```
sox mensaje.wav -r 8000 -c 1 -b 16 ivr-enlaza.wav
```
Subirlo en **Admin → System Recordings → Upload** con el nombre `ivr-enlaza`.
*(Alternativa: desde un softphone marcar `*77` para grabar y `*99` para escucharla.)*

### 5.2 Destinos remotos (Misc Destinations → Add)
Las opciones de Ventas y Proyectos están en la otra central, así que se crean como destinos marcables:

| Description | Dial |
|---|---|
| Ventas Riobamba | 2001 |
| Proyectos Riobamba | 2002 |

### 5.3 IVR (IVR → Add IVR)
- **Name:** `IVR-ENLAZA` · **Announcement:** `ivr-enlaza` · **Timeout:** 7 s · **Invalid/Timeout retries:** 2
- Opciones:

| Tecla | Destino |
|---|---|
| 1 | Misc Destination → Ventas Riobamba (2001) |
| 2 | Extension → 1002 Soporte |
| 3 | Misc Destination → Proyectos Riobamba (2002) |
| 4 | Extension → 1001 Gerencia |
| i (inválida) / t (tiempo agotado) | Extension → 1002 Soporte |

### 5.4 Número para probar el IVR (Misc Applications → Add)
- **Description:** IVR ENLAZA · **Feature Code:** `7000` · **Destination:** IVR → IVR-ENLAZA

Desde cualquier extensión (incluso de PBX2, si agrega `7XXX` a la ruta `a-matriz`) se marca **7000** y suena el menú.

### 5.5 Ruta entrante (Inbound Routes → Add)
- **Description:** Entrante principal · DID/CID vacíos (any) · **Destination:** IVR → IVR-ENLAZA

## 6. Softphones
Use MicroSIP (Windows), Zoiper o Linphone (Windows/Android).

| Campo | Valor |
|---|---|
| SIP Server / Domain | IP de la central (PBX1 para 1XXX, PBX2 para 2XXX) |
| Username / Auth user | número de extensión |
| Password | el *secret* de la extensión |
| Transporte | UDP 5060 |

Comprobar registro en la CLI: `sip show peers` (las extensiones deben aparecer con IP y estado OK).

## 7. Pruebas de llamadas
| Prueba | Marcar | Resultado esperado |
|---|---|---|
| Local matriz | 1001 → 1002 | timbra y hay audio en ambos sentidos |
| Local sucursal | 2001 → 2002 | idem |
| Entre centrales | 1001 → 2001 | la llamada cruza `enlaza-matriz-sucursal` |
| Entre centrales | 2002 → 1002 | cruza `enlaza-sucursal-matriz` |
| IVR | 1001 → 7000, tecla 1 | atiende Ventas 2001 en la sucursal |

## 8. Identificar SIP y RTP
En la central durante una llamada:
```
tcpdump -ni any -w /tmp/llamada.pcap 'port 5060 or portrange 10000-20000'
```
Abrir el archivo en Wireshark (copiarlo con `scp root@192.168.10.20:/tmp/llamada.pcap .`):
- Filtro `sip`: se ven **REGISTER, INVITE, 100 Trying, 180 Ringing, 200 OK, ACK, BYE**.
- Filtro `rtp` (si no aparece: *Analyze → Enable Protocols → rtp_udp*): flujos de voz UDP en puertos 10000–20000, códec G.711 (PCMU/PCMA).
- **Telephony → VoIP Calls → Flow Sequence** dibuja el diagrama de la llamada; **Play Streams** reproduce el audio.

Puertos a permitir en el firewall de cada central: **UDP 5060** (SIP) y **UDP 10000–20000** (RTP).

## 9. Respaldo de la configuración
En cada central: **System → Backup/Restore → Backup** y guardar el `.tar` fuera del repositorio (contiene claves).
