<?php
/**
 * API JSON de monitoreo: la consulta el dashboard cada 3 segundos.
 * Requiere sesión iniciada.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/metricas.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!usuario_actual()) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesión no iniciada']);
    exit;
}
// Liberar el bloqueo de sesión para no frenar otras peticiones
session_write_close();

$incluirCentrales = isset($_GET['centrales']);
$servicios = estado_servicios();
$operativos = count(array_filter($servicios, fn($s) => $s['estado'] === 'Operativo'));

$datos = [
    'hora'      => date('H:i:s'),
    'cpu'       => cpu_uso(),
    'memoria'   => memoria(),
    'disco'     => disco('/'),
    'uptime'    => ['segundos' => uptime_segundos(), 'texto' => uptime_texto(uptime_segundos())],
    'carga'     => carga(),
    'red'       => red(),
    'servicios' => $servicios,
    'resumen'   => ['operativos' => $operativos, 'total' => count($servicios)],
];
if ($incluirCentrales) {
    $datos['centrales'] = estado_centrales();
}
echo json_encode($datos, JSON_UNESCAPED_UNICODE);
