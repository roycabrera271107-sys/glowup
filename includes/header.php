<?php
// includes/header.php — Encabezado común. Antes de incluirlo define $titulo.
// Uso: $titulo = 'Catálogo'; require __DIR__ . '/includes/header.php';
require_once __DIR__ . '/auth.php';

$u = usuario_actual();
$items_carrito = array_sum($_SESSION['carrito']['p'] ?? []) + array_sum($_SESSION['carrito']['s'] ?? []);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'GlowUp') ?> | GlowUp</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/glowup.css" rel="stylesheet">
    <meta name="csrf" content="<?= csrf_token() ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-glowup">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php">GlowUp</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/catalogo.php">Catálogo</a></li>
                <?php if (es_rol(ROL_CLIENTE)): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/favoritos.php">Favoritos</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/mis_pedidos.php">Mis pedidos</a></li>
                <?php endif; ?>
                <?php if (es_rol(ROL_VENDEDOR) || es_rol(ROL_ADMIN)): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/vendedor/index.php">Ventas</a></li>
                <?php endif; ?>
                <?php if (es_rol(ROL_ADMIN)): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/index.php">Administración</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if ($u === null || es_rol(ROL_CLIENTE)): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/carrito.php">
                            <i class="bi bi-bag"></i> Carrito
                            <?php if ($items_carrito > 0): ?><span class="badge bg-light text-dark"><?= $items_carrito ?></span><?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($u): ?>
                    <li class="nav-item"><span class="nav-link">Hola, <?= e($u['nombre']) ?></span></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/logout.php">Cerrar sesión</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/login.php">Iniciar sesión</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/registro.php">Registrarme</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
<?php mostrar_flash(); ?>