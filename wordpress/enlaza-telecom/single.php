<?php
/**
 * Entrada individual
 */
if (!defined('ABSPATH')) { exit; }
get_header();
while (have_posts()) :
    the_post();
    enlaza_cabecera_pagina(get_the_date(), get_the_title(), '');
    ?>
    <section class="seccion">
      <div class="contenedor contenedor--estrecho contenido-editor">
        <?php if (has_post_thumbnail()) { the_post_thumbnail('large'); } ?>
        <?php the_content(); ?>
      </div>
    </section>
<?php endwhile;
get_footer();
