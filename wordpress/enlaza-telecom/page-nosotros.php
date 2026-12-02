<?php
/**
 * Página Nosotros
 */
if (!defined('ABSPATH')) { exit; }
get_header();
enlaza_cabecera_pagina('Nosotros', 'Ingenieros que conectan empresas', 'Nacimos en Ambato para que las pymes con varias sedes trabajen como una sola oficina.');
?>
<section class="seccion">
  <div class="contenedor dividido">
    <div>
      <span class="etiqueta">Nuestra historia</span>
      <h2>Vimos el mismo problema en cada negocio con más de un local</h2>
      <p>ENLAZA Telecom nace como emprendimiento de ingenieros en Telecomunicaciones que, en sus prácticas y trabajos, encontraron una situación repetida: empresas con dos, tres o más sedes funcionando como islas.</p>
      <p>Redes armadas sin plan, llamadas entre sucursales pagadas por celular, servidores sin respaldo y equipos que nadie sabía dónde estaban. Decidimos ofrecer una sola solución integrada, con tecnología abierta y soporte cercano.</p>
    </div>
    <div class="tarjetas-mv">
      <article class="tarjeta-mv">
        <span class="tarjeta-mv__icono"><?php echo enlaza_icono('objetivo', 26); ?></span>
        <h3>Misión</h3>
        <p>Integrar la red, la telefonía y los servidores de las pymes multisede con tecnología abierta, para que trabajen como una sola oficina.</p>
      </article>
      <article class="tarjeta-mv">
        <span class="tarjeta-mv__icono tarjeta-mv__icono--ambar"><?php echo enlaza_icono('ojo', 26); ?></span>
        <h3>Visión</h3>
        <p>Ser en 2030 el aliado tecnológico de referencia de las empresas multisede de Tungurahua, Chimborazo y Cotopaxi.</p>
      </article>
    </div>
  </div>
</section>

<section class="seccion seccion--gris">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <span class="etiqueta">Valores</span>
      <h2>Cómo trabajamos con cada cliente</h2>
    </div>
    <div class="rejilla-4">
      <article class="tarjeta-valor"><?php echo enlaza_icono('chispa', 26); ?><h3>Claridad</h3><p>Explicamos cada decisión técnica sin tecnicismos y por escrito.</p></article>
      <article class="tarjeta-valor"><?php echo enlaza_icono('escudo', 26); ?><h3>Responsabilidad</h3><p>Lo que instalamos se documenta, se respalda y se monitorea.</p></article>
      <article class="tarjeta-valor"><?php echo enlaza_icono('codigo', 26); ?><h3>Apertura</h3><p>Software libre: tu plataforma no queda amarrada a nosotros.</p></article>
      <article class="tarjeta-valor"><?php echo enlaza_icono('usuarios', 26); ?><h3>Cercanía</h3><p>Equipo local en Ambato y Riobamba, con soporte en tu idioma y tu horario.</p></article>
    </div>
  </div>
</section>

<section class="seccion">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <span class="etiqueta">Equipo</span>
      <h2>Las personas detrás de ENLAZA</h2>
    </div>
    <?php
      // Solo integrantes con nombre real (se omiten los vacíos y el texto de ejemplo)
      $equipo = [];
      for ($i = 1; $i <= 4; $i++) {
          $n = trim((string)enlaza_opcion("integrante_$i"));
          if ($n !== '' && $n !== 'Nombre Apellido') { $equipo[] = $i; }
      }
    ?>
    <div class="<?php echo count($equipo) <= 2 ? 'rejilla-2' : 'rejilla-4'; ?>">
      <?php foreach ($equipo as $i) :
          $nombre = enlaza_opcion("integrante_$i");
          $palabras = preg_split('/\s+/', trim($nombre));
          $iniciales = mb_strtoupper(mb_substr($palabras[0] ?? '', 0, 1) . mb_substr($palabras[1] ?? '', 0, 1));
      ?>
        <article class="tarjeta-equipo">
          <span class="avatar avatar--<?php echo (int)$i; ?>"><?php echo esc_html($iniciales); ?></span>
          <h3><?php echo esc_html($nombre); ?></h3>
          <p><?php echo esc_html(enlaza_opcion("rol_$i")); ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="seccion seccion--gris">
  <div class="contenedor">
    <div class="encabezado-seccion">
      <span class="etiqueta">Sedes</span>
      <h2>Dos sedes enlazadas por nuestra propia troncal SIP</h2>
    </div>
    <div class="rejilla-2">
      <article class="tarjeta-sede">
        <span class="tarjeta-sede__etq">Matriz</span>
        <h3>Ambato</h3>
        <p><?php echo enlaza_icono('ubicacion', 18); ?> <?php echo esc_html(enlaza_opcion('direccion_matriz')); ?></p>
        <p><?php echo enlaza_icono('telefono', 18); ?> Gerencia ext. 1001 · Soporte ext. 1002</p>
      </article>
      <article class="tarjeta-sede tarjeta-sede--ambar">
        <span class="tarjeta-sede__etq">Sucursal</span>
        <h3>Riobamba</h3>
        <p><?php echo enlaza_icono('ubicacion', 18); ?> <?php echo esc_html(enlaza_opcion('direccion_sucursal')); ?></p>
        <p><?php echo enlaza_icono('telefono', 18); ?> Ventas ext. 2001 · Proyectos ext. 2002</p>
      </article>
    </div>
  </div>
</section>

<?php enlaza_contenido_editor(); ?>
<?php enlaza_cta(); ?>
<?php get_footer(); ?>
