<?php
// admin/exportar.php — Descarga el reporte como CSV que Excel abre directamente (HU7)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/reportes.php';
requiere_rol([ROL_ADMIN]);

[$desde, $hasta, $agrupar] = filtros_reporte();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="reporte_glowup_' . $desde . '_' . $hasta . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");                 // BOM: Excel respeta acentos y ñ
fputcsv($out, ['Reporte de ventas GlowUp', "Del $desde al $hasta"]);
fputcsv($out, []);
fputcsv($out, ['Periodo (' . $agrupar . ')', 'Inicio', 'Número de ventas', 'Total']);
foreach (ventas_por_periodo($pdo, $desde, $hasta, $agrupar) as $p) {
    fputcsv($out, [$p['periodo'], $p['inicio'], $p['num_ventas'], $p['total']]);
}
fputcsv($out, []);
fputcsv($out, ['Producto', 'Piezas vendidas', 'Importe']);
foreach (mas_vendidos($pdo, $desde, $hasta, 50) as $t) {
    fputcsv($out, [$t['nombre'], $t['piezas'], $t['importe']]);
}
fputcsv($out, []);
fputcsv($out, ['Estado del pedido', 'Pedidos']);
foreach (pedidos_por_estado($pdo, $desde, $hasta) as $p) {
    fputcsv($out, [$p['estado'], $p['pedidos']]);
}
fclose($out);
