<?php
/** Administración: usuarios del portal y registro de accesos (solo admin) */
require_once __DIR__ . '/../includes/auth.php';
$u = requiere_login();
requiere_rol('admin');

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $acc = $_POST['accion'] ?? '';
    $roles = ['admin', 'tecnico', 'consulta'];

    if ($acc === 'crear') {
        $usuario = strtolower(trim($_POST['usuario'] ?? ''));
        $nombre  = trim($_POST['nombre'] ?? '');
        $rol     = $_POST['rol'] ?? '';
        $clave   = (string)($_POST['clave'] ?? '');
        if (!preg_match('/^[a-z][a-z0-9._]{2,39}$/', $usuario)) $errores[] = 'Usuario: 3-40 caracteres, minúsculas, números, punto o guion bajo.';
        if ($nombre === '' || mb_strlen($nombre) > 100) $errores[] = 'Nombre obligatorio.';
        if (!in_array($rol, $roles, true)) $errores[] = 'Rol no válido.';
        if (strlen($clave) < 8 || !preg_match('/\d/', $clave) || !preg_match('/[A-Za-z]/', $clave)) $errores[] = 'La contraseña debe tener al menos 8 caracteres, con letras y números.';
        if (!$errores) {
            try {
                db()->prepare('INSERT INTO usuarios (usuario, nombre, password_hash, rol) VALUES (?,?,?,?)')
                    ->execute([$usuario, $nombre, password_hash($clave, PASSWORD_DEFAULT), $rol]);
                flash('ok', "Usuario {$usuario} creado con rol {$rol}.");
                redirigir('usuarios.php');
            } catch (PDOException $ex) {
                $errores[] = 'Ese usuario ya existe.';
            }
        }
    } elseif (in_array($acc, ['rol', 'estado', 'clave'], true)) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $u['id'] && $acc !== 'clave') {
            $errores[] = 'No puede cambiar su propio rol ni desactivarse.';
        } elseif ($acc === 'rol' && in_array($_POST['rol'] ?? '', $roles, true)) {
            db()->prepare('UPDATE usuarios SET rol = ? WHERE id = ?')->execute([$_POST['rol'], $id]);
            flash('ok', 'Rol actualizado.');
            redirigir('usuarios.php');
        } elseif ($acc === 'estado') {
            db()->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
            flash('ok', 'Estado del usuario actualizado.');
            redirigir('usuarios.php');
        } elseif ($acc === 'clave') {
            $clave = (string)($_POST['clave'] ?? '');
            if (strlen($clave) < 8 || !preg_match('/\d/', $clave) || !preg_match('/[A-Za-z]/', $clave)) {
                $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres, con letras y números.';
            } else {
                db()->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')->execute([password_hash($clave, PASSWORD_DEFAULT), $id]);
                flash('ok', 'Contraseña actualizada.');
                redirigir('usuarios.php');
            }
        }
    }
}

$usuarios = db()->query('SELECT id, usuario, nombre, rol, activo, ultimo_acceso FROM usuarios ORDER BY rol, usuario')->fetchAll();
$accesos  = db()->query('SELECT usuario, evento, ip, fecha FROM accesos ORDER BY id DESC LIMIT 15')->fetchAll();

$titulo = 'Administración';
$activo = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<?php foreach ($errores as $er): ?><div class="alerta error"><?= e($er) ?></div><?php endforeach; ?>
<section class="panel">
  <h2>Usuarios del portal</h2>
  <p class="nota"><b>admin</b>: todo, incluido eliminar y gestionar usuarios · <b>tecnico</b>: registrar, modificar y verificar equipos · <b>consulta</b>: solo lectura.</p>
  <div class="desplazar">
  <table class="tabla">
    <thead><tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th>Nueva contraseña</th></tr></thead>
    <?php foreach ($usuarios as $x): $propio = (int)$x['id'] === $u['id']; ?>
      <tr>
        <td><b><?= e($x['usuario']) ?></b></td>
        <td><?= e($x['nombre']) ?></td>
        <td><form method="post" class="acciones"><?= csrf_field() ?><input type="hidden" name="accion" value="rol"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
          <select name="rol" <?= $propio ? 'disabled' : '' ?> onchange="this.form.submit()">
            <?php foreach (['admin', 'tecnico', 'consulta'] as $r): ?><option <?= $r === $x['rol'] ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?>
          </select></form></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
          <button class="btn-sec btn-mini" <?= $propio ? 'disabled' : '' ?>><?= $x['activo'] ? 'Activo · desactivar' : 'Inactivo · activar' ?></button></form></td>
        <td><?= $x['ultimo_acceso'] ? e(date('d/m/Y H:i', strtotime($x['ultimo_acceso']))) : '—' ?></td>
        <td><form method="post" class="acciones"><?= csrf_field() ?><input type="hidden" name="accion" value="clave"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
          <input type="password" name="clave" placeholder="mín. 8" size="10" required><button class="btn-sec btn-mini">Cambiar</button></form></td>
      </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <h3>Crear usuario</h3>
  <form method="post" class="filtros">
    <?= csrf_field() ?><input type="hidden" name="accion" value="crear">
    <label>Usuario<input name="usuario" required maxlength="40"></label>
    <label>Nombre completo<input name="nombre" required maxlength="100"></label>
    <label>Rol<select name="rol"><option>consulta</option><option>tecnico</option><option>admin</option></select></label>
    <label>Contraseña<input name="clave" type="password" required minlength="8"></label>
    <button class="btn">Crear</button>
  </form>
</section>

<section class="panel">
  <h2>Registro de accesos</h2>
  <table class="tabla compacta">
    <thead><tr><th>Fecha</th><th>Usuario</th><th>Evento</th><th>IP de origen</th></tr></thead>
    <?php foreach ($accesos as $a): ?>
      <tr><td><?= e(date('d/m/Y H:i:s', strtotime($a['fecha']))) ?></td><td><?= e($a['usuario']) ?></td><td><?= e($a['evento']) ?></td><td><?= e($a['ip']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
