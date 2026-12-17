<?php
// includes/header.php — Encabezado común. Antes de incluirlo define $titulo.
// Uso:  $titulo = 'Catálogo';  require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/auth.php';

$u = usuario_actual();
$items_carrito = array_sum($_SESSION['carrito']['p'] ?? []) + array_sum($_SESSION['carrito']['s'] ?? []);

// Categorías para el menú (todas las páginas cargan config/db.php antes del header)
$menu_categorias = isset($pdo) ? $pdo->query('SELECT id_categoria, nombre FROM categoria ORDER BY nombre')->fetchAll() : [];
$cat_activa = (int) ($_GET['cat'] ?? 0);
$busqueda   = $_GET['q'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'Inicio') ?> · Blush</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Playfair+Display:ital,wght@0,600;1,600;1,700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/glowup.css" rel="stylesheet">
    <meta name="csrf" content="<?= csrf_token() ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
</head>
<body>

<!-- Barra de avisos -->
<div class="aviso-top">
  <div class="container">
    <span><i class="bi bi-bag-heart"></i>Aparta en línea y recoge en nuestra tienda de Tolcayuca</span>
    <span><i class="bi bi-cash-coin"></i>Pagas en efectivo o transferencia</span>
  </div>
</div>

<header class="header-glowup">
  <div class="container">
    <div class="header-fila">
      <a class="logo" href="<?= BASE_URL ?>/index.php">
        <span class="marca">Blush</span>
        <span class="sub">Maquillaje · Accesorios</span>
      </a>

      <form class="buscador" action="<?= BASE_URL ?>/catalogo.php" method="get" role="search">
        <input type="search" name="q" value="<?= e($busqueda) ?>" placeholder="¿Qué estás buscando?" aria-label="Buscar productos">
        <button type="submit" aria-label="Buscar"><i class="bi bi-search"></i></button>
      </form>

      <nav class="iconos">
        <?php if ($u === null): ?>
          <a class="icono" href="<?= BASE_URL ?>/login.php"><i class="bi bi-person"></i><small>Mi cuenta</small></a>
        <?php elseif (es_rol(ROL_CLIENTE)): ?>
          <a class="icono" href="<?= BASE_URL ?>/mis_pedidos.php" title="<?= e($u['nombre']) ?>"><i class="bi bi-person-check"></i><small>Mis pedidos</small></a>
          <a class="icono" href="<?= BASE_URL ?>/favoritos.php"><i class="bi bi-heart"></i><small>Favoritos</small></a>
        <?php else: ?>
          <a class="icono" href="<?= BASE_URL ?>/vendedor/index.php"><i class="bi bi-shop"></i><small>Ventas</small></a>
          <?php if (es_rol(ROL_ADMIN)): ?>
            <a class="icono" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-speedometer2"></i><small>Panel</small></a>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($u === null || es_rol(ROL_CLIENTE)): ?>
          <a class="icono" href="<?= BASE_URL ?>/carrito.php">
            <i class="bi bi-bag"></i><small>Carrito</small>
            <?php if ($items_carrito > 0): ?><span class="burbuja"><?= $items_carrito ?></span><?php endif; ?>
          </a>
        <?php endif; ?>

        <?php if ($u): ?>
          <a class="icono" href="<?= BASE_URL ?>/logout.php" title="Cerrar sesión"><i class="bi bi-box-arrow-right"></i><small>Salir</small></a>
        <?php endif; ?>
      </nav>
    </div>
  </div>

  <!-- Menú de categorías -->
  <div class="menu-cats">
    <div class="container">
      <ul>
        <li><a href="<?= BASE_URL ?>/index.php">Inicio</a></li>
        <li><a href="<?= BASE_URL ?>/catalogo.php" class="<?= str_ends_with($_SERVER['SCRIPT_NAME'], '/catalogo.php') && !$cat_activa ? 'activo' : '' ?>">Todo</a></li>
        <?php foreach ($menu_categorias as $mc): ?>
          <li><a href="<?= BASE_URL ?>/catalogo.php?cat=<?= $mc['id_categoria'] ?>" class="<?= $cat_activa === (int) $mc['id_categoria'] ? 'activo' : '' ?>"><?= e($mc['nombre']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</header>

<main class="container py-4">
<?php mostrar_flash(); ?>
