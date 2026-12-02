<?php
/**
 * Aplicación propia: Inventario tecnológico.
 * Reglas de negocio y validación compartidas por los formularios.
 */
const TIPOS_EQUIPO = ['Servidor', 'Router', 'Switch', 'Access Point', 'Central IP', 'Teléfono IP', 'PC', 'Impresora', 'Cámara IP', 'UPS', 'Otro'];
const ESTADOS_EQUIPO = ['Operativo', 'Mantenimiento', 'Averiado', 'De baja'];
const PREFIJOS = [
    'Servidor' => 'SRV', 'Router' => 'RTR', 'Switch' => 'SW', 'Access Point' => 'AP', 'Central IP' => 'PBX',
    'Teléfono IP' => 'TEL', 'PC' => 'PC', 'Impresora' => 'IMP', 'Cámara IP' => 'CAM', 'UPS' => 'UPS', 'Otro' => 'OTR',
];

function sedes(): array
{
    return db()->query('SELECT id, nombre, red FROM sedes ORDER BY id')->fetchAll();
}

/** ¿La IP pertenece a la red CIDR de la sede? */
function ip_en_red(string $ip, string $cidr): bool
{
    [$red, $mask] = explode('/', $cidr) + [1 => 32];
    $m = -1 << (32 - (int)$mask);
    return (ip2long($ip) & $m) === (ip2long($red) & $m);
}

/** Sugiere el siguiente código libre, p. ej. ENZ-SW-002 */
function siguiente_codigo(string $tipo): string
{
    $pref = 'ENZ-' . (PREFIJOS[$tipo] ?? 'OTR') . '-';
    $st = db()->prepare('SELECT codigo FROM equipos WHERE codigo LIKE ?');
    $st->execute([$pref . '%']);
    $max = 0;
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $c) {
        $max = max($max, (int)substr($c, strlen($pref)));
    }
    return $pref . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
}

/**
 * Valida y normaliza los datos del formulario.
 * Devuelve [datos_limpios, errores_por_campo].
 */
function validar_equipo(array $in, ?int $id = null): array
{
    $d = [];
    $err = [];
    $txt = fn($k) => trim((string)($in[$k] ?? ''));

    $d['codigo'] = strtoupper($txt('codigo'));
    if (!preg_match('/^ENZ-[A-Z]{2,3}-\d{3}$/', $d['codigo'])) {
        $err['codigo'] = 'Formato ENZ-XXX-000 (ej. ENZ-SW-002).';
    }

    $d['tipo'] = $txt('tipo');
    if (!in_array($d['tipo'], TIPOS_EQUIPO, true)) {
        $err['tipo'] = 'Seleccione un tipo válido.';
    }

    foreach (['marca' => 50, 'modelo' => 60, 'ubicacion' => 80] as $campo => $max) {
        $d[$campo] = $txt($campo);
        if ($d[$campo] === '') {
            $err[$campo] = 'Obligatorio.';
        } elseif (mb_strlen($d[$campo]) > $max) {
            $err[$campo] = "Máximo {$max} caracteres.";
        }
    }

    $d['serie'] = $txt('serie') ?: null;
    if ($d['serie'] !== null && !preg_match('/^[A-Za-z0-9\-\/]{3,60}$/', $d['serie'])) {
        $err['serie'] = 'Solo letras, números, guiones (3-60).';
    }

    $d['sede_id'] = (int)($in['sede_id'] ?? 0);
    $sede = null;
    foreach (sedes() as $s) {
        if ((int)$s['id'] === $d['sede_id']) {
            $sede = $s;
        }
    }
    if (!$sede) {
        $err['sede_id'] = 'Seleccione una sede.';
    }

    $d['ip'] = $txt('ip') ?: null;
    if ($d['ip'] !== null) {
        if (!filter_var($d['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $err['ip'] = 'IPv4 no válida (ej. 192.168.10.25).';
        } elseif ($sede && !ip_en_red($d['ip'], $sede['red'])) {
            $err['ip'] = "La IP no pertenece a la red de la sede ({$sede['red']}).";
        }
    }

    $d['mac'] = strtoupper(str_replace('-', ':', $txt('mac'))) ?: null;
    if ($d['mac'] !== null && !preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $d['mac'])) {
        $err['mac'] = 'Formato AA:BB:CC:DD:EE:FF.';
    }

    $p = $txt('puerto_check');
    $d['puerto_check'] = $p === '' ? null : (int)$p;
    if ($p !== '' && (!ctype_digit($p) || $d['puerto_check'] < 1 || $d['puerto_check'] > 65535)) {
        $err['puerto_check'] = 'Puerto entre 1 y 65535.';
    }
    if ($d['puerto_check'] !== null && $d['ip'] === null) {
        $err['puerto_check'] = 'Para verificar disponibilidad se necesita una IP.';
    }

    $d['estado'] = $txt('estado');
    if (!in_array($d['estado'], ESTADOS_EQUIPO, true)) {
        $err['estado'] = 'Estado no válido.';
    }

    $d['responsable'] = $txt('responsable') ?: null;
    if ($d['responsable'] !== null && mb_strlen($d['responsable']) > 80) {
        $err['responsable'] = 'Máximo 80 caracteres.';
    }

    $f = $txt('fecha_adquisicion');
    $d['fecha_adquisicion'] = $f ?: null;
    if ($f !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $f);
        if (!$dt || $dt->format('Y-m-d') !== $f) {
            $err['fecha_adquisicion'] = 'Fecha no válida.';
        } elseif ($dt > new DateTime('today')) {
            $err['fecha_adquisicion'] = 'No puede ser una fecha futura.';
        }
    }

    $d['observaciones'] = $txt('observaciones') ?: null;
    if ($d['observaciones'] !== null && mb_strlen($d['observaciones']) > 1000) {
        $err['observaciones'] = 'Máximo 1000 caracteres.';
    }

    // Unicidad (código, serie, IP) excluyendo el propio registro al editar
    foreach (['codigo' => 'código', 'serie' => 'número de serie', 'ip' => 'dirección IP'] as $campo => $nombre) {
        if (!isset($err[$campo]) && $d[$campo] !== null) {
            $st = db()->prepare("SELECT codigo FROM equipos WHERE {$campo} = ? AND id <> ?");
            $st->execute([$d[$campo], $id ?? 0]);
            if ($otro = $st->fetchColumn()) {
                $err[$campo] = "Ese {$nombre} ya está asignado a {$otro}.";
            }
        }
    }
    return [$d, $err];
}

function registrar_movimiento(?int $equipoId, string $codigo, string $accion, string $detalle): void
{
    $st = db()->prepare('INSERT INTO movimientos (equipo_id, codigo, accion, detalle, usuario) VALUES (?, ?, ?, ?, ?)');
    $st->execute([$equipoId, $codigo, $accion, mb_substr($detalle, 0, 255), usuario_actual()['usuario'] ?? 'sistema']);
}

/** Describe qué campos cambiaron entre dos versiones del equipo */
function describir_cambios(array $antes, array $despues): string
{
    $cambios = [];
    foreach ($despues as $k => $v) {
        if ((string)($antes[$k] ?? '') !== (string)($v ?? '')) {
            $cambios[] = "{$k}: '" . ($antes[$k] ?? '') . "' → '" . ($v ?? '') . "'";
        }
    }
    return $cambios ? implode('; ', $cambios) : 'Sin cambios';
}
