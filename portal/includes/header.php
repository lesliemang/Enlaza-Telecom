<?php
/** Encabezado y menú lateral del portal. Espera $titulo y $activo. */
$u = usuario_actual();
$titulo = $titulo ?? 'Portal PICE';
$activo = $activo ?? '';
$menu = [
    'dashboard'  => ['/portal/dashboard.php',        'Dashboard',      'consulta'],
    'monitoreo'  => ['/portal/monitoreo.php',        'Monitoreo',      'consulta'],
    'inventario' => ['/portal/inventario/index.php', 'Inventario',     'consulta'],
    'telefonia'  => ['/portal/telefonia.php',        'Telefonía IP',   'consulta'],
    'admin'      => ['/portal/admin/usuarios.php',   'Administración', 'admin'],
];
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> | ENLAZA Telecom · Portal PICE</title>
<link rel="icon" href="/portal/assets/isotipo.svg">
<link rel="stylesheet" href="/portal/assets/style.css">
</head>
<body>
<div class="app">
  <aside class="lateral">
    <a class="marca" href="/portal/dashboard.php">
      <img src="/portal/assets/isotipo.svg" alt="" width="38" height="38">
      <span><strong>ENLAZA</strong><small>Portal PICE</small></span>
    </a>
    <nav>
      <?php foreach ($menu as $clave => [$url, $texto, $rol]): if (!puede($rol)) continue; ?>
        <a href="<?= $url ?>" class="<?= $activo === $clave ? 'activo' : '' ?>"><?= e($texto) ?></a>
      <?php endforeach; ?>
      <a href="/" target="_blank" rel="noopener">Sitio web ↗</a>
    </nav>
    <div class="usuario">
      <span><?= e($u['nombre'] ?? '') ?></span>
      <small class="rol rol-<?= e($u['rol'] ?? '') ?>"><?= e($u['rol'] ?? '') ?></small>
      <form method="post" action="/portal/logout.php"><?= csrf_field() ?><button class="btn-sec">Cerrar sesión</button></form>
    </div>
  </aside>
  <main class="contenido">
    <header class="barra">
      <h1><?= e($titulo) ?></h1>
      <span class="reloj" id="reloj"><?= date('d/m/Y H:i') ?></span>
    </header>
    <?php foreach ($_SESSION['flash'] ?? [] as $f): ?>
      <div class="alerta <?= e($f['tipo']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; unset($_SESSION['flash']); ?>
