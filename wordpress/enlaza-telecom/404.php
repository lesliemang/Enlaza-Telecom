<?php
if (!defined('ABSPATH')) { exit; }
get_header();
enlaza_cabecera_pagina('Error 404', 'Esta página se desconectó', 'No encontramos lo que buscabas, pero la red sigue en línea.');
?>
<section class="seccion">
  <div class="contenedor" style="text-align:center">
    <a class="boton boton--primario boton--grande" href="<?php echo esc_url(home_url('/')); ?>">Volver al inicio</a>
  </div>
</section>
<?php get_footer(); ?>
