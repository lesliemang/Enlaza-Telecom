# Tema WordPress de ENLAZA Telecom — instalación

Archivo: **`enlaza-telecom.zip`** (no hace falta descomprimirlo).

## Instalar
1. Entrar a `http://<IP-servidor>/wp-admin`.
2. **Apariencia → Temas → Añadir nuevo tema → Subir tema** → elegir `enlaza-telecom.zip` → **Instalar ahora** → **Activar**.
3. Al activarlo, el tema crea solo las páginas **Inicio, Nosotros, Servicios, Soluciones y Contacto**, el menú principal, la portada y el nombre del sitio. No hay que crear nada a mano.

> Si WordPress dice que el archivo supera el tamaño permitido o pide datos FTP, ejecute en el servidor:
> `sudo chown -R apache:apache /var/www/html/wp-content && sudo restorecon -Rv /var/www/html/wp-content`
> y vuelva a intentarlo.

## Personalizar (2 minutos)
**Apariencia → Personalizar → Datos de ENLAZA**:
- Teléfono, WhatsApp, correo, direcciones de matriz y sucursal, horario.
- **URL del Portal PICE** (por defecto `/portal/`).
- **Integrantes 1–4: nombre y rol** → aparecen en la página Nosotros con sus iniciales.

## Formulario de contacto (mecanismo funcional)
- Está en la página **Contacto** y funciona **sin plugins**.
- Valida en el servidor (nombre, correo, servicio, mensaje de 10 a 2000 caracteres, aceptación), tiene protección anti-spam (campo trampa, nonce y límite de un envío cada 30 s por IP) y conserva lo escrito si hay errores.
- Cada mensaje queda **guardado en la base de datos** y se ve en el escritorio, menú **Mensajes**, con correo, teléfono, empresa y servicio. Si el servidor tiene correo configurado, también avisa por e-mail al administrador.
- **Prueba en vivo:** enviar el formulario desde un celular → abrir *wp-admin → Mensajes*.

## Qué incluye cada página
| Página | Contenido |
|---|---|
| Inicio | Portada con mapa animado de la red, cifras, 4 servicios, por qué ENLAZA con vista del Portal, sectores, proceso en 4 pasos y llamada a la acción |
| Nosotros | Historia, misión, visión, valores, equipo (desde Personalizar) y sedes con sus extensiones |
| Servicios | Detalle de los 4 servicios: qué incluye, tecnologías y botón "Cotizar este servicio" (llega al formulario con el servicio ya elegido) |
| Soluciones | Soluciones por sector con resultado esperado, proceso y preguntas frecuentes |
| Contacto | Formulario funcional, datos de contacto, sedes y acceso al Portal |
| Portal | Botón fijo en la cabecera y en el pie que lleva a `/portal/` |

Extras: diseño adaptable a celular con menú lateral, botón flotante de WhatsApp, cabecera fija, animaciones suaves y logo/colores de la marca. Lo que escriban en el editor de cada página aparece debajo de las secciones del tema.
