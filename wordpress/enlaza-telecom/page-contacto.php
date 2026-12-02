<?php
/**
 * Página Contacto (formulario funcional)
 */
if (!defined('ABSPATH')) { exit; }
get_header();
enlaza_cabecera_pagina('Contacto', 'Hablemos de tus sedes', 'Cuéntanos cómo trabaja tu empresa y agendamos un diagnóstico gratuito de tu red y tu telefonía.');

$estado = enlaza_estado_formulario();
$c = $estado['campos'];
$v = fn($k) => esc_attr($c[$k] ?? '');
$servicio_sel = $c['servicio'] ?? sanitize_text_field(wp_unslash($_GET['servicio'] ?? ''));
$wa = preg_replace('/\D/', '', enlaza_opcion('whatsapp'));
?>
<section class="seccion">
  <div class="contenedor contacto">
    <div class="contacto__formulario" id="formulario">
      <h2>Solicita tu diagnóstico gratuito</h2>
      <p>Te respondemos el mismo día hábil. Los campos con <span class="req">*</span> son obligatorios.</p>

      <?php if ($estado['enviado']) : ?>
        <div class="aviso aviso--ok" role="status">
          <?php echo enlaza_icono('check', 22); ?>
          <div><strong>¡Mensaje recibido!</strong> Gracias por escribirnos. Un ingeniero de ENLAZA se comunicará contigo pronto.</div>
        </div>
      <?php endif; ?>
      <?php if ($estado['errores']) : ?>
        <div class="aviso aviso--error" role="alert">
          <div><strong>Revisa lo siguiente:</strong>
            <ul><?php foreach ($estado['errores'] as $e) : ?><li><?php echo esc_html($e); ?></li><?php endforeach; ?></ul>
          </div>
        </div>
      <?php endif; ?>

      <form class="formulario" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" novalidate>
        <input type="hidden" name="action" value="enlaza_contacto">
        <?php wp_nonce_field('enlaza_contacto', 'enlaza_nonce'); ?>
        <div class="campo-trampa" aria-hidden="true"><label>Sitio web <input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

        <label><span>Nombre completo <span class="req">*</span></span>
          <input type="text" name="nombre" required maxlength="100" value="<?php echo $v('nombre'); ?>" autocomplete="name"></label>
        <label><span>Empresa</span>
          <input type="text" name="empresa" maxlength="100" value="<?php echo $v('empresa'); ?>" autocomplete="organization"></label>
        <label><span>Correo electrónico <span class="req">*</span></span>
          <input type="email" name="correo" required maxlength="120" value="<?php echo $v('correo'); ?>" autocomplete="email"></label>
        <label><span>Teléfono</span>
          <input type="tel" name="telefono" maxlength="20" value="<?php echo $v('telefono'); ?>" autocomplete="tel"></label>
        <label><span>Servicio de interés <span class="req">*</span></span>
          <select name="servicio" required>
            <option value="">Selecciona…</option>
            <?php foreach (ENLAZA_SERVICIOS_FORM as $s) : ?>
              <option <?php selected($servicio_sel, $s); ?>><?php echo esc_html($s); ?></option>
            <?php endforeach; ?>
          </select></label>
        <label><span>Número de sedes</span>
          <select name="sedes">
            <?php foreach (['1', '2', '3 a 5', 'Más de 5'] as $s) : ?>
              <option <?php selected($c['sedes'] ?? '2', $s); ?>><?php echo esc_html($s); ?></option>
            <?php endforeach; ?>
          </select></label>
        <label class="ancho"><span>Mensaje <span class="req">*</span></span>
          <textarea name="mensaje" rows="5" required minlength="10" maxlength="2000" placeholder="Ej.: Tenemos 3 locales y queremos que se comuniquen por extensión…"><?php echo esc_textarea($c['mensaje'] ?? ''); ?></textarea></label>
        <label class="ancho casilla"><input type="checkbox" name="acepto" value="1" required> Acepto que ENLAZA Telecom me contacte con estos datos para atender mi solicitud.</label>
        <div class="ancho"><button class="boton boton--acento boton--grande" type="submit">Enviar solicitud <?php echo enlaza_icono('flecha', 18); ?></button></div>
      </form>
    </div>

    <aside class="contacto__info">
      <div class="tarjeta-contacto tarjeta-llamada" id="llamar">
        <h3>Llámanos ahora</h3>
        <p>Elige el área: se abre Linphone y llama directo a esa extensión.</p>
        <?php
          $lineas = [
              ['2001', 'Ventas', 'Sucursal Riobamba', '10.10.10.131'],
              ['1002', 'Soporte técnico', 'Matriz Ambato', '10.10.10.130'],
              ['2002', 'Proyectos e instalación', 'Sucursal Riobamba', '10.10.10.131'],
              ['1001', 'Gerencia', 'Matriz Ambato', '10.10.10.130'],
          ];
        ?>
        <div class="botones-llamada">
          <?php foreach ($lineas as [$ext, $area, $sede, $pbx]) : ?>
            <a class="boton-llamada" href="linphone-sip:<?php echo esc_attr($ext . '@' . $pbx); ?>">
              <span class="boton-llamada__icono"><?php echo enlaza_icono('telefono', 20); ?></span>
              <span><strong><?php echo esc_html($area); ?></strong><small><?php echo esc_html($sede . ' · ext. ' . $ext); ?></small></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="tarjeta-contacto">
        <h3>Datos de contacto</h3>
        <ul>
          <li><span><?php echo enlaza_icono('telefono', 20); ?></span><div><small>Teléfono</small><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', enlaza_opcion('telefono'))); ?>"><?php echo esc_html(enlaza_opcion('telefono')); ?></a></div></li>
          <li><span><?php echo enlaza_icono('whatsapp', 20); ?></span><div><small>WhatsApp</small><a href="https://wa.me/<?php echo esc_attr($wa); ?>" target="_blank" rel="noopener">Escríbenos</a></div></li>
          <li><span><?php echo enlaza_icono('correo', 20); ?></span><div><small>Correo</small><a href="mailto:<?php echo esc_attr(enlaza_opcion('correo')); ?>"><?php echo esc_html(enlaza_opcion('correo')); ?></a></div></li>
          <li><span><?php echo enlaza_icono('reloj', 20); ?></span><div><small>Horario</small><?php echo esc_html(enlaza_opcion('horario')); ?></div></li>
        </ul>
      </div>
      <div class="tarjeta-contacto tarjeta-contacto--oscura">
        <h3>Nuestras sedes</h3>
        <p><strong>Matriz Ambato</strong><br><?php echo esc_html(enlaza_opcion('direccion_matriz')); ?><br>Soporte técnico: ext. 1002</p>
        <p><strong>Sucursal Riobamba</strong><br><?php echo esc_html(enlaza_opcion('direccion_sucursal')); ?><br>Ventas: ext. 2001</p>
      </div>
      <div class="tarjeta-contacto">
        <h3>¿Ya eres cliente?</h3>
        <p>Revisa el estado de tu plataforma, el inventario y el directorio en el Portal PICE.</p>
        <a class="boton boton--primario" href="<?php echo enlaza_portal_url(); ?>"><?php echo enlaza_icono('portal', 18); ?> Ingresar al Portal</a>
      </div>
    </aside>
  </div>
</section>

<?php enlaza_contenido_editor(); ?>
<?php get_footer(); ?>
