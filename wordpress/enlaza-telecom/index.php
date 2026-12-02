<?php
/**
 * Plantilla general (noticias, archivos y búsquedas)
 */
if (!defined('ABSPATH')) { exit; }
get_header();
enlaza_cabecera_pagina('Blog', is_search() ? 'Resultados de búsqueda' : (is_archive() ? wp_strip_all_tags(get_the_archive_title()) : 'Noticias y novedades'), 'Proyectos, consejos y novedades de ENLAZA Telecom.');
?>
<section class="seccion">
  <div class="contenedor">
    <?php if (have_posts()) : ?>
      <div class="rejilla-3">
        <?php while (have_posts()) : the_post(); ?>
          <article class="tarjeta-entrada">
            <?php if (has_post_thumbnail()) : ?><a href="<?php the_permalink(); ?>"><?php the_post_thumbnail('medium_large'); ?></a><?php endif; ?>
            <div class="tarjeta-entrada__cuerpo">
              <small><?php echo esc_html(get_the_date()); ?></small>
              <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
              <p><?php echo esc_html(wp_trim_words(get_the_excerpt(), 22)); ?></p>
            </div>
          </article>
        <?php endwhile; ?>
      </div>
      <div class="paginacion"><?php the_posts_pagination(); ?></div>
    <?php else : ?>
      <p>No hay publicaciones todavía.</p>
    <?php endif; ?>
  </div>
</section>
<?php get_footer(); ?>
