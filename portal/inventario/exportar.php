<?php
/** Exporta el inventario (con los mismos filtros) a CSV para Excel */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventario.php';
requiere_login();

$q      = trim($_GET['q'] ?? '');
$tipo   = in_array($_GET['tipo'] ?? '', TIPOS_EQUIPO, true) ? $_GET['tipo'] : '';
$estado = in_array($_GET['estado'] ?? '', ESTADOS_EQUIPO, true) ? $_GET['estado'] : '';
$sede   = (int)($_GET['sede'] ?? 0);

$where = [];
$par = [];
if ($q !== '') {
    $where[] = '(e.codigo LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ? OR e.serie LIKE ? OR e.ip LIKE ? OR e.responsable LIKE ? OR e.ubicacion LIKE ?)';
    array_push($par, ...array_fill(0, 7, "%{$q}%"));
}
if ($tipo !== '')   { $where[] = 'e.tipo = ?';    $par[] = $tipo; }
if ($estado !== '') { $where[] = 'e.estado = ?';  $par[] = $estado; }
if ($sede > 0)      { $where[] = 'e.sede_id = ?'; $par[] = $sede; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = db()->prepare("SELECT e.codigo, e.tipo, e.marca, e.modelo, e.serie, e.ip, e.mac, s.nombre sede, e.ubicacion, e.estado, e.responsable, e.fecha_adquisicion, e.ultimo_resultado, e.ultimo_check
                     FROM equipos e JOIN sedes s ON s.id = e.sede_id {$sqlWhere} ORDER BY s.id, e.codigo");
$st->execute($par);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inventario_enlaza_' . date('Ymd_His') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea las tildes
fputcsv($out, ['Código', 'Tipo', 'Marca', 'Modelo', 'Serie', 'IP', 'MAC', 'Sede', 'Ubicación', 'Estado', 'Responsable', 'Fecha adquisición', 'Disponibilidad', 'Última verificación'], ';');
while ($fila = $st->fetch(PDO::FETCH_NUM)) {
    fputcsv($out, $fila, ';');
}
fclose($out);
