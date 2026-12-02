<?php
/** Registrar o modificar un equipo */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/inventario.php';
$u = requiere_login();
requiere_rol('tecnico');

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$actual = null;
if ($id) {
    $st = db()->prepare('SELECT * FROM equipos WHERE id = ?');
    $st->execute([$id]);
    $actual = $st->fetch();
    if (!$actual) {
        flash('error', 'El equipo no existe.');
        redirigir('index.php');
    }
}

$campos = ['codigo', 'tipo', 'marca', 'modelo', 'serie', 'ip', 'mac', 'puerto_check', 'sede_id', 'ubicacion', 'estado', 'responsable', 'fecha_adquisicion', 'observaciones'];
$datos = $actual ?: ['estado' => 'Operativo', 'tipo' => 'Switch', 'codigo' => siguiente_codigo('Switch')];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$limpio, $errores] = validar_equipo($_POST, $id);
    $datos = array_merge($datos, $_POST);
    if (!$errores) {
        $cols = array_keys($limpio);
        try {
            if ($id) {
                $set = implode(', ', array_map(fn($c) => "{$c} = :{$c}", $cols));
                $st = db()->prepare("UPDATE equipos SET {$set} WHERE id = :id");
                $st->execute($limpio + ['id' => $id]);
                registrar_movimiento($id, $limpio['codigo'], 'Modificación', describir_cambios(array_intersect_key($actual, $limpio), $limpio));
                flash('ok', "Equipo {$limpio['codigo']} actualizado.");
            } else {
                $st = db()->prepare('INSERT INTO equipos (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')');
                $st->execute($limpio);
                $id = (int)db()->lastInsertId();
                registrar_movimiento($id, $limpio['codigo'], 'Registro', "{$limpio['tipo']} {$limpio['marca']} {$limpio['modelo']} registrado");
                flash('ok', "Equipo {$limpio['codigo']} registrado correctamente.");
            }
            redirigir('ver.php?id=' . $id);
        } catch (PDOException $ex) {
            $errores['general'] = 'No se pudo guardar: ' . ($ex->getCode() === '23000' ? 'dato duplicado.' : 'error de base de datos.');
        }
    }
}

$titulo = $id ? 'Modificar equipo ' . ($actual['codigo'] ?? '') : 'Registrar equipo';
$activo = 'inventario';
$v = fn($k) => e((string)($datos[$k] ?? ''));
$err = fn($k) => isset($errores[$k]) ? '<span class="err">' . e($errores[$k]) . '</span>' : '';
$inv = fn($k) => isset($errores[$k]) ? 'class="invalido"' : '';

require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
  <?php if ($errores): ?><div class="alerta error">Revise los campos marcados. <?= e($errores['general'] ?? '') ?></div><?php endif; ?>
  <form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label><span>Tipo <b class="req">*</b></span>
      <select name="tipo" id="tipo" <?= $inv('tipo') ?>>
        <?php foreach (TIPOS_EQUIPO as $t): ?><option <?= $t === ($datos['tipo'] ?? '') ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
      </select><?= $err('tipo') ?></label>
    <label><span>Código <b class="req">*</b></span>
      <input name="codigo" id="codigo" value="<?= $v('codigo') ?>" required pattern="ENZ-[A-Z]{2,3}-\d{3}" <?= $inv('codigo') ?>><?= $err('codigo') ?></label>
    <label><span>Marca <b class="req">*</b></span><input name="marca" value="<?= $v('marca') ?>" required maxlength="50" <?= $inv('marca') ?>><?= $err('marca') ?></label>
    <label><span>Modelo <b class="req">*</b></span><input name="modelo" value="<?= $v('modelo') ?>" required maxlength="60" <?= $inv('modelo') ?>><?= $err('modelo') ?></label>
    <label><span>Número de serie</span><input name="serie" value="<?= $v('serie') ?>" maxlength="60" <?= $inv('serie') ?>><?= $err('serie') ?></label>
    <label><span>Sede <b class="req">*</b></span>
      <select name="sede_id" <?= $inv('sede_id') ?>>
        <option value="">Seleccione…</option>
        <?php foreach (sedes() as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === (int)($datos['sede_id'] ?? 0) ? 'selected' : '' ?>><?= e($s['nombre']) ?> (<?= e($s['red']) ?>)</option><?php endforeach; ?>
      </select><?= $err('sede_id') ?></label>
    <label><span>Ubicación <b class="req">*</b></span><input name="ubicacion" value="<?= $v('ubicacion') ?>" required maxlength="80" placeholder="Rack principal, Recepción…" <?= $inv('ubicacion') ?>><?= $err('ubicacion') ?></label>
    <label><span>Dirección IP</span><input name="ip" value="<?= $v('ip') ?>" placeholder="192.168.10.25" <?= $inv('ip') ?>><?= $err('ip') ?></label>
    <label><span>Dirección MAC</span><input name="mac" value="<?= $v('mac') ?>" placeholder="AA:BB:CC:DD:EE:FF" <?= $inv('mac') ?>><?= $err('mac') ?></label>
    <label><span>Puerto para verificar (TCP)</span><input name="puerto_check" value="<?= $v('puerto_check') ?>" placeholder="80, 443, 22…" inputmode="numeric" <?= $inv('puerto_check') ?>><?= $err('puerto_check') ?></label>
    <label><span>Estado <b class="req">*</b></span>
      <select name="estado" <?= $inv('estado') ?>>
        <?php foreach (ESTADOS_EQUIPO as $t): ?><option <?= $t === ($datos['estado'] ?? '') ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
      </select><?= $err('estado') ?></label>
    <label><span>Responsable</span><input name="responsable" value="<?= $v('responsable') ?>" maxlength="80" <?= $inv('responsable') ?>><?= $err('responsable') ?></label>
    <label><span>Fecha de adquisición</span><input type="date" name="fecha_adquisicion" value="<?= $v('fecha_adquisicion') ?>" max="<?= date('Y-m-d') ?>" <?= $inv('fecha_adquisicion') ?>><?= $err('fecha_adquisicion') ?></label>
    <label class="ancho"><span>Observaciones</span><textarea name="observaciones" rows="3" maxlength="1000" <?= $inv('observaciones') ?>><?= $v('observaciones') ?></textarea><?= $err('observaciones') ?></label>
    <div class="ancho acciones">
      <button class="btn"><?= $id ? 'Guardar cambios' : 'Registrar equipo' ?></button>
      <a class="btn-sec" href="<?= $id ? 'ver.php?id=' . (int)$id : 'index.php' ?>">Cancelar</a>
    </div>
  </form>
</section>
<?php if (!$id): ?>
<script>
// Sugerir el código según el tipo (el servidor valida de todos modos)
document.getElementById('tipo').addEventListener('change', async (e) => {
  const r = await fetch('codigo_sugerido.php?tipo=' + encodeURIComponent(e.target.value));
  if (r.ok) document.getElementById('codigo').value = await r.text();
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
