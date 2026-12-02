<?php
/**
 * Plantilla para cualquier otra página
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) :
    the_post();
    enlaza_cabecera_pagina(get_bloginfo('name'), get_the_title(), (string)get_the_excerpt());
    ?>
    <section class="seccion">
      <div class="contenedor contenido-editor"><?php the_content(); ?></div>
    </section>
<?php endwhile;
get_footer();
