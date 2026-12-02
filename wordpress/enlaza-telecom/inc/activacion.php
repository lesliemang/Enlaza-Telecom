<?php
/**
 * Al activar el tema: crea las páginas, el menú principal y la portada.
 * Es seguro activarlo varias veces: no duplica nada.
 */
if (!defined('ABSPATH')) {
    exit;
}

function enlaza_configurar_sitio(): void
{
    $paginas = [
        'inicio'     => 'Inicio',
        'nosotros'   => 'Nosotros',
        'servicios'  => 'Servicios',
        'soluciones' => 'Soluciones',
        'contacto'   => 'Contacto',
    ];
    $ids = [];
    foreach ($paginas as $slug => $titulo) {
        $p = get_page_by_path($slug);
        if ($p && $p->post_status !== 'trash') {
            $ids[$slug] = $p->ID;
            continue;
        }
        $ids[$slug] = wp_insert_post([
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => $titulo,
            'post_name'    => $slug,
            'post_content' => '',
            'comment_status' => 'closed',
        ]);
    }

    // Portada estática
    update_option('show_on_front', 'page');
    update_option('page_on_front', $ids['inicio']);

    // Nombre y descripción si siguen los de fábrica
    $nombre = get_option('blogname');
    if ($nombre === '' || in_array($nombre, ['Mi WordPress', 'My WordPress', 'WordPress', 'Mi blog', 'My Blog'], true)) {
        update_option('blogname', 'ENLAZA Telecom');
    }
    $desc = get_option('blogdescription');
    if ($desc === '' || stripos($desc, 'WordPress') !== false || stripos($desc, 'otro sitio') !== false) {
        update_option('blogdescription', 'Conectamos tus sedes, simplificamos tu tecnología');
    }

    // Menú principal
    $menu = wp_get_nav_menu_object('Menú principal ENLAZA');
    if (!$menu) {
        $menu_id = wp_create_nav_menu('Menú principal ENLAZA');
        $orden = 1;
        foreach ($paginas as $slug => $titulo) {
            wp_update_nav_menu_item($menu_id, 0, [
                'menu-item-title'     => $titulo,
                'menu-item-object'    => 'page',
                'menu-item-object-id' => $ids[$slug],
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
                'menu-item-position'  => $orden++,
            ]);
        }
    } else {
        $menu_id = $menu->term_id;
    }
    $ubicaciones = get_theme_mod('nav_menu_locations', []);
    $ubicaciones['principal'] = $menu_id;
    $ubicaciones['pie'] = $menu_id;
    set_theme_mod('nav_menu_locations', $ubicaciones);
}
add_action('after_switch_theme', 'enlaza_configurar_sitio');

// Aviso en el escritorio tras activar
add_action('admin_notices', function () {
    $pantalla = get_current_screen();
    if (!$pantalla || $pantalla->id !== 'themes' || empty($_GET['activated'])) {
        return;
    }
    printf(
        '<div class="notice notice-success is-dismissible"><p><strong>ENLAZA Telecom listo.</strong> Se crearon las páginas Inicio, Nosotros, Servicios, Soluciones y Contacto, el menú principal y la portada. Complete teléfono, correo y equipo en <a href="%s">Apariencia → Personalizar → Datos de ENLAZA</a>. Los mensajes del formulario llegan a <a href="%s">Mensajes</a>.</p></div>',
        esc_url(admin_url('customize.php?autofocus[section]=enlaza_datos')),
        esc_url(admin_url('edit.php?post_type=enlaza_mensaje'))
    );
});
