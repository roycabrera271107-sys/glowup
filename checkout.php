<?php
// checkout.php — Guarda el pedido en UNA transacción (HU3, CP07)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/stock.php';

requiere_rol([ROL_CLIENTE]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('carrito.php');
}
csrf_check();

$carrito = $_SESSION['carrito'] ?? ['p' => [], 's' => []];
if (!$carrito['p'] && !$carrito['s']) {
    flash('warning', 'Tu carrito está vacío.');
    redirigir('carrito.php');
}

try {
    $pdo->beginTransaction();

    // 1) Encabezado del pedido en estado «Pendiente».
    //    El anticipo empieza en 0: solo el personal lo registra cuando de verdad recibe el dinero.
    $stmt = $pdo->prepare('INSERT INTO pedido (id_usuario, fecha, anticipo, id_estado) VALUES (?, NOW(), 0, ?)');
    $stmt->execute([usuario_actual()['id_usuario'], EDO_PENDIENTE]);
    $id_pedido = (int) $pdo->lastInsertId();

    // 2) Renglones de productos: precio actual + descuento de stock por lotes
    $precio = $pdo->prepare('SELECT precio_venta FROM producto WHERE id_producto = ?');
    $insP   = $pdo->prepare('INSERT INTO detallepedidoproducto (id_pedido, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
    foreach ($carrito['p'] as $id_producto => $cantidad) {
        $precio->execute([$id_producto]);
        $pu = $precio->fetchColumn();
        if ($pu === false) {
            throw new RuntimeException('Un producto del carrito ya no existe.');
        }
        descontar_stock($pdo, (int) $id_producto, (int) $cantidad);   // lanza excepción si no alcanza
        $insP->execute([$id_pedido, $id_producto, $cantidad, $pu]);
    }

    // 3) Renglones de servicios (no manejan stock)
    $precioS = $pdo->prepare('SELECT precio FROM servicio WHERE id_servicio = ?');
    $insS    = $pdo->prepare('INSERT INTO detallepedidoservicio (id_pedido, id_servicio, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
    foreach ($carrito['s'] as $id_servicio => $cantidad) {
        $precioS->execute([$id_servicio]);
        $pu = $precioS->fetchColumn();
        if ($pu === false) {
            throw new RuntimeException('Un servicio del carrito ya no existe.');
        }
        $insS->execute([$id_pedido, $id_servicio, $cantidad, $pu]);
    }

    $pdo->commit();
    $_SESSION['carrito'] = ['p' => [], 's' => []];
    flash('success', 'Pedido ' . folio($id_pedido) . ' registrado. Te avisaremos cuando esté listo para recoger.');
    redirigir('mi_pedido.php?id=' . $id_pedido);

} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();      // si algo falla, NO se guarda nada y el stock queda igual
    }
    // PDOException también hereda de RuntimeException: sus mensajes técnicos NO se muestran
    if ($ex instanceof PDOException || !$ex instanceof RuntimeException) {
        error_log($ex->getMessage());
        flash('danger', 'No se pudo registrar el pedido. Intenta de nuevo.');
    } else {
        flash('danger', $ex->getMessage());   // p. ej. «Stock insuficiente…»
    }
    redirigir('carrito.php');
}
