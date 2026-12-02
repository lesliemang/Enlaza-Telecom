<?php
/**
 * Portada (Inicio)
 */
if (!defined('ABSPATH')) { exit; }
get_header();
$servicios = [
    ['red', 'Redes empresariales', 'Cableado estructurado, Wi-Fi corporativo y direccionamiento IP documentado que no se cae en hora pico.', 'redes'],
    ['telefono', 'Comunicaciones unificadas', 'Una central IP por sede, unidas por troncal SIP: tus sucursales a una extensión de distancia, sin costo por minuto.', 'telefonia'],
    ['servidores', 'Servidores y alojamiento', 'Servidores Rocky Linux con tu sitio web, bases de datos y servicios en contenedores, con respaldos diarios.', 'servidores'],
    ['monitoreo', 'Monitoreo y soporte', 'Vigilamos CPU, memoria, disco y servicios; inventariamos tus equipos y atendemos incidencias de forma remota.', 'monitoreo'],
];
?>
<section class="heroe">
  <div class="contenedor heroe__rejilla">
    <div class="heroe__texto">
      <span class="etiqueta etiqueta--claro"><?php echo enlaza_icono('enlace', 16); ?> Ingeniería en telecomunicaciones · Ambato y Riobamba</span>
      <h1>Conectamos tus sedes, <span>simplificamos tu tecnología.</span></h1>
      <p class="heroe__lead">Red, telefonía IP, servidores y soporte para empresas con más de una oficina. Un solo proveedor, un solo responsable y cero licencias.</p>
      <div class="heroe__botones">
        <a class="boton boton--acento boton--grande" href="<?php echo esc_url(enlaza_url('contacto')); ?>">Solicitar diagnóstico gratuito <?php echo enlaza_icono('flecha', 18); ?></a>
        <a class="boton boton--contorno-claro boton--grande" href="<?php echo esc_url(enlaza_url('servicios')); ?>">Ver servicios</a>
      </div>
      <ul class="heroe__confianza">
        <li><?php echo enlaza_icono('check', 18); ?> Visita técnica sin costo</li>
        <li><?php echo enlaza_icono('check', 18); ?> Soporte local en la Sierra centro</li>
        <li><?php echo enlaza_icono('check', 18); ?> 100 % software libre</li>
      </ul>
    </div>

    <div class="heroe__visual" aria-hidden="true">
      <div class="tarjeta-red">
        <div class="tarjeta-red__cabeza"><span class="punto punto--ok"></span> Red ENLAZA · en línea</div>
        <svg viewBox="0 10 420 270" class="tarjeta-red__mapa">
          <defs>
            <linearGradient id="gl" x1="0" x2="1"><stop offset="0" stop-color="#12B5A6"/><stop offset="1" stop-color="#F5A524"/></linearGradient>
          </defs>
          <path d="M92 100 C 190 30, 230 30, 328 100" fill="none" stroke="url(#gl)" stroke-width="3" stroke-dasharray="8 8" class="flujo"/>
          <path d="M92 100 L 210 222 L 328 100" fill="none" stroke="#2c5584" stroke-width="2"/>
          <g><circle cx="92" cy="100" r="46" fill="#12B5A6"/><circle cx="92" cy="100" r="56" fill="none" stroke="#12B5A6" stroke-opacity=".3"/><text x="92" y="97" text-anchor="middle" fill="#fff" font-size="12" font-weight="700" font-family="Poppins, sans-serif">MATRIZ</text><text x="92" y="114" text-anchor="middle" fill="#e6fffb" font-size="11">Ambato</text></g>
          <g><circle cx="328" cy="100" r="46" fill="#F5A524"/><circle cx="328" cy="100" r="56" fill="none" stroke="#F5A524" stroke-opacity=".3"/><text x="328" y="97" text-anchor="middle" fill="#0F2A4A" font-size="12" font-weight="700" font-family="Poppins, sans-serif">SUCURSAL</text><text x="328" y="114" text-anchor="middle" fill="#0F2A4A" font-size="11">Riobamba</text></g>
          <g><circle cx="210" cy="222" r="44" fill="#fff"/><text x="210" y="219" text-anchor="middle" fill="#0F2A4A" font-size="11.5" font-weight="700" font-family="Poppins, sans-serif">SERVIDOR</text><text x="210" y="235" text-anchor="middle" fill="#5b6b80" font-size="10.5">Rocky Linux</text></g>
          <text x="210" y="40" text-anchor="middle" fill="#9fd9d2" font-size="12" font-weight="600">Troncal SIP · ext. 1XXX ⇄ 2XXX</text>
        </svg>
        <div class="tarjeta-red__chips">
          <div class="chip-dato"><small>Llamada en curso</small><strong>1001 → 2001</strong></div>
          <div class="chip-dato"><small>Servicios</small><strong>5 de 5 activos</strong></div>
          <div class="chip-dato"><small>Inventario</small><strong>Por sede</strong></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="cifras">
  <div class="contenedor cifras__rejilla">
    <div><strong>2</strong><span>sedes propias: Ambato y Riobamba</span></div>
    <div><strong>4</strong><span>líneas de servicio integradas</span></div>
    <div><strong>100 %</strong><span>software libre, sin licencias</span></div>
    <div><strong>&lt; 30 min</strong><span>primera respuesta de soporte remoto</span></div>
  </div>
</section>

<section class="seccion">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <span class="etiqueta">Servicios</span>
      <h2>Todo lo que tu empresa multisede necesita para trabajar como una sola oficina</h2>
      <p>Diseñamos, instalamos y operamos la tecnología de tus sedes de principio a fin.</p>
    </div>
    <div class="rejilla-4">
      <?php foreach ($servicios as [$ico, $tit, $txt, $ancla]) : ?>
        <article class="tarjeta-servicio">
          <span class="tarjeta-servicio__icono"><?php echo enlaza_icono($ico, 28); ?></span>
          <h3><?php echo esc_html($tit); ?></h3>
          <p><?php echo esc_html($txt); ?></p>
          <a class="enlace-flecha" href="<?php echo esc_url(enlaza_url('servicios') . '#' . $ancla); ?>">Ver detalle <?php echo enlaza_icono('flecha', 16); ?></a>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="seccion seccion--gris">
  <div class="contenedor dividido">
    <div>
      <span class="etiqueta">Por qué ENLAZA</span>
      <h2>Tus sedes, conectadas como si estuvieran en el mismo edificio</h2>
      <p>Muchas pymes con varios locales funcionan como islas: redes improvisadas, llamadas entre sucursales por celular y equipos que nadie sabe dónde están. Nosotros lo resolvemos con una sola plataforma.</p>
      <ul class="lista-check">
        <li><?php echo enlaza_icono('check', 20); ?><div><strong>Un solo proveedor</strong> para red, telefonía, servidores y soporte: un responsable, una factura.</div></li>
        <li><?php echo enlaza_icono('check', 20); ?><div><strong>Extensiones de 4 dígitos</strong> entre ciudades, sin costo por minuto.</div></li>
        <li><?php echo enlaza_icono('check', 20); ?><div><strong>Visibilidad real</strong>: ves el estado de tu servidor y el inventario de tus equipos en el Portal PICE.</div></li>
        <li><?php echo enlaza_icono('check', 20); ?><div><strong>Sin licencias</strong>: Rocky Linux, Asterisk, MariaDB y Docker; el ahorro va a hardware y soporte.</div></li>
      </ul>
    </div>
    <div class="maqueta-portal" aria-hidden="true">
      <div class="maqueta-portal__barra"><i></i><i></i><i></i><span>Portal PICE · Centro de operaciones</span></div>
      <div class="maqueta-portal__cuerpo">
        <div class="mini-kpi"><small>Servidor</small><strong class="verde">Activo</strong></div>
        <div class="mini-kpi"><small>CPU</small><strong>18 %</strong><i style="--v:18%"></i></div>
        <div class="mini-kpi"><small>RAM</small><strong>42 %</strong><i style="--v:42%"></i></div>
        <div class="mini-kpi"><small>Disco</small><strong>35 %</strong><i style="--v:35%"></i></div>
        <div class="mini-grafico"><svg viewBox="0 0 300 80" preserveAspectRatio="none"><polyline fill="none" stroke="#F5A524" stroke-width="2.5" points="0,60 25,55 50,58 75,40 100,45 125,30 150,48 175,35 200,50 225,28 250,38 275,32 300,40"/><polyline fill="none" stroke="#12B5A6" stroke-width="2.5" points="0,40 25,42 50,41 75,43 100,40 125,42 150,41 175,44 200,42 225,43 250,41 275,42 300,42"/></svg></div>
        <ul class="mini-servicios"><li>Apache <b>Operativo</b></li><li>MariaDB <b>Operativo</b></li><li>OpenSSH <b>Operativo</b></li><li>Docker <b>Operativo</b></li></ul>
      </div>
      <p class="maqueta-portal__nota">Vista ilustrativa · el portal muestra los datos reales de tu servidor</p>
    </div>
  </div>
</section>

<section class="seccion">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <span class="etiqueta">Soluciones</span>
      <h2>Pensado para los negocios de la Sierra centro</h2>
    </div>
    <div class="rejilla-4">
      <a class="tarjeta-sector" href="<?php echo esc_url(enlaza_url('soluciones')); ?>#comercios"><?php echo enlaza_icono('tienda', 30); ?><h3>Comercios e importadoras</h3><p>Locales en varias ciudades que necesitan hablar y facturar como uno solo.</p></a>
      <a class="tarjeta-sector" href="<?php echo esc_url(enlaza_url('soluciones')); ?>#cooperativas"><?php echo enlaza_icono('banco', 30); ?><h3>Cooperativas</h3><p>Agencias con red segura, IVR para el socio y servidores vigilados.</p></a>
      <a class="tarjeta-sector" href="<?php echo esc_url(enlaza_url('soluciones')); ?>#salud"><?php echo enlaza_icono('salud', 30); ?><h3>Clínicas y laboratorios</h3><p>Consultorios y puntos de toma de muestras comunicados al instante.</p></a>
      <a class="tarjeta-sector" href="<?php echo esc_url(enlaza_url('soluciones')); ?>#educacion"><?php echo enlaza_icono('escuela', 30); ?><h3>Unidades educativas</h3><p>Varios campus con Wi-Fi, extensiones por área y soporte programado.</p></a>
    </div>
  </div>
</section>

<section class="seccion seccion--gris">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <span class="etiqueta">Cómo trabajamos</span>
      <h2>De la visita técnica al soporte mensual, en cuatro pasos</h2>
    </div>
    <ol class="pasos">
      <li><span>01</span><h3>Diagnóstico gratuito</h3><p>Visitamos tus sedes y levantamos red, equipos y necesidades de comunicación.</p></li>
      <li><span>02</span><h3>Propuesta clara</h3><p>Cotización por fases, sin tecnicismos y con el plan de direccionamiento.</p></li>
      <li><span>03</span><h3>Implementación documentada</h3><p>Instalamos, configuramos y te entregamos todo por escrito.</p></li>
      <li><span>04</span><h3>Monitoreo y soporte</h3><p>Vigilamos tu plataforma y atendemos incidencias de forma remota o en sitio.</p></li>
    </ol>
  </div>
</section>

<?php enlaza_cta(); ?>
<?php get_footer(); ?>
