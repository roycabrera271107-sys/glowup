<?php
// vendedor/ventas.php — Historial de ventas con filtro por fecha (HU5)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requiere_rol([ROL_ADMIN, ROL_VENDEDOR]);

$desde = $_GET['desde'] ?? date('Y-m-d');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

$stmt = $pdo->prepare(
    'SELECT v.id_venta, v.fecha, v.id_pedido, u.nombre AS vendedor, m.nombre AS metodo, t.total
     FROM venta v
     JOIN usuario u       ON u.id_usuario     = v.id_vendedor
     JOIN metodopago m    ON m.id_metodo_pago = v.id_metodo_pago
     JOIN v_total_venta t ON t.id_venta       = v.id_venta
     WHERE DATE(v.fecha) BETWEEN ? AND ?
     ORDER BY v.fecha DESC'
);
$stmt->execute([$desde, $hasta]);
$ventas = $stmt->fetchAll();
$suma = array_sum(array_column($ventas, 'total'));

$titulo = 'Ventas';
require __DIR__ . '/../includes/header.php';
?>
<h2>Ventas</h2>
<form class="row g-2 mb-3" method="get">
  <div class="col-auto"><input type="date" name="desde" class="form-control" value="<?= e($desde) ?>"></div>
  <div class="col-auto"><input type="date" name="hasta" class="form-control" value="<?= e($hasta) ?>"></div>
  <div class="col-auto"><button class="btn btn-glowup">Filtrar</button></div>
</form>
<table class="table table-sm bg-white">
  <thead><tr><th>#</th><th>Fecha</th><th>Origen</th><th>Vendedor(a)</th><th>Método</th><th class="text-end">Total</th></tr></thead>
  <tbody>
  <?php foreach ($ventas as $v): ?>
    <tr>
      <td><?= (int) $v['id_venta'] ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
      <td><?= $v['id_pedido'] ? 'Pedido ' . folio((int) $v['id_pedido']) : 'Venta en local' ?></td>
      <td><?= e($v['vendedor']) ?></td>
      <td><?= e($v['metodo']) ?></td>
      <td class="text-end"><?= dinero($v['total']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="5" class="text-end">Total del periodo</th><th class="text-end"><?= dinero($suma) ?></th></tr></tfoot>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
