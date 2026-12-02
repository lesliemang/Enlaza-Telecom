<?php if (!defined('ABSPATH')) { exit; } ?>
</main>

<footer class="pie">
  <div class="contenedor pie__rejilla">
    <div class="pie__marca">
      <?php enlaza_logo(true); ?>
      <p>Integramos red, telefonía IP, servidores y soporte para empresas con más de una sede en el centro del país. 100 % software libre.</p>
      <a class="boton boton--contorno-claro" href="<?php echo enlaza_portal_url(); ?>"><?php echo enlaza_icono('portal', 18); ?> Ingresar al Portal PICE</a>
    </div>
    <div>
      <h3>Empresa</h3>
      <?php
      wp_nav_menu([
          'theme_location' => 'pie',
          'container'      => false,
          'menu_class'     => 'pie__lista',
          'depth'          => 1,
          'fallback_cb'    => 'enlaza_menu_respaldo',
      ]);
      ?>
    </div>
    <div>
      <h3>Servicios</h3>
      <ul class="pie__lista">
        <li><a href="<?php echo esc_url(enlaza_url('servicios')); ?>#redes">Redes empresariales</a></li>
        <li><a href="<?php echo esc_url(enlaza_url('servicios')); ?>#telefonia">Comunicaciones unificadas</a></li>
        <li><a href="<?php echo esc_url(enlaza_url('servicios')); ?>#servidores">Servidores y alojamiento</a></li>
        <li><a href="<?php echo esc_url(enlaza_url('servicios')); ?>#monitoreo">Monitoreo y soporte</a></li>
      </ul>
    </div>
    <div>
      <h3>Contacto</h3>
      <ul class="pie__lista pie__contacto">
        <li><?php echo enlaza_icono('ubicacion', 17); ?> Matriz: <?php echo esc_html(enlaza_opcion('direccion_matriz')); ?></li>
        <li><?php echo enlaza_icono('ubicacion', 17); ?> Sucursal: <?php echo esc_html(enlaza_opcion('direccion_sucursal')); ?></li>
        <li><?php echo enlaza_icono('telefono', 17); ?> <?php echo esc_html(enlaza_opcion('telefono')); ?></li>
        <li><?php echo enlaza_icono('correo', 17); ?> <a href="mailto:<?php echo esc_attr(enlaza_opcion('correo')); ?>"><?php echo esc_html(enlaza_opcion('correo')); ?></a></li>
        <li><?php echo enlaza_icono('reloj', 17); ?> <?php echo esc_html(enlaza_opcion('horario')); ?></li>
      </ul>
    </div>
  </div>
  <div class="pie__final">
    <div class="contenedor pie__final-fila">
      <span>© <?php echo esc_html(date_i18n('Y')); ?> ENLAZA Telecom · Todos los derechos reservados</span>
      <span>Plataforma Inteligente de Comunicaciones Empresariales (PICE)</span>
    </div>
  </div>
</footer>

<a class="whatsapp-flotante" href="https://wa.me/<?php echo esc_attr(preg_replace('/\D/', '', enlaza_opcion('whatsapp'))); ?>" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp"><?php echo enlaza_icono('whatsapp', 28); ?></a>
<?php wp_footer(); ?>
</body>
</html>
