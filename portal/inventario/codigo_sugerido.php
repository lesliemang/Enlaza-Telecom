<?php
/** Devuelve el siguiente código libre para un tipo de equipo */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventario.php';
requiere_login();
header('Content-Type: text/plain; charset=utf-8');
$tipo = $_GET['tipo'] ?? '';
if (!in_array($tipo, TIPOS_EQUIPO, true)) {
    http_response_code(400);
    exit;
}
echo siguiente_codigo($tipo);
