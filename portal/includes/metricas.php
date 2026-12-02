<?php
/**
 * Lectura de métricas REALES del servidor Rocky Linux.
 * Fuente: /proc del kernel y el archivo de estado del servicio pice-estado.
 * Ningún valor es estático: todo se calcula en cada solicitud.
 */

/** Lee la línea "cpu" de /proc/stat -> [ocupado, total] */
function _cpu_muestra(): array
{
    $linea = strtok((string)@file_get_contents('/proc/stat'), "\n");
    $v = array_map('intval', array_slice(preg_split('/\s+/', trim($linea)), 1));
    // user nice system idle iowait irq softirq steal
    $idle  = ($v[3] ?? 0) + ($v[4] ?? 0);
    $total = array_sum(array_slice($v, 0, 8));
    return [$total - $idle, $total];
}

/** % de uso de CPU midiendo dos muestras separadas 300 ms */
function cpu_uso(): float
{
    [$o1, $t1] = _cpu_muestra();
    usleep(300000);
    [$o2, $t2] = _cpu_muestra();
    $dt = $t2 - $t1;
    return $dt > 0 ? round(($o2 - $o1) / $dt * 100, 1) : 0.0;
}

function cpu_nucleos(): int
{
    return max(1, substr_count((string)@file_get_contents('/proc/cpuinfo'), 'processor'));
}

/** Memoria a partir de /proc/meminfo (MemAvailable = memoria realmente libre) */
function memoria(): array
{
    $m = [];
    foreach (@file('/proc/meminfo') ?: [] as $l) {
        if (preg_match('/^(\w+):\s+(\d+)/', $l, $x)) {
            $m[$x[1]] = (int)$x[2] * 1024;
        }
    }
    $total = $m['MemTotal'] ?? 0;
    $libre = $m['MemAvailable'] ?? 0;
    $usada = $total - $libre;
    return [
        'total' => $total,
        'usada' => $usada,
        'pct'   => $total ? round($usada / $total * 100, 1) : 0,
        'swap_total' => $m['SwapTotal'] ?? 0,
        'swap_usada' => ($m['SwapTotal'] ?? 0) - ($m['SwapFree'] ?? 0),
    ];
}

/** Almacenamiento de la partición raíz */
function disco(string $ruta = '/'): array
{
    $total = (float)@disk_total_space($ruta);
    $libre = (float)@disk_free_space($ruta);
    $usado = $total - $libre;
    return [
        'total' => $total,
        'usado' => $usado,
        'pct'   => $total ? round($usado / $total * 100, 1) : 0,
    ];
}

/** Tiempo de actividad en segundos desde /proc/uptime */
function uptime_segundos(): int
{
    return (int)floatval(explode(' ', (string)@file_get_contents('/proc/uptime'))[0] ?? 0);
}

function uptime_texto(int $s): string
{
    $d = intdiv($s, 86400);
    $h = intdiv($s % 86400, 3600);
    $m = intdiv($s % 3600, 60);
    return ($d ? "{$d} d " : '') . "{$h} h {$m} min";
}

/** Carga promedio y número de procesos */
function carga(): array
{
    $p = explode(' ', trim((string)@file_get_contents('/proc/loadavg')));
    $procs = explode('/', $p[3] ?? '0/0');
    return [
        'l1' => (float)($p[0] ?? 0), 'l5' => (float)($p[1] ?? 0), 'l15' => (float)($p[2] ?? 0),
        'procesos' => (int)($procs[1] ?? 0),
    ];
}

/** Bytes recibidos/enviados de la interfaz principal (la de más tráfico, sin lo) */
function red(): array
{
    $mejor = ['iface' => '-', 'rx' => 0, 'tx' => 0];
    foreach (array_slice(@file('/proc/net/dev') ?: [], 2) as $l) {
        [$iface, $datos] = array_map('trim', explode(':', $l, 2));
        if ($iface === 'lo' || str_starts_with($iface, 'veth') || str_starts_with($iface, 'docker')) {
            continue;
        }
        $c = preg_split('/\s+/', trim($datos));
        $rx = (int)$c[0];
        $tx = (int)$c[8];
        if ($rx + $tx >= $mejor['rx'] + $mejor['tx']) {
            $mejor = ['iface' => $iface, 'rx' => $rx, 'tx' => $tx];
        }
    }
    return $mejor;
}

function sistema(): array
{
    $os = 'Linux';
    if (is_readable('/etc/os-release') && preg_match('/^PRETTY_NAME="?([^"\n]+)/m', file_get_contents('/etc/os-release'), $x)) {
        $os = $x[1];
    }
    return [
        'hostname' => gethostname() ?: '-',
        'os'       => $os,
        'kernel'   => php_uname('r'),
        'ip'       => $_SERVER['SERVER_ADDR'] ?? '-',
        'php'      => PHP_VERSION,
        'nucleos'  => cpu_nucleos(),
    ];
}

/**
 * Estado de servicios.
 * 1) Fuente principal: /var/lib/pice/estado.json (systemctl + docker, cada 5 s, como root).
 * 2) Respaldo: prueba de puerto TCP desde PHP si el JSON no existe o está desactualizado.
 */
function estado_servicios(): array
{
    global $CFG;
    $json = null;
    $archivo = $CFG['estado_json'] ?? '';
    if ($archivo && is_readable($archivo) && (time() - filemtime($archivo)) < 20) {
        $json = json_decode((string)file_get_contents($archivo), true);
    }
    $res = [];
    foreach ($CFG['servicios_locales'] as $s) {
        $estado = 'Desconocido';
        $fuente = '';
        if ($json && isset($json['servicios'][$s['unidad']])) {
            $estado = $json['servicios'][$s['unidad']] === 'active' ? 'Operativo' : 'Detenido';
            $fuente = 'systemd';
        } elseif (!empty($s['puerto'])) {
            $estado = puerto_abierto('127.0.0.1', (int)$s['puerto'], 0.5) ? 'Operativo' : 'Detenido';
            $fuente = 'TCP ' . $s['puerto'];
        }
        $res[] = $s + ['estado' => $estado, 'fuente' => $fuente];
    }
    return $res;
}

function estado_centrales(): array
{
    global $CFG;
    $res = [];
    foreach ($CFG['centrales'] as $id => $c) {
        $res[$id] = $c + ['en_linea' => puerto_abierto($c['ip'], (int)$c['puerto'], 0.8)];
    }
    return $res;
}

function bytes_legibles(float $b): string
{
    $u = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($b >= 1024 && $i < 4) {
        $b /= 1024;
        $i++;
    }
    return round($b, 1) . ' ' . $u[$i];
}
