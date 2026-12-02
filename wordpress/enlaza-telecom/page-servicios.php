<?php
/**
 * Página Servicios
 */
if (!defined('ABSPATH')) { exit; }
get_header();
enlaza_cabecera_pagina('Servicios', 'Cuatro servicios, una sola plataforma', 'Diseñamos, instalamos y operamos la tecnología de tus sedes con herramientas abiertas y documentación completa.');

$servicios = [
    [
        'id' => 'redes', 'icono' => 'red', 'titulo' => 'Redes empresariales',
        'texto' => 'La base de todo: una red ordenada, segmentada y documentada que soporta voz, datos y cámaras sin caídas.',
        'incluye' => ['Cableado estructurado categoría 6 y certificación de puntos', 'Wi-Fi corporativo con red de invitados separada', 'Segmentación por VLAN (datos, voz, cámaras)', 'Plan de direccionamiento IP por sede', 'Diagrama de red y etiquetado del rack'],
        'tecnologia' => ['Cat 6', 'VLAN 802.1Q', 'PoE', 'MikroTik', 'UniFi'],
    ],
    [
        'id' => 'telefonia', 'icono' => 'telefono', 'titulo' => 'Comunicaciones unificadas',
        'texto' => 'Una central IP en cada sede, interconectadas por troncal SIP. Marcar a otra ciudad es tan fácil como marcar a la oficina de al lado.',
        'incluye' => ['Central Issabel / Asterisk por sede', 'Troncal SIP entre matriz y sucursales', 'IVR con el mensaje de tu empresa', 'Extensiones en teléfonos IP y softphones en el celular', 'Directorio corporativo en el Portal PICE'],
        'tecnologia' => ['Issabel', 'Asterisk', 'SIP', 'RTP', 'G.711'],
    ],
    [
        'id' => 'servidores', 'icono' => 'servidores', 'titulo' => 'Servidores y alojamiento',
        'texto' => 'Servidores Linux estables y seguros para tu sitio web, tus bases de datos y tus aplicaciones internas.',
        'incluye' => ['Servidor Rocky Linux con SELinux y firewall', 'Alojamiento web Apache + PHP', 'Bases de datos MariaDB', 'Servicios en contenedores Docker', 'Respaldos automáticos diarios con rotación'],
        'tecnologia' => ['Rocky Linux', 'Apache', 'PHP', 'MariaDB', 'Docker'],
    ],
    [
        'id' => 'monitoreo', 'icono' => 'monitoreo', 'titulo' => 'Monitoreo y soporte (NOC)',
        'texto' => 'Vigilamos tu plataforma y te mostramos todo en el Portal PICE: recursos, servicios, telefonía e inventario.',
        'incluye' => ['Monitoreo en vivo de CPU, RAM, disco y tiempo de actividad', 'Alertas de servicios detenidos', 'Inventario tecnológico por sede con verificación de disponibilidad', 'Soporte remoto seguro por SSH', 'Visitas preventivas programadas'],
        'tecnologia' => ['Portal PICE', 'SSH', 'Uptime Kuma', 'Bash'],
    ],
];
?>
<nav class="subnav" aria-label="Servicios">
  <div class="contenedor subnav__fila">
    <?php foreach ($servicios as $s) : ?>
      <a href="#<?php echo esc_attr($s['id']); ?>"><?php echo enlaza_icono($s['icono'], 18); ?> <?php echo esc_html($s['titulo']); ?></a>
    <?php endforeach; ?>
  </div>
</nav>

<?php foreach ($servicios as $i => $s) : ?>
<section class="seccion <?php echo $i % 2 ? 'seccion--gris' : ''; ?>" id="<?php echo esc_attr($s['id']); ?>">
  <div class="contenedor servicio-detalle <?php echo $i % 2 ? 'servicio-detalle--invertido' : ''; ?>">
    <div class="servicio-detalle__texto">
      <span class="servicio-detalle__num">0<?php echo (int)$i + 1; ?></span>
      <h2><?php echo esc_html($s['titulo']); ?></h2>
      <p class="lead"><?php echo esc_html($s['texto']); ?></p>
      <div class="chips">
        <?php foreach ($s['tecnologia'] as $t) : ?><span class="chip"><?php echo esc_html($t); ?></span><?php endforeach; ?>
      </div>
      <a class="boton boton--primario" href="<?php echo esc_url(add_query_arg('servicio', rawurlencode($s['titulo']), enlaza_url('contacto'))); ?>#formulario">Cotizar este servicio <?php echo enlaza_icono('flecha', 18); ?></a>
    </div>
    <div class="servicio-detalle__caja">
      <span class="servicio-detalle__icono"><?php echo enlaza_icono($s['icono'], 34); ?></span>
      <h3>Qué incluye</h3>
      <ul class="lista-check lista-check--compacta">
        <?php foreach ($s['incluye'] as $it) : ?><li><?php echo enlaza_icono('check', 18); ?><div><?php echo esc_html($it); ?></div></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
<?php endforeach; ?>

<?php enlaza_contenido_editor(); ?>
<?php enlaza_cta(); ?>
<?php get_footer(); ?>
