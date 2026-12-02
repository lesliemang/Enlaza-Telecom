<?php
/**
 * Datos editables desde Apariencia → Personalizar → "Datos de ENLAZA".
 */
if (!defined('ABSPATH')) {
    exit;
}

function enlaza_valores_por_defecto(): array
{
    return [
        'telefono'          => '(03) 000-0000',
        'whatsapp'          => '593900000000',
        'correo'            => 'contacto@enlaza.ec',
        'direccion_matriz'  => 'Ambato, Tungurahua',
        'direccion_sucursal' => 'Riobamba, Chimborazo',
        'horario'           => 'Lunes a viernes, 08:30 – 18:00',
        'portal_url'        => '/portal/',
        'integrante_1'      => 'Nombre Apellido',
        'rol_1'             => 'Infraestructura y servidores',
        'integrante_2'      => 'Nombre Apellido',
        'rol_2'             => 'Portal y desarrollo de software',
        'integrante_3'      => 'Nombre Apellido',
        'rol_3'             => 'Telefonía IP y comunicaciones',
        'integrante_4'      => 'Nombre Apellido',
        'rol_4'             => 'Sitio web y experiencia de cliente',
    ];
}

function enlaza_opcion(string $clave, string $respaldo = ''): string
{
    $def = enlaza_valores_por_defecto();
    $v = get_theme_mod('enlaza_' . $clave, $def[$clave] ?? $respaldo);
    return (string)($v !== '' ? $v : ($def[$clave] ?? $respaldo));
}

add_action('customize_register', function (WP_Customize_Manager $c) {
    $c->add_section('enlaza_datos', [
        'title'    => 'Datos de ENLAZA',
        'priority' => 30,
        'description' => 'Contacto, sedes, enlace al Portal PICE y equipo que aparece en la página Nosotros.',
    ]);
    $campos = [
        'telefono'           => ['Teléfono', 'text'],
        'whatsapp'           => ['WhatsApp (solo números, con 593)', 'text'],
        'correo'             => ['Correo de contacto', 'email'],
        'direccion_matriz'   => ['Matriz (dirección)', 'text'],
        'direccion_sucursal' => ['Sucursal (dirección)', 'text'],
        'horario'            => ['Horario de atención', 'text'],
        'portal_url'         => ['URL del Portal PICE', 'text'],
    ];
    for ($i = 1; $i <= 4; $i++) {
        $campos["integrante_$i"] = ["Integrante $i — nombre", 'text'];
        $campos["rol_$i"] = ["Integrante $i — rol", 'text'];
    }
    $def = enlaza_valores_por_defecto();
    foreach ($campos as $clave => [$etiqueta, $tipo]) {
        $c->add_setting('enlaza_' . $clave, [
            'default'           => $def[$clave] ?? '',
            'sanitize_callback' => $tipo === 'email' ? 'sanitize_email' : 'sanitize_text_field',
            'transport'         => 'refresh',
        ]);
        $c->add_control('enlaza_' . $clave, ['label' => $etiqueta, 'section' => 'enlaza_datos', 'type' => $tipo]);
    }
});
