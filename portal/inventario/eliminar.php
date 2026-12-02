<?php
/** Eliminar un equipo (solo administrador, POST + CSRF). El historial se conserva. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventario.php';
requiere_login();
requiere_rol('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('index.php');
}
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$st = db()->prepare('SELECT codigo, tipo, marca, modelo FROM equipos WHERE id = ?');
$st->execute([$id]);
$eq = $st->fetch();
if (!$eq) {
    flash('error', 'El equipo no existe.');
    redirigir('index.php');
}

db()->prepare('DELETE FROM equipos WHERE id = ?')->execute([$id]);
registrar_movimiento(null, $eq['codigo'], 'Eliminación', "{$eq['tipo']} {$eq['marca']} {$eq['modelo']} eliminado del inventario");
flash('ok', "Equipo {$eq['codigo']} eliminado.");
redirigir('index.php');
