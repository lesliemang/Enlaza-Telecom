<?php
/**
 * Control de acceso: sesión obligatoria, expiración por inactividad y roles.
 * Roles: admin (todo), tecnico (registrar/modificar), consulta (solo ver).
 */
require_once __DIR__ . '/bootstrap.php';

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function requiere_login(): array
{
    global $CFG;
    $u = usuario_actual();
    if (!$u) {
        redirigir('/portal/index.php');
    }
    $limite = ($CFG['sesion_minutos'] ?? 30) * 60;
    if (time() - ($_SESSION['ultimo_movimiento'] ?? 0) > $limite) {
        session_unset();
        session_destroy();
        redirigir('/portal/index.php?expirada=1');
    }
    $_SESSION['ultimo_movimiento'] = time();
    return $u;
}

/** Niveles: consulta=1, tecnico=2, admin=3 */
function nivel(string $rol): int
{
    return ['consulta' => 1, 'tecnico' => 2, 'admin' => 3][$rol] ?? 0;
}

function puede(string $rolMinimo): bool
{
    $u = usuario_actual();
    return $u && nivel($u['rol']) >= nivel($rolMinimo);
}

function requiere_rol(string $rolMinimo): void
{
    if (!puede($rolMinimo)) {
        http_response_code(403);
        require __DIR__ . '/header.php';
        echo '<div class="alerta error">No tiene permisos para esta acción (se requiere rol ' . e($rolMinimo) . ').</div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

function registrar_acceso(string $usuario, string $evento): void
{
    $st = db()->prepare('INSERT INTO accesos (usuario, evento, ip) VALUES (?, ?, ?)');
    $st->execute([$usuario, $evento, ip_cliente()]);
}
