<?php
// vendedor/index.php — Panel del vendedor: accesos rápidos, pedidos por cobrar y stock
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pedidos.php';
requiere_rol([ROL_ADMIN, ROL_VENDEDOR]);

cancelar_pedidos_vencidos($pdo);   // libera el stock de pedidos olvidados antes de listarlos

// Pedidos activos (sin cobrar y no cancelados)
$pendientes = $pdo->query(
    'SELECT pe.id_pedido, pe.fecha, u.nombre AS clienta, e.nombre AS estado, t.total - pe.anticipo AS saldo
     FROM pedido pe
     JOIN usuario u        ON u.id_usuario = pe.id_usuario
     JOIN estadopedido e   ON e.id_estado  = pe.id_estado
     JOIN v_total_pedido t ON t.id_pedido  = pe.id_pedido
     LEFT JOIN venta v     ON v.id_pedido  = pe.id_pedido
     WHERE v.id_venta IS NULL AND pe.id_estado IN (' . EDO_PENDIENTE . ',' . EDO_ENVIADO . ')
     ORDER BY pe.fecha'
)->fetchAll();

// Consulta rápida de stock
$q = trim($_GET['q'] ?? '');
$stock = [];
if ($q !== '') {
    $stmt = $pdo->prepare('SELECT nombre, stock FROM v_stock_producto WHERE nombre LIKE ? ORDER BY nombre LIMIT 30');
    $stmt->execute(['%' . $q . '%']);
    $stock = $stmt->fetchAll();
}

$titulo = 'Panel de ventas';
require __DIR__ . '/../includes/header.php';
?>
<h2>Panel de ventas</h2>
<div class="d-flex gap-2 mb-4">
  <a class="btn btn-glowup" href="venta_nueva.php"><i class="bi bi-cart-plus"></i> Nueva venta</a>
  <a class="btn btn-outline-secondary" href="ventas.php">Ventas del día</a>
  <a class="btn btn-outline-secondary" href="../admin/pedidos.php">Todos los pedidos</a>
</div>
<div class="row g-4">
  <div class="col-lg-7">
    <h5>Pedidos por cobrar</h5>
    <table class="table table-sm bg-white">
      <thead><tr><th>Folio</th><th>Clienta</th><th>Estado</th><th class="text-end">Saldo</th><th></th></tr></thead>
      <?php foreach ($pendientes as $p): ?>
        <tr>
          <td><?= folio((int) $p['id_pedido']) ?></td><td><?= e($p['clienta']) ?></td><td><?= e($p['estado']) ?></td>
          <td class="text-end"><?= dinero($p['saldo']) ?></td>
          <td><a class="btn btn-sm btn-glowup" href="cobrar_pedido.php?id=<?= $p['id_pedido'] ?>">Cobrar</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pendientes): ?><tr><td colspan="5">No hay pedidos por cobrar.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="col-lg-5">
    <h5>Consultar stock</h5>
    <form class="d-flex gap-2 mb-2"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Nombre del producto"><button class="btn btn-glowup">Ver</button></form>
    <ul class="list-group">
      <?php foreach ($stock as $s): ?>
        <li class="list-group-item d-flex justify-content-between"><?= e($s['nombre']) ?>
          <span class="badge <?= $s['stock'] == 0 ? 'bg-secondary' : ($s['stock'] <= STOCK_MINIMO ? 'bg-warning text-dark' : 'bg-success') ?>"><?= (int) $s['stock'] ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
