<?php
/** Telefonía IP: centrales, directorio corporativo, IVR y protocolos */
require_once __DIR__ . '/includes/auth.php';
$u = requiere_login();

$errores = [];
// Alta / baja de extensiones en el directorio (solo admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && puede('admin')) {
    csrf_check();
    if (($_POST['accion'] ?? '') === 'agregar') {
        $ext   = trim($_POST['extension'] ?? '');
        $nom   = trim($_POST['nombre'] ?? '');
        $dep   = trim($_POST['departamento'] ?? '');
        $sede  = (int)($_POST['sede_id'] ?? 0);
        $mail  = trim($_POST['correo'] ?? '') ?: null;
        $central = str_starts_with($ext, '1') ? 'PBX1' : 'PBX2';
        if (!preg_match('/^[12]\d{3}$/', $ext)) $errores[] = 'La extensión debe tener 4 dígitos: 1XXX (PBX1 Matriz) o 2XXX (PBX2 Sucursal).';
        if ($nom === '' || mb_strlen($nom) > 80) $errores[] = 'Nombre obligatorio (máx. 80).';
        if ($dep === '' || mb_strlen($dep) > 60) $errores[] = 'Departamento obligatorio (máx. 60).';
        if ($mail !== null && !filter_var($mail, FILTER_VALIDATE_EMAIL)) $errores[] = 'Correo no válido.';
        if (!$errores) {
            try {
                db()->prepare('INSERT INTO extensiones (extension, nombre, departamento, sede_id, central, correo) VALUES (?,?,?,?,?,?)')
                    ->execute([$ext, $nom, $dep, $sede ?: ($central === 'PBX1' ? 1 : 2), $central, $mail]);
                flash('ok', "Extensión {$ext} agregada al directorio. Recuerde crearla también en {$central} (Issabel).");
                redirigir('telefonia.php');
            } catch (PDOException $ex) {
                $errores[] = 'Esa extensión ya existe en el directorio.';
            }
        }
    } elseif (($_POST['accion'] ?? '') === 'eliminar') {
        db()->prepare('DELETE FROM extensiones WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('ok', 'Extensión eliminada del directorio.');
        redirigir('telefonia.php');
    }
}

$q = trim($_GET['q'] ?? '');
$st = db()->prepare("SELECT x.*, s.nombre sede FROM extensiones x JOIN sedes s ON s.id = x.sede_id
                     WHERE ? = '' OR x.extension LIKE ? OR x.nombre LIKE ? OR x.departamento LIKE ?
                     ORDER BY x.extension");
$st->execute([$q, "%{$q}%", "%{$q}%", "%{$q}%"]);
$dir = $st->fetchAll();
$sedes = db()->query('SELECT id, nombre FROM sedes ORDER BY id')->fetchAll();

$titulo = 'Telefonía IP';
$activo = 'telefonia';
require __DIR__ . '/includes/header.php';
?>
<?php foreach ($errores as $er): ?><div class="alerta error"><?= e($er) ?></div><?php endforeach; ?>
<section class="rejilla" data-monitor="/portal/api/metricas.php">
  <div class="panel">
    <h2>Centrales Issabel / Asterisk <small class="vivo">● en vivo</small></h2>
    <ul class="servicios" data-lista="centrales"><li>Verificando…</li></ul>
    <h3>Plan de numeración</h3>
    <table class="tabla compacta">
      <tr><th>Central</th><th>Sede</th><th>Rango</th><th>Ruta saliente</th></tr>
      <tr><td>PBX1</td><td>Matriz Ambato</td><td>1000–1999</td><td>2XXX → troncal <code>enlaza-matriz-sucursal</code></td></tr>
      <tr><td>PBX2</td><td>Sucursal Riobamba</td><td>2000–2999</td><td>1XXX → troncal <code>enlaza-sucursal-matriz</code></td></tr>
    </table>
  </div>
  <div class="panel">
    <h2>IVR corporativo (PBX1)</h2>
    <p>Al marcar <b>7000</b> (o en llamadas entrantes) se reproduce:</p>
    <p class="nota">«Gracias por llamar a ENLAZA Telecom, conectamos tus sedes. Para Ventas, marque 1. Para Soporte técnico, marque 2. Para Proyectos e instalaciones, marque 3. Para Gerencia, marque 4.»</p>
    <table class="tabla compacta">
      <tr><th>Opción</th><th>Destino</th></tr>
      <tr><td>1</td><td>Ventas · 2001 (PBX2, vía troncal)</td></tr>
      <tr><td>2</td><td>Soporte · 1002</td></tr>
      <tr><td>3</td><td>Proyectos · 2002 (PBX2, vía troncal)</td></tr>
      <tr><td>4</td><td>Gerencia · 1001</td></tr>
      <tr><td>Sin opción / inválida</td><td>Repite menú y luego Soporte 1002</td></tr>
    </table>
  </div>
</section>

<section class="panel">
  <h2>Directorio corporativo</h2>
  <form class="filtros" method="get">
    <label>Buscar<input name="q" value="<?= e($q) ?>" placeholder="Extensión, nombre o departamento"></label>
    <button class="btn-sec">Buscar</button>
  </form>
  <table class="tabla">
    <thead><tr><th>Extensión</th><th>Nombre</th><th>Departamento</th><th>Sede</th><th>Central</th><th>Correo</th><?php if (puede('admin')): ?><th></th><?php endif; ?></tr></thead>
    <?php foreach ($dir as $x): ?>
      <tr><td><b><?= e($x['extension']) ?></b></td><td><?= e($x['nombre']) ?></td><td><?= e($x['departamento']) ?></td><td><?= e($x['sede']) ?></td><td><?= e($x['central']) ?></td><td><?= e($x['correo'] ?? '—') ?></td>
      <?php if (puede('admin')): ?><td><form method="post" data-confirmar="¿Quitar la extensión <?= e($x['extension']) ?> del directorio?"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn-peligro btn-mini">Quitar</button></form></td><?php endif; ?></tr>
    <?php endforeach; ?>
  </table>
  <?php if (puede('admin')): ?>
  <h3>Agregar extensión</h3>
  <form method="post" class="filtros">
    <?= csrf_field() ?><input type="hidden" name="accion" value="agregar">
    <label>Extensión<input name="extension" required maxlength="4" size="6" placeholder="1003"></label>
    <label>Nombre<input name="nombre" required maxlength="80"></label>
    <label>Departamento<input name="departamento" required maxlength="60"></label>
    <label>Sede<select name="sede_id"><?php foreach ($sedes as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Correo<input name="correo" type="email" maxlength="100"></label>
    <button class="btn">Agregar</button>
  </form>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>Protocolos: SIP y RTP</h2>
  <table class="tabla">
    <tr><th>Protocolo</th><th>Función</th><th>Puerto</th><th>Cómo identificarlo</th></tr>
    <tr><td><b>SIP</b></td><td>Señalización: registro de softphones (REGISTER), inicio (INVITE), timbrado (180 Ringing), respuesta (200 OK) y fin (BYE) de la llamada.</td><td>UDP 5060</td><td>Wireshark filtro <code>sip</code> · en la central <code>tcpdump -ni any port 5060</code></td></tr>
    <tr><td><b>RTP</b></td><td>Transporte de la voz (audio codificado G.711 / PCMU) una vez establecida la llamada.</td><td>UDP 10000–20000</td><td>Wireshark filtro <code>rtp</code> (Telephony → RTP → RTP Streams) · <code>tcpdump -ni any udp portrange 10000-20000</code></td></tr>
    <tr><td><b>Troncal SIP</b></td><td>Troncal SIP entre PBX1 y PBX2 para llamadas entre sedes.</td><td>UDP 5060</td><td>CLI Asterisk: <code>sip show peers</code> / <code>pjsip show endpoints</code></td></tr>
  </table>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
