<?php
// includes/stock.php — Manejo de stock por LOTES (tabla inventario).
// Stock real de un producto = SUM(stock) de todos sus lotes.
// Las funciones que modifican stock DEBEN llamarse dentro de una transacción.

function stock_disponible(PDO $pdo, int $id_producto): int
{
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(stock), 0) FROM inventario WHERE id_producto = ?');
    $stmt->execute([$id_producto]);
    return (int) $stmt->fetchColumn();
}

/**
 * Descuenta unidades empezando por el lote más antiguo (PEPS / FIFO).
 * Lanza RuntimeException si no alcanza el stock.
 */
function descontar_stock(PDO $pdo, int $id_producto, int $cantidad): void
{
    // FOR UPDATE bloquea los lotes hasta el COMMIT: dos compras simultáneas no venden lo mismo
    $stmt = $pdo->prepare(
        'SELECT id_inventario, stock FROM inventario
         WHERE id_producto = ? AND stock > 0
         ORDER BY fecha_ingreso, id_inventario
         FOR UPDATE'
    );
    $stmt->execute([$id_producto]);
    $lotes = $stmt->fetchAll();

    if (array_sum(array_column($lotes, 'stock')) < $cantidad) {
        throw new RuntimeException('Stock insuficiente para el producto #' . $id_producto);
    }

    $upd = $pdo->prepare('UPDATE inventario SET stock = stock - ? WHERE id_inventario = ?');
    foreach ($lotes as $lote) {
        if ($cantidad <= 0) {
            break;
        }
        $tomar = min($cantidad, (int) $lote['stock']);
        $upd->execute([$tomar, $lote['id_inventario']]);
        $cantidad -= $tomar;
    }
}

/** Regresa unidades (p. ej. al cancelar un pedido) al lote más reciente. */
function devolver_stock(PDO $pdo, int $id_producto, int $cantidad): void
{
    $stmt = $pdo->prepare(
        'SELECT id_inventario FROM inventario WHERE id_producto = ?
         ORDER BY fecha_ingreso DESC, id_inventario DESC LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([$id_producto]);
    $id_inventario = $stmt->fetchColumn();

    if ($id_inventario) {
        $pdo->prepare('UPDATE inventario SET stock = stock + ? WHERE id_inventario = ?')
            ->execute([$cantidad, $id_inventario]);
    } else {
        $pdo->prepare('INSERT INTO inventario (id_producto, precio_compra, stock, fecha_ingreso) VALUES (?, 0, ?, CURDATE())')
            ->execute([$id_producto, $cantidad]);
    }
}
