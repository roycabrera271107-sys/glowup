<?php
// includes/pedidos.php — Consultas reutilizables de pedidos (Persona 3)
require_once __DIR__ . '/stock.php';

/** Encabezado + renglones de un pedido, o null si no existe. */
function obtener_pedido(PDO $pdo, int $id_pedido): ?array
{
    $stmt = $pdo->prepare(
        'SELECT pe.id_pedido, pe.fecha, pe.anticipo, pe.id_estado, pe.id_usuario,
                e.nombre AS estado, u.nombre AS clienta, u.telefono, u.correo,
                t.total, (t.total - pe.anticipo) AS saldo,
                v.id_venta
         FROM pedido pe
         JOIN estadopedido e   ON e.id_estado  = pe.id_estado
         JOIN usuario u        ON u.id_usuario = pe.id_usuario
         JOIN v_total_pedido t ON t.id_pedido  = pe.id_pedido
         LEFT JOIN venta v     ON v.id_pedido  = pe.id_pedido
         WHERE pe.id_pedido = ?'
    );
    $stmt->execute([$id_pedido]);
    $pedido = $stmt->fetch();
    if (!$pedido) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT d.id_producto, p.nombre, d.cantidad, d.precio_unitario, d.cantidad * d.precio_unitario AS importe
         FROM detallepedidoproducto d JOIN producto p ON p.id_producto = d.id_producto
         WHERE d.id_pedido = ?'
    );
    $stmt->execute([$id_pedido]);
    $pedido['productos'] = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT d.id_servicio, s.nombre, d.cantidad, d.precio_unitario, d.cantidad * d.precio_unitario AS importe
         FROM detallepedidoservicio d JOIN servicio s ON s.id_servicio = d.id_servicio
         WHERE d.id_pedido = ?'
    );
    $stmt->execute([$id_pedido]);
    $pedido['servicios'] = $stmt->fetchAll();

    return $pedido;
}

/** Tabla HTML con los renglones de un pedido (se usa en varias pantallas). */
function tabla_renglones(array $pedido): string
{
    $html = '<table class="table table-sm bg-white"><thead><tr><th>Artículo</th><th class="text-end">Cant.</th>'
          . '<th class="text-end">Precio</th><th class="text-end">Importe</th></tr></thead><tbody>';
    foreach (array_merge($pedido['productos'], $pedido['servicios']) as $r) {
        $html .= '<tr><td>' . e($r['nombre']) . '</td><td class="text-end">' . (int) $r['cantidad'] . '</td>'
               . '<td class="text-end">' . dinero($r['precio_unitario']) . '</td><td class="text-end">' . dinero($r['importe']) . '</td></tr>';
    }
    $html .= '</tbody><tfoot>'
           . '<tr><th colspan="3" class="text-end">Total</th><th class="text-end">' . dinero($pedido['total']) . '</th></tr>'
           . '<tr><td colspan="3" class="text-end">Anticipo</td><td class="text-end">' . dinero($pedido['anticipo']) . '</td></tr>'
           . '<tr><th colspan="3" class="text-end">Saldo</th><th class="text-end">' . dinero($pedido['saldo']) . '</th></tr>'
           . '</tfoot></table>';
    return $html;
}

/** Regresa al inventario las piezas de un pedido. Llamar DENTRO de una transacción. */
function regresar_stock_pedido(PDO $pdo, int $id_pedido): void
{
    $det = $pdo->prepare('SELECT id_producto, cantidad FROM detallepedidoproducto WHERE id_pedido = ?');
    $det->execute([$id_pedido]);
    foreach ($det->fetchAll() as $d) {
        devolver_stock($pdo, (int) $d['id_producto'], (int) $d['cantidad']);
    }
}

/**
 * Cancela los pedidos «Pendiente» sin anticipo ni venta que tienen más de HORAS_APARTADO horas
 * y regresa su stock. Así un pedido olvidado no deja productos «Agotado» para siempre.
 * Devuelve cuántos pedidos canceló.
 */
function cancelar_pedidos_vencidos(PDO $pdo): int
{
    $stmt = $pdo->prepare(
        'SELECT pe.id_pedido FROM pedido pe
         LEFT JOIN venta v ON v.id_pedido = pe.id_pedido
         WHERE pe.id_estado = ? AND pe.anticipo = 0 AND v.id_venta IS NULL
           AND pe.fecha < NOW() - INTERVAL ? HOUR'
    );
    $stmt->execute([EDO_PENDIENTE, HORAS_APARTADO]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $bloquear = $pdo->prepare(
        'SELECT pe.id_estado, pe.anticipo, v.id_venta FROM pedido pe
         LEFT JOIN venta v ON v.id_pedido = pe.id_pedido
         WHERE pe.id_pedido = ? FOR UPDATE'
    );
    $cancelados = 0;
    foreach ($ids as $id_pedido) {
        try {
            $pdo->beginTransaction();
            // Se vuelve a revisar con el pedido bloqueado: pudo cobrarse o recibir anticipo hace un instante
            $bloquear->execute([$id_pedido]);
            $p = $bloquear->fetch();
            if ($p && (int) $p['id_estado'] === EDO_PENDIENTE && (float) $p['anticipo'] == 0 && !$p['id_venta']) {
                regresar_stock_pedido($pdo, $id_pedido);
                $pdo->prepare('UPDATE pedido SET id_estado = ? WHERE id_pedido = ?')->execute([EDO_CANCELADO, $id_pedido]);
                $cancelados++;
            }
            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('cancelar_pedidos_vencidos #' . $id_pedido . ': ' . $ex->getMessage());
        }
    }
    return $cancelados;
}

/** ¿La clienta ya recogió (y pagó) este producto en algún pedido? Requisito para reseñarlo. */
function compro_producto(PDO $pdo, int $id_usuario, int $id_producto): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM venta v
         JOIN pedido pe               ON pe.id_pedido = v.id_pedido
         JOIN detalleventaproducto d  ON d.id_venta   = v.id_venta
         WHERE pe.id_usuario = ? AND d.id_producto = ?
         LIMIT 1'
    );
    $stmt->execute([$id_usuario, $id_producto]);
    return (bool) $stmt->fetchColumn();
}
