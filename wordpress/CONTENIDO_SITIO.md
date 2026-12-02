# Sitio corporativo WordPress — ENLAZA Telecom

Contenido listo para copiar en cada página. Tema sugerido: **Astra** o **Kadence** (gratis), con los colores de `identidad/IDENTIDAD.md`.

**Ajustes generales** (Apariencia → Personalizar):
- Título: `ENLAZA Telecom` · Descripción corta: `Conectamos tus sedes, simplificamos tu tecnología`
- Logo: `identidad/logo.png` · Icono del sitio: `identidad/isotipo.png`
- Colores: principal `#0F2A4A`, enlaces/botones `#12B5A6`, acento `#F5A524`
- Ajustes → Lectura: *Página de inicio estática* = **Inicio**
- Ajustes → Enlaces permanentes: *Nombre de la entrada*

**Menú principal** (Apariencia → Menús): Inicio · Nosotros · Servicios · Soluciones · Contacto · **Portal** (enlace personalizado `/portal/`, con clase CSS `boton-portal`)

---

## Página: Inicio

**Bloque portada (Cover) con fondo azul `#0F2A4A`:**
# Conectamos tus sedes, simplificamos tu tecnología
Redes, telefonía IP y servidores para empresas con más de una oficina en el centro del país.
[Botón: Solicitar diagnóstico gratuito → /contacto] [Botón secundario: Ver servicios → /servicios]

**Bloque 3 columnas:**
- **Redes empresariales** — Cableado, Wi-Fi y direccionamiento que no se cae en hora pico.
- **Telefonía IP** — Tus sucursales a una extensión de distancia, sin costo por minuto.
- **Servidores y soporte** — Sitio web, bases de datos y respaldos monitoreados 24/7.

**Bloque cifras:** 2 sedes propias (Ambato y Riobamba) · 4 líneas de servicio · 100 % software libre · Soporte remoto en menos de 30 minutos

**Bloque llamada a la acción:** ¿Tus sucursales se comunican por WhatsApp? Te mostramos cómo unirlas en una sola central. [Hablemos → /contacto]

## Página: Nosotros
**Quiénes somos**
ENLAZA Telecom nace en Ambato como emprendimiento de ingenieros en Telecomunicaciones que vieron un problema repetido en las pymes de la Sierra centro: empresas con dos, tres o más locales que funcionan como islas, con redes improvisadas, llamadas entre sucursales por celular y equipos que nadie sabe dónde están.

**Misión:** Integrar la red, la telefonía y los servidores de las pymes multisede con tecnología abierta, para que trabajen como una sola oficina.

**Visión:** Ser en 2030 el aliado tecnológico de referencia de las empresas multisede de Tungurahua, Chimborazo y Cotopaxi.

**Valores:** Claridad (explicamos sin tecnicismos) · Responsabilidad (lo que se instala se documenta) · Apertura (software libre, sin amarrar al cliente) · Cercanía (soporte local).

**Equipo:** *(foto y rol de cada integrante)*

## Página: Servicios
### Redes empresariales
Diseño e instalación de cableado estructurado categoría 6, Wi-Fi corporativo, segmentación por VLAN y plan de direccionamiento IP documentado.
### Comunicaciones unificadas
Centrales IP Issabel/Asterisk por sede, interconectadas por troncal SIP; extensiones, IVR con el mensaje de tu empresa, directorio corporativo y softphones en celulares.
### Servidores y alojamiento
Servidores Rocky Linux con Apache, PHP y MariaDB; alojamiento de tu sitio web; servicios en contenedores Docker; respaldos automáticos diarios.
### Monitoreo y soporte (NOC)
Supervisión de CPU, memoria, disco y servicios; inventario tecnológico de todos tus equipos por sede; atención de incidencias y soporte remoto por SSH.

## Página: Soluciones
**Para comercios e importadoras con varios locales** — Una central por local, extensiones de 4 dígitos entre ciudades y el inventario de cajas, cámaras y equipos de cada sucursal.
**Para cooperativas con agencias** — Red segmentada, telefonía con IVR para atención al socio y monitoreo de los servidores de cada agencia.
**Para clínicas y laboratorios** — Comunicación interna entre consultorios y puntos de toma de muestras, respaldo diario de la base de datos.
**Para unidades educativas con varios campus** — Wi-Fi por campus, extensiones para cada área administrativa y soporte técnico programado.

**Cómo trabajamos:** 1. Diagnóstico gratuito en sitio → 2. Propuesta y cotización → 3. Implementación documentada → 4. Monitoreo y soporte mensual.

## Página: Contacto
Texto: ¿Quieres un diagnóstico gratuito de tu red o tu telefonía? Escríbenos y te respondemos en el mismo día hábil.

**Formulario (mecanismo funcional):**
1. Plugins → Añadir nuevo → instalar y activar **Contact Form 7** y **Flamingo**.
   - *Contact Form 7* crea el formulario; *Flamingo* guarda cada mensaje en la base de datos de WordPress (menú Flamingo → Mensajes entrantes), así funciona aunque el servidor no tenga correo configurado.
2. Contacto → Añadir nuevo, con este contenido:
```
<label> Nombre y empresa [text* nombre] </label>
<label> Correo [email* correo] </label>
<label> Teléfono [tel telefono] </label>
<label> Servicio de interés
[select servicio "Redes empresariales" "Telefonía IP" "Servidores y alojamiento" "Monitoreo y soporte"] </label>
<label> Mensaje [textarea* mensaje] </label>
[submit "Solicitar diagnóstico"]
```
3. Copiar el shortcode `[contact-form-7 id="..."]` en la página Contacto.
4. Debajo: Matriz Ambato · Sucursal Riobamba · soporte@enlaza.ec · Extensión de soporte 1002.

**Prueba en vivo:** enviar el formulario desde otro equipo y mostrar el mensaje en *Flamingo → Mensajes entrantes*.

## Página: Portal (opcional)
Si prefieren una página en lugar del enlace directo: texto «Acceso exclusivo para el equipo y clientes de ENLAZA Telecom» + botón «Ingresar al Portal PICE» → `/portal/`.
