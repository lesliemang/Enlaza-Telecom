<?php
/** Dashboard: centro de operaciones con datos reales del servidor */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/metricas.php';
$u = requiere_login();

$titulo = 'Centro de operaciones';
$activo = 'dashboard';

$sys = sistema();
$pdo = db();
$invEstados = $pdo->query("SELECT estado, COUNT(*) n FROM equipos GROUP BY estado")->fetchAll(PDO::FETCH_KEY_PAIR);
$invTotal   = array_sum($invEstados);
$movs       = $pdo->query("SELECT codigo, accion, detalle, usuario, fecha FROM movimientos ORDER BY fecha DESC, id DESC LIMIT 6")->fetchAll();
$nExt       = (int)$pdo->query("SELECT COUNT(*) FROM extensiones")->fetchColumn();

require __DIR__ . '/includes/header.php';
?>
<section class="tarjetas" data-monitor="/portal/api/metricas.php">
  <div class="kpi">
    <span class="et">Servidor</span>
    <strong class="ok-txt">Activo</strong>
    <small><?= e($sys['hostname']) ?> · <span data-m="uptime">—</span></small>
  </div>
  <div class="kpi">
    <span class="et">Servicios</span>
    <strong data-m="servicios_resumen">—</strong>
    <small>operativos</small>
  </div>
  <div class="kpi">
    <span class="et">CPU</span>
    <strong data-m="cpu">—</strong>
    <div class="barra-uso"><i data-b="cpu"></i></div>
  </div>
  <div class="kpi">
    <span class="et">RAM</span>
    <strong data-m="ram">—</strong>
    <div class="barra-uso"><i data-b="ram"></i></div>
  </div>
  <div class="kpi">
    <span class="et">Almacenamiento</span>
    <strong data-m="disco">—</strong>
    <div class="barra-uso"><i data-b="disco"></i></div>
  </div>
</section>

<section class="rejilla">
  <div class="panel">
    <h2>Utilización de recursos <small class="vivo">● en vivo</small></h2>
    <canvas id="grafico" height="190" aria-label="Historial de CPU y RAM"></canvas>
    <p class="leyenda"><span class="c-cpu">■ CPU</span> <span class="c-ram">■ RAM</span> · últimos 3 minutos, actualización cada 3 s</p>
  </div>
  <div class="panel">
    <h2>Estado de servicios</h2>
    <ul class="servicios" data-lista="servicios"><li>Cargando…</li></ul>
  </div>
</section>

<section class="rejilla">
  <div class="panel">
    <h2>Inventario tecnológico</h2>
    <div class="mini-kpis">
      <div><strong><?= $invTotal ?></strong><span>equipos</span></div>
      <?php foreach (['Operativo' => 'ok', 'Mantenimiento' => 'aviso', 'Averiado' => 'error', 'De baja' => 'gris'] as $est => $cls): ?>
        <div class="<?= $cls ?>"><strong><?= (int)($invEstados[$est] ?? 0) ?></strong><span><?= $est ?></span></div>
      <?php endforeach; ?>
    </div>
    <h3>Últimos movimientos</h3>
    <table class="tabla compacta">
      <?php foreach ($movs as $m): ?>
        <tr><td><?= e(date('d/m H:i', strtotime($m['fecha']))) ?></td><td><b><?= e($m['codigo']) ?></b></td><td><?= e($m['accion']) ?></td><td><?= e($m['usuario']) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <a class="btn-sec" href="/portal/inventario/index.php">Abrir inventario →</a>
  </div>
  <div class="panel">
    <h2>Telefonía IP</h2>
    <ul class="servicios" data-lista="centrales"><li>Verificando centrales…</li></ul>
    <p><?= $nExt ?> extensiones en el directorio corporativo · Troncal SIP Matriz ↔ Sucursal</p>
    <a class="btn-sec" href="/portal/telefonia.php">Ver directorio →</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
