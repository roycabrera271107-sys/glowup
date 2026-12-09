<?php
// includes/pedidos.php — Consultas reutilizables de pedidos (Persona 3)

/** Encabezado + renglones de un pedido, o null si no existe. */
function obtener_pedido(PDO $pdo, int $id_pedido): ?array
{
    $stmt = $pdo->prepare(
        'SELECT pe.id_pedido, pe.fecha, pe.anticipo, pe.id_estado, pe.id_usuario,
                e.nombre AS estado, u.nombre AS clienta, u.telefono, u.correo,
                t.total, (t.total - pe.anticipo) AS saldo,
                v.id_venta
         FROM pedido pe
         JOIN estadopedido e ON e.id_estado = pe.id_estado
         JOIN usuario u ON u.id_usuario = pe.id_usuario
         JOIN v_total_pedido t ON t.id_pedido = pe.id_pedido
         LEFT JOIN venta v ON v.id_pedido = pe.id_pedido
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
