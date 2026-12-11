<?php
// carrito_accion.php — Agregar, actualizar, quitar o vaciar el carrito (HU3)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/stock.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('carrito.php');
}

csrf_check();

if (usuario_actual() && !es_rol(ROL_CLIENTE)) {
    flash('warning', 'El carrito es solo para clientas. El personal registra ventas en «Ventas».');
    redirigir('index.php');
}

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = ['p' => [], 's' => []];
}
$_SESSION['carrito']['p'] = is_array($_SESSION['carrito']['p'] ?? null)
    ? $_SESSION['carrito']['p']
    : [];
$_SESSION['carrito']['s'] = is_array($_SESSION['carrito']['s'] ?? null)
    ? $_SESSION['carrito']['s']
    : [];

$accion = $_POST['accion'] ?? '';
if (!is_string($accion)) {
    flash('danger', 'Acción no válida.');
    redirigir('carrito.php');
}

if ($accion === 'vaciar') {
    $_SESSION['carrito'] = ['p' => [], 's' => []];
    flash('info', 'Carrito vacío.');
    redirigir('carrito.php');
}

$tipo = $_POST['tipo'] ?? 'p';
if (!is_string($tipo) || !in_array($tipo, ['p', 's'], true)) {
    flash('danger', 'Tipo de artículo no válido.');
    redirigir('carrito.php');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$cantidad = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    flash('danger', 'Artículo no válido.');
    redirigir('carrito.php');
}

$carrito = &$_SESSION['carrito'][$tipo];

// Quitar artículo o usar cantidad 0 para quitarlo.
if ($accion === 'quitar' || ($accion === 'actualizar' && ($cantidad === false || $cantidad <= 0))) {
    unset($carrito[$id]);
    flash('info', 'Artículo quitado del carrito.');
    redirigir('carrito.php');
}

if (!in_array($accion, ['agregar', 'actualizar'], true) || $cantidad === false || $cantidad <= 0) {
    flash('danger', 'Acción o cantidad no válida.');
    redirigir('carrito.php');
}

$nueva = $accion === 'agregar'
    ? (int) ($carrito[$id] ?? 0) + $cantidad
    : $cantidad;

$stockLimitado = false;

if ($tipo === 'p') {
    $stmt = $pdo->prepare('SELECT nombre FROM producto WHERE id_producto = ?');
    $stmt->execute([$id]);
    $nombre = $stmt->fetchColumn();

    if ($nombre === false) {
        flash('danger', 'Producto no encontrado.');
        redirigir('catalogo.php');
    }

    $disponible = stock_disponible($pdo, (int) $id);

    if ($nueva > $disponible) {
        $stockLimitado = true;

        if ($disponible <= 0) {
            unset($carrito[$id]);
            flash('warning', 'No hay stock disponible de «' . $nombre . '».');
            redirigir('carrito.php');
        }

        $nueva = $disponible;
        flash('warning', 'Solo hay ' . $disponible . ' pieza(s) de «' . $nombre . '».');
    }
} else {
    $stmt = $pdo->prepare('SELECT 1 FROM servicio WHERE id_servicio = ?');
    $stmt->execute([$id]);

    if (!$stmt->fetchColumn()) {
        flash('danger', 'Servicio no encontrado.');
        redirigir('catalogo.php');
    }
}

$carrito[$id] = $nueva;

if ($accion === 'agregar' && !$stockLimitado) {
    flash('success', 'Agregado al carrito.');
} elseif ($accion === 'actualizar' && !$stockLimitado) {
    flash('success', 'Cantidad actualizada.');
}

redirigir('carrito.php');
