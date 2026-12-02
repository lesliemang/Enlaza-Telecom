<?php
/**
 * Página Soluciones
 */
if (!defined('ABSPATH')) { exit; }
get_header();
enlaza_cabecera_pagina('Soluciones', 'Soluciones según tu tipo de negocio', 'Combinamos nuestros cuatro servicios según cómo trabaja tu empresa y cuántas sedes tiene.');

$sectores = [
    ['comercios', 'tienda', 'Comercios e importadoras', 'Locales en varias ciudades que deben vender, cotizar y coordinar entregas como una sola empresa.',
        ['Central IP en cada local con extensiones de 4 dígitos', 'Red separada para cajas, cámaras y clientes', 'Inventario de cajas, impresoras y cámaras por local'], 'Llamadas entre locales sin costo y control de todos los equipos desde un solo portal.'],
    ['cooperativas', 'banco', 'Cooperativas de ahorro y crédito', 'Agencias que manejan información sensible y necesitan atención telefónica ordenada para sus socios.',
        ['Red segmentada por VLAN y firewall en cada agencia', 'IVR de atención al socio con desvío a la agencia correcta', 'Monitoreo de servidores y respaldo diario de bases de datos'], 'Atención telefónica profesional y servidores vigilados las 24 horas.'],
    ['salud', 'salud', 'Clínicas y laboratorios', 'Consultorios y puntos de toma de muestras que deben coordinar resultados y turnos al instante.',
        ['Extensiones entre consultorios, laboratorio y recepción', 'Servidor para el sistema clínico con respaldos automáticos', 'Wi-Fi para personal separado del de pacientes'], 'Comunicación interna inmediata y datos clínicos respaldados.'],
    ['educacion', 'escuela', 'Unidades educativas', 'Varios campus con áreas administrativas, laboratorios de cómputo y Wi-Fi para estudiantes.',
        ['Wi-Fi por campus con control de acceso', 'Extensiones para rectorado, secretaría e inspección', 'Inventario de equipos de laboratorio y soporte programado'], 'Campus conectados y laboratorios siempre operativos.'],
];
$preguntas = [
    ['¿Necesito cambiar todos mis equipos?', 'No. En el diagnóstico revisamos lo que ya tienes y reutilizamos todo lo que funcione. Muchos teléfonos y switches existentes se integran sin problema.'],
    ['¿Puedo seguir usando mis números actuales?', 'Sí. La central IP se conecta a tus líneas actuales o a un proveedor SIP, y las llamadas internas entre sedes pasan por nuestra troncal sin costo.'],
    ['¿Qué pasa si se cae el internet entre sedes?', 'Cada sede tiene su propia central, así que las llamadas internas y externas de esa sede siguen funcionando. El Portal PICE te avisa del corte.'],
    ['¿Qué es el Portal PICE?', 'Es nuestro portal empresarial: muestra en tiempo real el estado de tu servidor y sus servicios, el directorio telefónico y el inventario tecnológico de todas tus sedes.'],
    ['¿Por qué software libre?', 'Porque no pagas licencias por usuario o por extensión, y tu plataforma no queda amarrada a un fabricante ni a nosotros.'],
];
?>
<section class="seccion">
  <div class="contenedor">
    <?php foreach ($sectores as $i => [$id, $ico, $titulo, $desc, $items, $resultado]) : ?>
      <article class="solucion" id="<?php echo esc_attr($id); ?>">
        <div class="solucion__cabeza">
          <span class="solucion__icono <?php echo $i % 2 ? 'solucion__icono--ambar' : ''; ?>"><?php echo enlaza_icono($ico, 30); ?></span>
          <div>
            <h2><?php echo esc_html($titulo); ?></h2>
            <p><?php echo esc_html($desc); ?></p>
          </div>
        </div>
        <div class="solucion__cuerpo">
          <ul class="lista-check lista-check--compacta">
            <?php foreach ($items as $it) : ?><li><?php echo enlaza_icono('check', 18); ?><div><?php echo esc_html($it); ?></div></li><?php endforeach; ?>
          </ul>
          <div class="solucion__resultado"><small>Resultado</small><strong><?php echo esc_html($resultado); ?></strong></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="seccion seccion--gris">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <span class="etiqueta">Proceso</span>
      <h2>Así implementamos tu solución</h2>
    </div>
    <ol class="pasos">
      <li><span>01</span><h3>Diagnóstico gratuito</h3><p>Visitamos tus sedes y levantamos red, equipos y necesidades.</p></li>
      <li><span>02</span><h3>Propuesta clara</h3><p>Cotización por fases y plan de direccionamiento.</p></li>
      <li><span>03</span><h3>Implementación</h3><p>Instalación documentada y capacitación a tu equipo.</p></li>
      <li><span>04</span><h3>Monitoreo y soporte</h3><p>Portal PICE y atención remota o en sitio.</p></li>
    </ol>
  </div>
</section>

<section class="seccion">
  <div class="contenedor contenedor--estrecho">
    <div class="encabezado-seccion">
      <span class="etiqueta">Preguntas frecuentes</span>
      <h2>Lo que más nos preguntan</h2>
    </div>
    <div class="faq">
      <?php foreach ($preguntas as $j => [$p, $r]) : ?>
        <details <?php echo $j === 0 ? 'open' : ''; ?>><summary><?php echo esc_html($p); ?></summary><p><?php echo esc_html($r); ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php enlaza_contenido_editor(); ?>
<?php enlaza_cta(); ?>
<?php get_footer(); ?>
