<?php if (!defined('ABSPATH')) { exit; } ?>
<section class="cta">
  <div class="contenedor cta__caja">
    <div>
      <h2>¿Tus sucursales todavía se comunican por WhatsApp?</h2>
      <p>Agenda un diagnóstico gratuito: revisamos tu red y tu telefonía en sitio y te entregamos un plan para unir tus sedes.</p>
    </div>
    <div class="cta__botones">
      <a class="boton boton--acento boton--grande" href="<?php echo esc_url(enlaza_url('contacto')); ?>">Solicitar diagnóstico <?php echo enlaza_icono('flecha', 18); ?></a>
      <a class="boton boton--contorno-claro boton--grande" href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', enlaza_opcion('telefono'))); ?>"><?php echo enlaza_icono('telefono', 18); ?> Llamar ahora</a>
    </div>
  </div>
</section>
