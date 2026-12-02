<?php
/**
 * ENLAZA Telecom — funciones del tema.
 */
if (!defined('ABSPATH')) {
    exit;
}

define('ENLAZA_VERSION', '1.0.0');
define('ENLAZA_DIR', get_template_directory());
define('ENLAZA_URI', get_template_directory_uri());

require ENLAZA_DIR . '/inc/iconos.php';
require ENLAZA_DIR . '/inc/personalizador.php';
require ENLAZA_DIR . '/inc/contacto.php';
require ENLAZA_DIR . '/inc/llamada.php';
require ENLAZA_DIR . '/inc/activacion.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('custom-logo', ['height' => 60, 'width' => 220, 'flex-width' => true, 'flex-height' => true]);
    add_theme_support('responsive-embeds');
    register_nav_menus([
        'principal' => 'Menú principal',
        'pie'       => 'Menú del pie de página',
    ]);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('enlaza-fuentes', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700;800&display=swap', [], null);
    wp_enqueue_style('enlaza-main', ENLAZA_URI . '/assets/css/main.css', [], ENLAZA_VERSION);
    wp_enqueue_script('enlaza-main', ENLAZA_URI . '/assets/js/main.js', [], ENLAZA_VERSION, true);
});

add_filter('wp_resource_hints', function ($urls, $tipo) {
    if ($tipo === 'preconnect') {
        $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin'];
    }
    return $urls;
}, 10, 2);

/** URL de una página del tema por su slug (con respaldo si aún no existe). */
function enlaza_url(string $slug): string
{
    $p = get_page_by_path($slug);
    return $p ? get_permalink($p) : home_url('/' . $slug . '/');
}

/** URL del Portal Empresarial PICE. */
function enlaza_portal_url(): string
{
    return esc_url(enlaza_opcion('portal_url', home_url('/portal/')));
}

/** Logo: el personalizado si se subió uno; si no, el del tema. */
function enlaza_logo(bool $claro = false): void
{
    if (!$claro && has_custom_logo()) {
        the_custom_logo();
        return;
    }
    printf(
        '<a class="logo%s" href="%s" rel="home" aria-label="%s"><img src="%s" alt="ENLAZA Telecom" width="190" height="57"></a>',
        $claro ? ' logo--claro' : '',
        esc_url(home_url('/')),
        esc_attr(get_bloginfo('name')),
        esc_url(ENLAZA_URI . '/assets/img/' . ($claro ? 'logo-claro.svg' : 'logo.svg'))
    );
}

/** Menú de respaldo si todavía no se ha asignado uno. */
function enlaza_menu_respaldo(): void
{
    $items = ['' => 'Inicio', 'nosotros' => 'Nosotros', 'servicios' => 'Servicios', 'soluciones' => 'Soluciones', 'contacto' => 'Contacto'];
    echo '<ul class="menu">';
    foreach ($items as $slug => $txt) {
        $url = $slug === '' ? home_url('/') : enlaza_url($slug);
        $actual = ($slug === '' && is_front_page()) || ($slug !== '' && is_page($slug));
        printf('<li class="%s"><a href="%s">%s</a></li>', $actual ? 'current-menu-item' : '', esc_url($url), esc_html($txt));
    }
    echo '</ul>';
}

/** Cabecera interna de cada página. */
function enlaza_cabecera_pagina(string $etiqueta, string $titulo, string $texto): void
{
    ?>
    <section class="cabecera-pagina">
      <div class="contenedor">
        <span class="etiqueta etiqueta--claro"><?php echo esc_html($etiqueta); ?></span>
        <h1><?php echo esc_html($titulo); ?></h1>
        <p><?php echo esc_html($texto); ?></p>
      </div>
      <svg class="cabecera-pagina__red" viewBox="0 0 600 200" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.5"><path d="M40 160 L180 60 L330 130 L470 40 L580 110"/><path d="M180 60 L250 180 M330 130 L470 40 M470 40 L560 180" stroke-dasharray="4 6"/></g><g fill="currentColor"><circle cx="40" cy="160" r="5"/><circle cx="180" cy="60" r="7"/><circle cx="330" cy="130" r="6"/><circle cx="470" cy="40" r="8"/><circle cx="580" cy="110" r="5"/><circle cx="250" cy="180" r="4"/><circle cx="560" cy="180" r="4"/></g></svg>
    </section>
    <?php
}

/** Banda de llamada a la acción reutilizable. */
function enlaza_cta(): void
{
    get_template_part('template-parts/cta');
}

/** Contenido escrito en el editor (opcional) debajo de las secciones del tema. */
function enlaza_contenido_editor(): void
{
    while (have_posts()) {
        the_post();
        if (trim(get_the_content()) !== '') {
            echo '<section class="seccion"><div class="contenedor contenido-editor">';
            the_content();
            echo '</div></section>';
        }
    }
}
