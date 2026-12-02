<?php
/**
 * ENLAZA Telecom | Portal PICE - Configuración
 * Copie este archivo como config.php y complete los valores.
 * config.php está en .gitignore: NUNCA suba credenciales a GitHub.
 */
return [
    'empresa' => 'ENLAZA Telecom',

    // Base de datos (usuario con privilegios solo sobre enlaza_pice)
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'enlaza_pice',
        'user' => 'pice_app',
        'pass' => 'CAMBIAR_ESTA_CLAVE',
    ],

    // Archivo JSON que escribe el servicio pice-estado (scripts/pice_estado.sh)
    'estado_json' => '/var/lib/pice/estado.json',

    // Servicios locales verificados también por puerto TCP (respaldo del JSON)
    'servicios_locales' => [
        ['nombre' => 'Apache (httpd)',       'unidad' => 'httpd',   'puerto' => 80,   'critico' => true],
        ['nombre' => 'MariaDB',              'unidad' => 'mariadb', 'puerto' => 3306, 'critico' => true],
        ['nombre' => 'OpenSSH',              'unidad' => 'sshd',    'puerto' => 22,   'critico' => true],
        ['nombre' => 'Docker',               'unidad' => 'docker',  'puerto' => null, 'critico' => false],
        ['nombre' => 'Uptime Kuma (Docker)', 'unidad' => 'contenedor:enlaza-kuma', 'puerto' => 3001, 'critico' => false],
    ],

    // Centrales telefónicas (Issabel). Se verifica la interfaz web por TCP.
    'centrales' => [
        'PBX1' => ['nombre' => 'PBX1 Matriz Ambato',     'ip' => '10.10.10.130', 'puerto' => 443, 'rango' => '1XXX'],
        'PBX2' => ['nombre' => 'PBX2 Sucursal Riobamba', 'ip' => '10.10.10.131', 'puerto' => 443, 'rango' => '2XXX'],
    ],

    // Minutos de inactividad antes de cerrar la sesión automáticamente
    'sesion_minutos' => 30,
];
