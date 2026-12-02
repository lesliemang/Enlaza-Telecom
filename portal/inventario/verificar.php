<?php
/** Verifica la disponibilidad de un equipo por conexión TCP a su IP:puerto y guarda el resultado */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventario.php';
requiere_login();
requiere_rol('tecnico');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$volver = (string)($_POST['volver'] ?? 'index.php');
if (!preg_match('/^(index|ver)\.php(\?[\w=&%.\-+]*)?$/', $volver)) {
    $volver = 'index.php';
}

$st = db()->prepare('SELECT id, codigo, ip, puerto_check FROM equipos WHERE id = ?');
$st->execute([$id]);
$eq = $st->fetch();
if (!$eq || !$eq['ip'] || !$eq['puerto_check']) {
    flash('error', 'El equipo no tiene IP y puerto para verificar.');
    redirigir($volver);
}

$inicio = microtime(true);
$ok = puerto_abierto($eq['ip'], (int)$eq['puerto_check'], 2.0);
$ms = round((microtime(true) - $inicio) * 1000);
$resultado = $ok ? 'En línea' : 'Sin respuesta';

db()->prepare('UPDATE equipos SET ultimo_check = NOW(), ultimo_resultado = ? WHERE id = ?')->execute([$resultado, $id]);
registrar_movimiento($id, $eq['codigo'], 'Verificación', "{$eq['ip']}:{$eq['puerto_check']} → {$resultado}" . ($ok ? " ({$ms} ms)" : ''));
flash($ok ? 'ok' : 'aviso', "{$eq['codigo']} ({$eq['ip']}:{$eq['puerto_check']}): {$resultado}" . ($ok ? " en {$ms} ms" : ''));
redirigir($volver);
