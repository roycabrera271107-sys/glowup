<?php
// carrito_accion.php — Agregar / cambiar / quitar artículos del carrito (HU3)
// Carrito en sesión:  $_SESSION['carrito'] = ['p' => [id_producto => cant], 's' => [id_servicio => cant]]
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pedidos.php';   // incluye stock.php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('carrito.php');
}
csrf_check();

if (usuario_actual() && !es_rol(ROL_CLIENTE)) {
    flash('warning', 'El carrito es solo para clientas. El personal registra ventas en «Ventas».');
    redirigir('index.php');
}

$accion   = $_POST['accion'] ?? '';
$tipo     = ($_POST['tipo'] ?? 'p') === 's' ? 's' : 'p';
$id       = (int) ($_POST['id'] ?? 0);
$cantidad = (int) ($_POST['cantidad'] ?? 1);
$_SESSION['carrito'] ??= ['p' => [], 's' => []];
$carrito  = &$_SESSION['carrito'][$tipo];

if ($accion === 'quitar' || ($accion === 'actualizar' && $cantidad <= 0)) {
    unset($carrito[$id]);
    flash('info', 'Artículo quitado del carrito.');
    redirigir('carrito.php');
}

if ($accion === 'vaciar') {
    $_SESSION['carrito'] = ['p' => [], 's' => []];
    redirigir('carrito.php');
}

if (in_array($accion, ['agregar', 'actualizar'], true) && $id > 0 && $cantidad > 0) {
    $nueva = $accion === 'agregar' ? ($carrito[$id] ?? 0) + $cantidad : $cantidad;

    if ($tipo === 'p') {
        cancelar_pedidos_vencidos($pdo);   // si un pedido olvidado apartaba piezas, se liberan antes de revisar stock
        $stmt = $pdo->prepare('SELECT nombre FROM producto WHERE id_producto = ?');
        $stmt->execute([$id]);
        $nombre = $stmt->fetchColumn();
        if (!$nombre) {
            flash('danger', 'Producto no encontrado.');
            redirigir('catalogo.php');
        }
        $disponible = stock_disponible($pdo, $id);
        if ($nueva > $disponible) {                      // CP06
            flash('warning', "Solo hay $disponible pieza(s) de «$nombre».");
            $nueva = $disponible;
        }
        if ($nueva <= 0) {
            unset($carrito[$id]);
            redirigir('carrito.php');
        }
    } else {
        $stmt = $pdo->prepare('SELECT 1 FROM servicio WHERE id_servicio = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            flash('danger', 'Servicio no encontrado.');
            redirigir('catalogo.php');
        }
    }

    $carrito[$id] = $nueva;
    if ($accion === 'agregar') {
        flash('success', 'Agregado al carrito.');
    }
}
redirigir('carrito.php');
