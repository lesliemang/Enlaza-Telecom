<?php
/**
 * «Te llamamos»: el visitante indica su extensión y la sede; el servidor pide a la
 * central PBX1 (AMI, acción Originate) que llame primero a esa extensión y, al
 * contestar, la conecte con la sede elegida (Matriz → IVR 7000, Sucursal → Ventas 2001).
 * - Credenciales AMI fuera del código: /etc/enlaza/ami.ini (no va a GitHub).
 * - Validación en el servidor, nonce, campo trampa y límite de 1 solicitud por minuto por IP.
 * - Cada solicitud queda guardada en la base de datos (tipo «Solicitudes de llamada»).
 */
if (!defined('ABSPATH')) {
    exit;
}

const ENLAZA_DESTINOS_LLAMADA = [
    'matriz'   => ['nombre' => 'Matriz Ambato (menú IVR)', 'exten' => '7000'],
    'sucursal' => ['nombre' => 'Sucursal Riobamba (Ventas)', 'exten' => '2001'],
];

add_action('init', function () {
    register_post_type('enlaza_llamada', [
        'labels' => [
            'name'          => 'Solicitudes de llamada',
            'singular_name' => 'Solicitud de llamada',
            'menu_name'     => 'Llamadas web',
            'all_items'     => 'Todas las solicitudes',
            'not_found'     => 'Todavía no hay solicitudes.',
        ],
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => true,
        'menu_position'   => 26,
        'menu_icon'       => 'dashicons-phone',
        'supports'        => ['title'],
        'capability_type' => 'post',
        'capabilities'    => ['create_posts' => 'do_not_allow'],
        'map_meta_cap'    => true,
    ]);
});

/** Lee /etc/enlaza/ami.ini (host, port, user, secret). */
function enlaza_ami_config(): ?array
{
    $f = '/etc/enlaza/ami.ini';
    if (!is_readable($f)) {
        return null;
    }
    $c = parse_ini_file($f);
    return (!empty($c['host']) && !empty($c['user']) && !empty($c['secret'])) ? $c : null;
}

/** Envía un Originate asíncrono por AMI. Devuelve [ok, mensaje]. */
function enlaza_ami_originate(string $extension, string $destino): array
{
    $cfg = enlaza_ami_config();
    if (!$cfg) {
        return [false, 'Configuración AMI no disponible'];
    }
    $fp = @fsockopen($cfg['host'], (int)($cfg['port'] ?? 5038), $errno, $errstr, 4);
    if (!$fp) {
        return [false, "Sin conexión con la central ($errstr)"];
    }
    stream_set_timeout($fp, 5);
    $leer = function () use ($fp): string {
        $r = '';
        while (($l = fgets($fp)) !== false) {
            if ($l === "\r\n") {
                if ($r !== '') { break; }
                continue;
            }
            $r .= $l;
        }
        return $r;
    };
    fgets($fp); // saludo «Asterisk Call Manager/…»
    fwrite($fp, "Action: Login\r\nUsername: {$cfg['user']}\r\nSecret: {$cfg['secret']}\r\nEvents: off\r\n\r\n");
    $login = $leer();
    if (stripos($login, 'Response: Success') === false) {
        fclose($fp);
        return [false, 'La central rechazó el acceso AMI'];
    }
    $id = 'web' . time() . wp_rand(100, 999);
    fwrite($fp, "Action: Originate\r\nActionID: $id\r\nChannel: Local/$extension@from-internal\r\n"
        . "Context: from-internal\r\nExten: $destino\r\nPriority: 1\r\n"
        . "CallerID: \"ENLAZA Web\" <$destino>\r\nTimeout: 30000\r\nAsync: true\r\n\r\n");
    $resp = $leer();
    fwrite($fp, "Action: Logoff\r\n\r\n");
    fclose($fp);
    return stripos($resp, 'Response: Success') !== false
        ? [true, 'La central aceptó la llamada']
        : [false, 'La central no aceptó la llamada'];
}

/** Procesa el formulario «Te llamamos». */
function enlaza_procesar_llamada(): void
{
    $volver = enlaza_url('contacto');
    $ir = function (string $estado) use ($volver): void {
        wp_safe_redirect(add_query_arg('llamada', $estado, $volver) . '#llamar');
        exit;
    };

    if (!isset($_POST['enlaza_nonce_llamada']) || !wp_verify_nonce(sanitize_key($_POST['enlaza_nonce_llamada']), 'enlaza_llamada')) {
        $ir('expirada');
    }
    if (!empty($_POST['sitio_web'])) { // campo trampa
        $ir('ok');
    }
    $extension = preg_replace('/\D/', '', (string)wp_unslash($_POST['extension'] ?? ''));
    $sede      = sanitize_key($_POST['sede'] ?? '');
    if (!preg_match('/^[12]\d{3}$/', $extension)) {
        $ir('extension');
    }
    if (!isset(ENLAZA_DESTINOS_LLAMADA[$sede])) {
        $ir('sede');
    }
    $destino = ENLAZA_DESTINOS_LLAMADA[$sede];
    if ($extension === $destino['exten']) {
        $ir('misma');
    }
    $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '');
    $clave_ip = 'enlaza_llamada_' . md5($ip);
    if (get_transient($clave_ip)) {
        $ir('espera');
    }
    set_transient($clave_ip, 1, 60);

    [$ok, $detalle] = enlaza_ami_originate($extension, $destino['exten']);

    $id = wp_insert_post([
        'post_type'   => 'enlaza_llamada',
        'post_status' => 'private',
        'post_title'  => "Ext. $extension → {$destino['nombre']}",
    ]);
    if ($id && !is_wp_error($id)) {
        update_post_meta($id, '_enlaza_extension', $extension);
        update_post_meta($id, '_enlaza_destino', $destino['exten'] . ' · ' . $destino['nombre']);
        update_post_meta($id, '_enlaza_resultado', ($ok ? 'Enviada' : 'Falló') . " — $detalle");
        update_post_meta($id, '_enlaza_ip', $ip);
    }
    $ir($ok ? 'ok' : 'error');
}
add_action('admin_post_nopriv_enlaza_llamada', 'enlaza_procesar_llamada');
add_action('admin_post_enlaza_llamada', 'enlaza_procesar_llamada');

/** Mensaje para la página según ?llamada= */
function enlaza_estado_llamada(): ?array
{
    $mensajes = [
        'ok'        => ['ok', '¡Te estamos llamando! Contesta tu softphone: al aceptar te conectamos con la sede.'],
        'error'     => ['error', 'No pudimos conectar con la central en este momento. Intenta de nuevo en unos minutos.'],
        'extension' => ['error', 'Escribe una extensión válida de 4 dígitos (1XXX matriz o 2XXX sucursal).'],
        'sede'      => ['error', 'Elige la sede con la que quieres hablar.'],
        'misma'     => ['error', 'Esa extensión es la misma de la sede: elige otra sede o escribe tu extensión.'],
        'espera'    => ['error', 'Ya pediste una llamada hace un momento. Espera un minuto antes de pedir otra.'],
        'expirada'  => ['error', 'El formulario expiró. Recarga la página e inténtalo de nuevo.'],
    ];
    $k = sanitize_key($_GET['llamada'] ?? '');
    return $mensajes[$k] ?? null;
}

/* ---------- Columnas en el administrador ---------- */
add_filter('manage_enlaza_llamada_posts_columns', function ($cols) {
    return ['cb' => $cols['cb'], 'title' => 'Solicitud', 'extension' => 'Extensión', 'resultado' => 'Resultado', 'date' => 'Fecha'];
});
add_action('manage_enlaza_llamada_posts_custom_column', function ($col, $id) {
    echo esc_html(get_post_meta($id, '_enlaza_' . $col, true) ?: '—');
}, 10, 2);
