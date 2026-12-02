<?php
/** Inicio de sesión del Portal PICE */
require_once __DIR__ . '/includes/auth.php';

if (usuario_actual()) {
    redirigir('/portal/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = (string)($_POST['clave'] ?? '');

    if ($usuario === '' || $clave === '') {
        $error = 'Ingrese usuario y contraseña.';
    } else {
        // Freno simple a fuerza bruta: 5 fallos en 10 minutos desde la misma IP
        $st = db()->prepare("SELECT COUNT(*) FROM accesos WHERE ip = ? AND evento = 'login_fallido' AND fecha > NOW() - INTERVAL 10 MINUTE");
        $st->execute([ip_cliente()]);
        if ((int)$st->fetchColumn() >= 5) {
            $error = 'Demasiados intentos fallidos. Espere 10 minutos.';
        } else {
            $st = db()->prepare('SELECT * FROM usuarios WHERE usuario = ? AND activo = 1');
            $st->execute([$usuario]);
            $fila = $st->fetch();
            if ($fila && password_verify($clave, $fila['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['usuario'] = [
                    'id' => (int)$fila['id'], 'usuario' => $fila['usuario'],
                    'nombre' => $fila['nombre'], 'rol' => $fila['rol'],
                ];
                $_SESSION['ultimo_movimiento'] = time();
                db()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?')->execute([$fila['id']]);
                registrar_acceso($usuario, 'login_ok');
                redirigir('/portal/dashboard.php');
            }
            registrar_acceso($usuario, 'login_fallido');
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ingreso | ENLAZA Telecom · Portal PICE</title>
<link rel="icon" href="/portal/assets/isotipo.svg">
<link rel="stylesheet" href="/portal/assets/style.css">
</head>
<body class="login">
  <form class="caja-login" method="post" autocomplete="off">
    <img src="/portal/assets/logo.svg" alt="ENLAZA Telecom" width="260">
    <h1>Portal PICE</h1>
    <p class="sub">Centro de operaciones · acceso restringido</p>
    <?php if (isset($_GET['salio'])): ?><div class="alerta ok">Sesión cerrada correctamente.</div><?php endif; ?>
    <?php if (isset($_GET['expirada'])): ?><div class="alerta aviso">La sesión expiró por inactividad.</div><?php endif; ?>
    <?php if ($error): ?><div class="alerta error"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label>Usuario<input name="usuario" required maxlength="40" autofocus value="<?= e($_POST['usuario'] ?? '') ?>"></label>
    <label>Contraseña<input name="clave" type="password" required></label>
    <button class="btn">Ingresar</button>
    <a class="volver" href="/">← Volver al sitio web</a>
  </form>
</body>
</html>
