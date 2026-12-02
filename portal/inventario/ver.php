<?php
/** Ficha de un equipo con su historial de movimientos */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventario.php';
$u = requiere_login();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT e.*, s.nombre AS sede, s.red FROM equipos e JOIN sedes s ON s.id = e.sede_id WHERE e.id = ?');
$st->execute([$id]);
$eq = $st->fetch();
if (!$eq) {
    flash('error', 'El equipo no existe o fue eliminado.');
    redirigir('index.php');
}
$st = db()->prepare('SELECT * FROM movimientos WHERE equipo_id = ? ORDER BY fecha DESC, id DESC');
$st->execute([$id]);
$movs = $st->fetchAll();

$titulo = 'Equipo ' . $eq['codigo'];
$activo = 'inventario';
require __DIR__ . '/../includes/header.php';
$fila = fn($et, $val) => '<tr><th>' . e($et) . '</th><td>' . e($val === null || $val === '' ? '—' : (string)$val) . '</td></tr>';
?>
<section class="rejilla">
  <div class="panel">
    <h2><?= e($eq['tipo']) ?> · <?= e($eq['marca']) ?> <?= e($eq['modelo']) ?>
      <span class="chip <?= e(str_replace(' ', '', $eq['estado'])) ?>"><?= e($eq['estado']) ?></span></h2>
    <table class="tabla">
      <?= $fila('Código', $eq['codigo']) ?>
      <?= $fila('Número de serie', $eq['serie']) ?>
      <?= $fila('Sede', $eq['sede'] . ' (' . $eq['red'] . ')') ?>
      <?= $fila('Ubicación', $eq['ubicacion']) ?>
      <?= $fila('Dirección IP', $eq['ip']) ?>
      <?= $fila('Dirección MAC', $eq['mac']) ?>
      <?= $fila('Puerto de verificación', $eq['puerto_check']) ?>
      <?= $fila('Responsable', $eq['responsable']) ?>
      <?= $fila('Fecha de adquisición', $eq['fecha_adquisicion'] ? date('d/m/Y', strtotime($eq['fecha_adquisicion'])) : null) ?>
      <?= $fila('Última verificación', $eq['ultimo_check'] ? $eq['ultimo_resultado'] . ' · ' . date('d/m/Y H:i:s', strtotime($eq['ultimo_check'])) : 'Sin verificar') ?>
      <?= $fila('Observaciones', $eq['observaciones']) ?>
      <?= $fila('Registrado / actualizado', date('d/m/Y H:i', strtotime($eq['creado'])) . ' / ' . date('d/m/Y H:i', strtotime($eq['actualizado']))) ?>
    </table>
    <div class="acciones" style="margin-top:14px">
      <a class="btn-sec" href="index.php">← Volver</a>
      <?php if (puede('tecnico')): ?>
        <a class="btn" href="form.php?id=<?= (int)$eq['id'] ?>">Modificar</a>
        <?php if ($eq['ip'] && $eq['puerto_check']): ?>
          <form method="post" action="verificar.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$eq['id'] ?>"><input type="hidden" name="volver" value="ver.php?id=<?= (int)$eq['id'] ?>"><button class="btn-sec">Verificar disponibilidad</button></form>
        <?php endif; ?>
      <?php endif; ?>
      <?php if (puede('admin')): ?>
        <form method="post" action="eliminar.php" data-confirmar="¿Eliminar <?= e($eq['codigo']) ?>? Esta acción no se puede deshacer."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$eq['id'] ?>"><button class="btn-peligro">Eliminar</button></form>
      <?php endif; ?>
    </div>
  </div>
  <div class="panel">
    <h2>Historial</h2>
    <table class="tabla compacta">
      <thead><tr><th>Fecha</th><th>Acción</th><th>Detalle</th><th>Usuario</th></tr></thead>
      <?php foreach ($movs as $m): ?>
        <tr><td><?= e(date('d/m/Y H:i', strtotime($m['fecha']))) ?></td><td><?= e($m['accion']) ?></td><td><?= e($m['detalle']) ?></td><td><?= e($m['usuario']) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
