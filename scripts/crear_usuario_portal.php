<?php
/**
 * Crea (o actualiza) un usuario del Portal PICE desde la terminal.
 * Uso: php crear_usuario_portal.php <usuario> "<Nombre>" <admin|tecnico|consulta>
 *      (la contraseña se pide por teclado, no queda en el historial)
 */
if (PHP_SAPI !== 'cli') {
    exit("Solo por terminal.\n");
}
[$_, $usuario, $nombre, $rol] = $argv + [null, null, null, null];
if (!$usuario || !$nombre || !in_array($rol, ['admin', 'tecnico', 'consulta'], true)) {
    fwrite(STDERR, "Uso: php crear_usuario_portal.php <usuario> \"<Nombre>\" <admin|tecnico|consulta>\n");
    exit(1);
}
$CFG = require (getenv('PICE_CONFIG') ?: '/var/www/html/portal/config.php');

echo "Contraseña para {$usuario}: ";
system('stty -echo');
$clave = trim((string)fgets(STDIN));
system('stty echo');
echo "\n";
if (strlen($clave) < 8) {
    fwrite(STDERR, "La contraseña debe tener al menos 8 caracteres.\n");
    exit(1);
}

$d = $CFG['db'];
$pdo = new PDO("mysql:host={$d['host']};dbname={$d['name']};charset=utf8mb4", $d['user'], $d['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$st = $pdo->prepare('INSERT INTO usuarios (usuario, nombre, password_hash, rol) VALUES (?,?,?,?)
                     ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), password_hash = VALUES(password_hash), rol = VALUES(rol), activo = 1');
$st->execute([$usuario, $nombre, password_hash($clave, PASSWORD_DEFAULT), $rol]);
echo "Usuario {$usuario} ({$rol}) listo.\n";
