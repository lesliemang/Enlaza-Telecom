<?php
/** Inventario tecnológico: consulta con filtros y resultados */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventario.php';
$u = requiere_login();

$titulo = 'Inventario tecnológico';
$activo = 'inventario';

// Filtros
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

$st = db()->prepare("SELECT e.*, s.nombre AS sede FROM equipos e JOIN sedes s ON s.id = e.sede_id {$sqlWhere} ORDER BY s.id, e.tipo, e.codigo");
$st->execute($par);
$equipos = $st->fetchAll();

// Resultados agregados (sobre todo el inventario)
$porSede = db()->query("SELECT s.nombre, COUNT(e.id) total, SUM(e.estado='Operativo') operativos, SUM(e.estado IN ('Averiado','Mantenimiento')) atencion
                        FROM sedes s LEFT JOIN equipos e ON e.sede_id = s.id GROUP BY s.id ORDER BY s.id")->fetchAll();
$total = (int)db()->query('SELECT COUNT(*) FROM equipos')->fetchColumn();
$disp  = db()->query("SELECT COUNT(*) total, SUM(ultimo_resultado='En línea') ok FROM equipos WHERE ultimo_check IS NOT NULL")->fetch();

$qs = http_build_query(array_filter(['q' => $q, 'tipo' => $tipo, 'estado' => $estado, 'sede' => $sede ?: '']));
require __DIR__ . '/../includes/header.php';
?>
<section class="tarjetas">
  <div class="kpi"><span class="et">Equipos registrados</span><strong><?= $total ?></strong></div>
  <?php foreach ($porSede as $s): ?>
    <div class="kpi"><span class="et"><?= e($s['nombre']) ?></span><strong><?= (int)$s['total'] ?></strong>
      <small><?= (int)$s['operativos'] ?> operativos · <?= (int)$s['atencion'] ?> requieren atención</small></div>
  <?php endforeach; ?>
  <div class="kpi"><span class="et">Disponibilidad verificada</span>
    <strong><?= $disp['total'] ? round($disp['ok'] / $disp['total'] * 100) . ' %' : '—' ?></strong>
    <small><?= (int)$disp['ok'] ?> de <?= (int)$disp['total'] ?> respondieron</small></div>
</section>

<section class="panel">
  <form class="filtros" method="get">
    <label>Buscar<input name="q" value="<?= e($q) ?>" placeholder="Código, IP, marca, serie…"></label>
    <label>Tipo<select name="tipo"><option value="">Todos</option>
      <?php foreach (TIPOS_EQUIPO as $t): ?><option <?= $t === $tipo ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label>Sede<select name="sede"><option value="0">Todas</option>
      <?php foreach (sedes() as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === $sede ? 'selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Estado<select name="estado"><option value="">Todos</option>
      <?php foreach (ESTADOS_EQUIPO as $t): ?><option <?= $t === $estado ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <button class="btn-sec">Filtrar</button>
    <a class="btn-sec" href="index.php">Limpiar</a>
    <span style="flex:1"></span>
    <a class="btn-sec" href="exportar.php?<?= e($qs) ?>">Exportar CSV</a>
    <?php if (puede('tecnico')): ?><a class="btn" href="form.php">+ Registrar equipo</a><?php endif; ?>
  </form>

  <p class="nota"><?= count($equipos) ?> resultado(s)<?= $sqlWhere ? ' con los filtros aplicados' : '' ?>.</p>
  <div class="desplazar">
  <table class="tabla">
    <thead><tr><th>Código</th><th>Tipo</th><th>Marca / modelo</th><th>IP</th><th>Sede · ubicación</th><th>Estado</th><th>Disponibilidad</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php if (!$equipos): ?><tr><td colspan="8">No hay equipos que coincidan.</td></tr><?php endif; ?>
    <?php foreach ($equipos as $eq): ?>
      <tr>
        <td><a href="ver.php?id=<?= (int)$eq['id'] ?>"><b><?= e($eq['codigo']) ?></b></a></td>
        <td><?= e($eq['tipo']) ?></td>
        <td><?= e($eq['marca']) ?> <?= e($eq['modelo']) ?></td>
        <td><?= e($eq['ip'] ?? '—') ?></td>
        <td><?= e($eq['sede']) ?> · <?= e($eq['ubicacion']) ?></td>
        <td><span class="chip <?= e(str_replace(' ', '', $eq['estado'])) ?>"><?= e($eq['estado']) ?></span></td>
        <td><?php if ($eq['ultimo_check']): ?>
              <span class="chip <?= $eq['ultimo_resultado'] === 'En línea' ? 'enlinea' : 'sinresp' ?>"><?= e($eq['ultimo_resultado']) ?></span>
              <small class="nota"><?= e(date('d/m H:i', strtotime($eq['ultimo_check']))) ?></small>
            <?php else: ?><span class="nota">Sin verificar</span><?php endif; ?></td>
        <td class="acciones">
          <a class="btn-sec btn-mini" href="ver.php?id=<?= (int)$eq['id'] ?>">Ver</a>
          <?php if (puede('tecnico')): ?>
            <a class="btn-sec btn-mini" href="form.php?id=<?= (int)$eq['id'] ?>">Editar</a>
            <?php if ($eq['ip'] && $eq['puerto_check']): ?>
              <form method="post" action="verificar.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$eq['id'] ?>"><input type="hidden" name="volver" value="index.php?<?= e($qs) ?>"><button class="btn-sec btn-mini">Verificar</button></form>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (puede('admin')): ?>
            <form method="post" action="eliminar.php" data-confirmar="¿Eliminar <?= e($eq['codigo']) ?>? Esta acción no se puede deshacer."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$eq['id'] ?>"><button class="btn-peligro btn-mini">Eliminar</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
