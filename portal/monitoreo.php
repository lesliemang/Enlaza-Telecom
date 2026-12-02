<?php
/** Monitoreo detallado del servidor */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/metricas.php';
$u = requiere_login();

$titulo = 'Monitoreo del servidor';
$activo = 'monitoreo';
$sys = sistema();
$mem = memoria();
$dsk = disco('/');

require __DIR__ . '/includes/header.php';
?>
<section class="tarjetas" data-monitor="/portal/api/metricas.php">
  <div class="kpi"><span class="et">CPU (<?= (int)$sys['nucleos'] ?> núcleos)</span><strong data-m="cpu">—</strong><div class="barra-uso"><i data-b="cpu"></i></div></div>
  <div class="kpi"><span class="et">RAM (<?= e(bytes_legibles($mem['total'])) ?>)</span><strong data-m="ram">—</strong><small data-m="ram_detalle">—</small><div class="barra-uso"><i data-b="ram"></i></div></div>
  <div class="kpi"><span class="et">Disco / (<?= e(bytes_legibles($dsk['total'])) ?>)</span><strong data-m="disco">—</strong><small data-m="disco_detalle">—</small><div class="barra-uso"><i data-b="disco"></i></div></div>
  <div class="kpi"><span class="et">Tiempo de actividad</span><strong data-m="uptime">—</strong></div>
  <div class="kpi"><span class="et">Carga promedio (1/5/15 min)</span><strong data-m="carga">—</strong><small data-m="procesos">—</small></div>
  <div class="kpi"><span class="et">Red (<span data-m="iface">—</span>)</span><strong data-m="red">—</strong><small>bajada / subida</small></div>
</section>

<section class="rejilla">
  <div class="panel">
    <h2>Historial CPU y RAM <small class="vivo">● en vivo</small></h2>
    <canvas id="grafico" height="220"></canvas>
    <p class="leyenda"><span class="c-cpu">■ CPU</span> <span class="c-ram">■ RAM</span> · actualización cada 3 s</p>
  </div>
  <div class="panel">
    <h2>Servicios</h2>
    <ul class="servicios" data-lista="servicios"><li>Cargando…</li></ul>
    <p class="nota">Fuente <b>systemd</b>: servicio <code>pice-estado</code> (systemctl/docker cada 5 s). Fuente <b>TCP</b>: prueba directa de puerto desde PHP si el anterior no está disponible.</p>
  </div>
</section>

<section class="panel">
  <h2>Información del sistema</h2>
  <table class="tabla">
    <tr><th>Nombre del servidor</th><td><?= e($sys['hostname']) ?></td><th>Sistema operativo</th><td><?= e($sys['os']) ?></td></tr>
    <tr><th>Dirección IP</th><td><?= e($sys['ip']) ?></td><th>Kernel</th><td><?= e($sys['kernel']) ?></td></tr>
    <tr><th>PHP</th><td><?= e($sys['php']) ?></td><th>Swap usada</th><td><?= e(bytes_legibles($mem['swap_usada'])) ?> de <?= e(bytes_legibles($mem['swap_total'])) ?></td></tr>
  </table>
  <p class="nota">Prueba de carga controlada: en el servidor ejecute <code>sudo /opt/enlaza/scripts/carga_controlada.sh 60</code> y observe cómo sube la CPU en esta pantalla.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
