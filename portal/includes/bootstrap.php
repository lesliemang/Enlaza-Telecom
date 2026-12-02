<?php
/**
 * Arranque común: configuración, sesión segura, conexión PDO y utilidades.
 */
declare(strict_types=1);

$CONFIG_FILE = __DIR__ . '/../config.php';
if (!is_file($CONFIG_FILE)) {
    http_response_code(500);
    exit('Falta portal/config.php. Copie config.example.php como config.php y complete los datos.');
}
$CFG = require $CONFIG_FILE;

date_default_timezone_set('America/Guayaquil');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/portal',
        'httponly' => true,
        'samesite' => 'Strict',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_name('PICESESSID');
    session_start();
}

/** Conexión única a MariaDB */
function db(): PDO
{
    static $pdo = null;
    global $CFG;
    if ($pdo === null) {
        $d = $CFG['db'];
        $pdo = new PDO(
            "mysql:host={$d['host']};dbname={$d['name']};charset=utf8mb4",
            $d['user'],
            $d['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

/** Escapar salida HTML */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Token CSRF para formularios */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Solicitud no válida (CSRF). Recargue la página.');
    }
}

/** Mensajes flash entre redirecciones */
function flash(string $tipo, string $msg): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $msg];
}

function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function ip_cliente(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Comprueba si un puerto TCP responde (usado para servicios y equipos) */
function puerto_abierto(string $host, int $puerto, float $timeout = 1.0): bool
{
    $errno = 0;
    $errstr = '';
    $fp = @fsockopen($host, $puerto, $errno, $errstr, $timeout);
    if ($fp) {
        fclose($fp);
        return true;
    }
    return false;
}
