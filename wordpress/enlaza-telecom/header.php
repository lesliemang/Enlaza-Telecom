<?php if (!defined('ABSPATH')) { exit; } ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0F2A4A">
<link rel="icon" href="<?php echo esc_url(ENLAZA_URI . '/assets/img/isotipo.svg'); ?>" type="image/svg+xml">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="saltar" href="#contenido">Saltar al contenido</a>

<div class="barra-superior">
  <div class="contenedor barra-superior__fila">
    <span><?php echo enlaza_icono('ubicacion', 15); ?> Matriz <?php echo esc_html(enlaza_opcion('direccion_matriz')); ?> · Sucursal <?php echo esc_html(enlaza_opcion('direccion_sucursal')); ?></span>
    <span class="barra-superior__der">
      <a href="mailto:<?php echo esc_attr(enlaza_opcion('correo')); ?>"><?php echo enlaza_icono('correo', 15); ?> <?php echo esc_html(enlaza_opcion('correo')); ?></a>
      <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', enlaza_opcion('telefono'))); ?>"><?php echo enlaza_icono('telefono', 15); ?> <?php echo esc_html(enlaza_opcion('telefono')); ?></a>
    </span>
  </div>
</div>

<header class="cabecera" id="cabecera">
  <div class="contenedor cabecera__fila">
    <?php enlaza_logo(); ?>
    <button class="cabecera__boton-menu" aria-controls="navegacion" aria-expanded="false" aria-label="Abrir menú">
      <?php echo enlaza_icono('menu', 26); ?>
    </button>
    <nav class="navegacion" id="navegacion" aria-label="Menú principal">
      <?php
      wp_nav_menu([
          'theme_location' => 'principal',
          'container'      => false,
          'menu_class'     => 'menu',
          'depth'          => 1,
          'fallback_cb'    => 'enlaza_menu_respaldo',
      ]);
      ?>
      <div class="navegacion__acciones">
        <a class="boton boton--contorno" href="<?php echo enlaza_portal_url(); ?>"><?php echo enlaza_icono('portal', 18); ?> Portal</a>
        <a class="boton boton--acento" href="<?php echo esc_url(enlaza_url('contacto')); ?>">Diagnóstico gratis</a>
      </div>
    </nav>
  </div>
</header>
<main id="contenido">
