<?php
/**
 * Formulario de contacto funcional sin plugins.
 * - Valida en el servidor (nonce, campo trampa anti-spam, límite por IP).
 * - Guarda cada mensaje en la base de datos (tipo de contenido "Mensajes de contacto").
 * - Intenta avisar por correo al administrador (si el servidor tiene correo configurado).
 */
if (!defined('ABSPATH')) {
    exit;
}

const ENLAZA_SERVICIOS_FORM = ['Redes empresariales', 'Telefonía IP', 'Servidores y alojamiento', 'Monitoreo y soporte', 'Otro'];

add_action('init', function () {
    register_post_type('enlaza_mensaje', [
        'labels' => [
            'name'          => 'Mensajes de contacto',
            'singular_name' => 'Mensaje de contacto',
            'menu_name'     => 'Mensajes',
            'all_items'     => 'Todos los mensajes',
            'edit_item'     => 'Ver mensaje',
            'search_items'  => 'Buscar mensajes',
            'not_found'     => 'Todavía no hay mensajes.',
        ],
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => true,
        'menu_position'   => 25,
        'menu_icon'       => 'dashicons-email-alt',
        'supports'        => ['title'],
        'capability_type' => 'post',
        'capabilities'    => ['create_posts' => 'do_not_allow'],
        'map_meta_cap'    => true,
    ]);
});

/** Procesa el envío (visitantes y usuarios conectados). */
function enlaza_procesar_contacto(): void
{
    $volver = enlaza_url('contacto');
    $campos = [
        'nombre'   => sanitize_text_field(wp_unslash($_POST['nombre'] ?? '')),
        'empresa'  => sanitize_text_field(wp_unslash($_POST['empresa'] ?? '')),
        'correo'   => sanitize_email(wp_unslash($_POST['correo'] ?? '')),
        'telefono' => sanitize_text_field(wp_unslash($_POST['telefono'] ?? '')),
        'servicio' => sanitize_text_field(wp_unslash($_POST['servicio'] ?? '')),
        'sedes'    => sanitize_text_field(wp_unslash($_POST['sedes'] ?? '')),
        'mensaje'  => sanitize_textarea_field(wp_unslash($_POST['mensaje'] ?? '')),
    ];

    $errores = [];
    if (!isset($_POST['enlaza_nonce']) || !wp_verify_nonce(sanitize_key($_POST['enlaza_nonce']), 'enlaza_contacto')) {
        $errores[] = 'La sesión del formulario expiró. Vuelva a intentarlo.';
    }
    // Campo trampa: las personas no lo ven; los robots lo llenan
    if (!empty($_POST['sitio_web'])) {
        wp_safe_redirect(add_query_arg('enviado', '1', $volver) . '#formulario');
        exit;
    }
    if ($campos['nombre'] === '' || mb_strlen($campos['nombre']) > 100) {
        $errores[] = 'Escriba su nombre (máximo 100 caracteres).';
    }
    if (!is_email($campos['correo'])) {
        $errores[] = 'Escriba un correo electrónico válido.';
    }
    if ($campos['telefono'] !== '' && !preg_match('/^[0-9+()\s-]{7,20}$/', $campos['telefono'])) {
        $errores[] = 'El teléfono solo puede tener números, espacios y los signos + ( ) -.';
    }
    if (!in_array($campos['servicio'], ENLAZA_SERVICIOS_FORM, true)) {
        $errores[] = 'Seleccione el servicio de interés.';
    }
    if (mb_strlen($campos['mensaje']) < 10 || mb_strlen($campos['mensaje']) > 2000) {
        $errores[] = 'El mensaje debe tener entre 10 y 2000 caracteres.';
    }
    if (empty($_POST['acepto'])) {
        $errores[] = 'Debe aceptar que ENLAZA lo contacte con estos datos.';
    }
    $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');
    $clave_ip = 'enlaza_envio_' . md5($ip);
    if (!$errores && get_transient($clave_ip)) {
        $errores[] = 'Ya recibimos un mensaje suyo hace unos segundos. Espere un momento antes de enviar otro.';
    }

    if ($errores) {
        $token = wp_generate_password(12, false);
        set_transient('enlaza_form_' . $token, ['errores' => $errores, 'campos' => $campos], 10 * MINUTE_IN_SECONDS);
        wp_safe_redirect(add_query_arg('f', $token, $volver) . '#formulario');
        exit;
    }

    $id = wp_insert_post([
        'post_type'    => 'enlaza_mensaje',
        'post_status'  => 'private',
        'post_title'   => $campos['nombre'] . ' — ' . $campos['servicio'],
        'post_content' => $campos['mensaje'],
    ]);
    if ($id && !is_wp_error($id)) {
        foreach ($campos as $k => $v) {
            update_post_meta($id, '_enlaza_' . $k, $v);
        }
        update_post_meta($id, '_enlaza_ip', $ip);
        set_transient($clave_ip, 1, 30);

        // Aviso por correo (no bloquea si el servidor no tiene correo)
        $cuerpo = "Nuevo mensaje desde el sitio web de ENLAZA Telecom\n\n";
        foreach ($campos as $k => $v) {
            $cuerpo .= ucfirst($k) . ': ' . $v . "\n";
        }
        @wp_mail(get_option('admin_email'), 'Nuevo contacto: ' . $campos['servicio'], $cuerpo, ['Reply-To: ' . $campos['nombre'] . ' <' . $campos['correo'] . '>']);

        wp_safe_redirect(add_query_arg('enviado', '1', $volver) . '#formulario');
        exit;
    }

    $token = wp_generate_password(12, false);
    set_transient('enlaza_form_' . $token, ['errores' => ['No se pudo guardar el mensaje. Intente de nuevo.'], 'campos' => $campos], 10 * MINUTE_IN_SECONDS);
    wp_safe_redirect(add_query_arg('f', $token, $volver) . '#formulario');
    exit;
}
add_action('admin_post_nopriv_enlaza_contacto', 'enlaza_procesar_contacto');
add_action('admin_post_enlaza_contacto', 'enlaza_procesar_contacto');

/** Estado del formulario (errores y valores previos) para la plantilla. */
function enlaza_estado_formulario(): array
{
    $estado = ['enviado' => isset($_GET['enviado']), 'errores' => [], 'campos' => []];
    if (!empty($_GET['f'])) {
        $datos = get_transient('enlaza_form_' . sanitize_key($_GET['f']));
        if (is_array($datos)) {
            $estado['errores'] = $datos['errores'];
            $estado['campos'] = $datos['campos'];
        }
    }
    return $estado;
}

/* ---------- Administración de mensajes ---------- */

add_filter('manage_enlaza_mensaje_posts_columns', function ($cols) {
    return [
        'cb'       => $cols['cb'],
        'title'    => 'Remitente — servicio',
        'correo'   => 'Correo',
        'telefono' => 'Teléfono',
        'empresa'  => 'Empresa',
        'date'     => 'Recibido',
    ];
});

add_action('manage_enlaza_mensaje_posts_custom_column', function ($col, $id) {
    $v = get_post_meta($id, '_enlaza_' . $col, true);
    if ($col === 'correo' && $v) {
        printf('<a href="mailto:%1$s">%1$s</a>', esc_attr($v));
    } else {
        echo esc_html($v ?: '—');
    }
}, 10, 2);

add_action('add_meta_boxes', function () {
    add_meta_box('enlaza_detalle', 'Detalle del mensaje', function ($post) {
        $etiquetas = ['nombre' => 'Nombre', 'empresa' => 'Empresa', 'correo' => 'Correo', 'telefono' => 'Teléfono', 'servicio' => 'Servicio', 'sedes' => 'Número de sedes', 'ip' => 'IP de origen'];
        echo '<table class="widefat striped"><tbody>';
        foreach ($etiquetas as $k => $t) {
            printf('<tr><th style="width:180px">%s</th><td>%s</td></tr>', esc_html($t), esc_html(get_post_meta($post->ID, '_enlaza_' . $k, true) ?: '—'));
        }
        printf('<tr><th>Recibido</th><td>%s</td></tr>', esc_html(get_the_date('d/m/Y H:i', $post)));
        echo '</tbody></table><h3>Mensaje</h3><div style="white-space:pre-wrap;font-size:14px;background:#f6f7f7;padding:12px;border-radius:6px">' . esc_html($post->post_content) . '</div>';
    }, 'enlaza_mensaje', 'normal', 'high');
});

// Contador de mensajes en el escritorio
add_action('wp_dashboard_setup', function () {
    wp_add_dashboard_widget('enlaza_resumen', 'ENLAZA · Mensajes de contacto', function () {
        $n = (int)(wp_count_posts('enlaza_mensaje')->private ?? 0);
        printf('<p style="font-size:15px">Mensajes recibidos: <strong>%d</strong></p><p><a class="button button-primary" href="%s">Ver mensajes</a></p>', $n, esc_url(admin_url('edit.php?post_type=enlaza_mensaje')));
    });
});
