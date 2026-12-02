<?php
/** Cierre de sesión (solo por POST con token CSRF) */
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && usuario_actual()) {
    csrf_check();
    registrar_acceso(usuario_actual()['usuario'], 'logout');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
redirigir('/portal/index.php?salio=1');
