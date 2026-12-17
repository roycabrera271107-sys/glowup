<?php
// includes/reportes.php — Consultas de reportes (HU7). Las usan reportes.php y exportar.php.

/** Ventas agrupadas por semana o por mes entre dos fechas. */
function ventas_por_periodo(PDO $pdo, string $desde, string $hasta, string $agrupar): array
{
    // YEARWEEK(fecha, 1) = año+semana con lunes como primer día
    $grupo = $agrupar === 'mes' ? "DATE_FORMAT(v.fecha, '%Y-%m')" : 'YEARWEEK(v.fecha, 1)';
    $stmt = $pdo->prepare(
        "SELECT $grupo AS periodo,
                MIN(DATE(v.fecha)) AS inicio,
                COUNT(*)           AS num_ventas,
                SUM(t.total)       AS total
         FROM venta v
         JOIN v_total_venta t ON t.id_venta = v.id_venta
         WHERE DATE(v.fecha) BETWEEN ? AND ?
         GROUP BY $grupo
         ORDER BY periodo"
    );
    $stmt->execute([$desde, $hasta]);
    return $stmt->fetchAll();
}

/** Productos más vendidos (por piezas) en el periodo. */
function mas_vendidos(PDO $pdo, string $desde, string $hasta, int $limite = 10): array
{
    $stmt = $pdo->prepare(
        'SELECT p.nombre, SUM(d.cantidad) AS piezas, SUM(d.cantidad * d.precio_unitario) AS importe
         FROM detalleventaproducto d
         JOIN venta v    ON v.id_venta    = d.id_venta
         JOIN producto p ON p.id_producto = d.id_producto
         WHERE DATE(v.fecha) BETWEEN ? AND ?
         GROUP BY p.id_producto, p.nombre
         ORDER BY piezas DESC
         LIMIT ' . (int) $limite
    );
    $stmt->execute([$desde, $hasta]);
    return $stmt->fetchAll();
}

/** Número de pedidos del periodo por estado. */
function pedidos_por_estado(PDO $pdo, string $desde, string $hasta): array
{
    $stmt = $pdo->prepare(
        'SELECT e.nombre AS estado, COUNT(pe.id_pedido) AS pedidos
         FROM estadopedido e
         LEFT JOIN pedido pe ON pe.id_estado = e.id_estado AND DATE(pe.fecha) BETWEEN ? AND ?
         GROUP BY e.id_estado, e.nombre
         ORDER BY e.id_estado'
    );
    $stmt->execute([$desde, $hasta]);
    return $stmt->fetchAll();
}

/** Ganancia bruta estimada: venta − costo promedio de compra del producto. */
function ganancia_estimada(PDO $pdo, string $desde, string $hasta): float
{
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(d.cantidad * (d.precio_unitario - c.costo)), 0)
         FROM detalleventaproducto d
         JOIN venta v ON v.id_venta = d.id_venta
         JOIN (SELECT id_producto, AVG(precio_compra) AS costo FROM inventario GROUP BY id_producto) c
              ON c.id_producto = d.id_producto
         WHERE DATE(v.fecha) BETWEEN ? AND ?'
    );
    $stmt->execute([$desde, $hasta]);
    return (float) $stmt->fetchColumn();
}

/** Lee y valida el rango de fechas y la agrupación desde $_GET. */
function filtros_reporte(): array
{
    $valida = fn($f) => (bool) DateTime::createFromFormat('Y-m-d', (string) $f);
    $desde = $valida($_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-01');
    $hasta = $valida($_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
    $agrupar = ($_GET['agrupar'] ?? 'semana') === 'mes' ? 'mes' : 'semana';
    return [$desde, $hasta, $agrupar];
}
