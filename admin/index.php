<?php
// admin/index.php — Tablero de la administradora: indicadores y alerta de stock (HU4)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pedidos.php';
requiere_rol([ROL_ADMIN]);

cancelar_pedidos_vencidos($pdo);   // libera el stock de pedidos olvidados antes de contar

$hoy = $pdo->query('SELECT COUNT(*) AS n, COALESCE(SUM(t.total), 0) AS total
                    FROM venta v JOIN v_total_venta t ON t.id_venta = v.id_venta
                    WHERE DATE(v.fecha) = CURDATE()')->fetch();
$pendientes = (int) $pdo->query('SELECT COUNT(*) FROM pedido WHERE id_estado = ' . EDO_PENDIENTE)->fetchColumn();
$productos  = (int) $pdo->query('SELECT COUNT(*) FROM producto')->fetchColumn();

$stmt = $pdo->prepare('SELECT id_producto, nombre, stock FROM v_stock_producto WHERE stock <= ? ORDER BY stock, nombre');
$stmt->execute([STOCK_MINIMO]);
$bajos = $stmt->fetchAll();

$titulo = 'Administración';
require __DIR__ . '/../includes/header.php';
?>
<h2>Administración</h2>
<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="card p-3"><small>Ventas de hoy</small><span class="fs-4 fw-bold"><?= dinero($hoy['total']) ?></span><small><?= (int) $hoy['n'] ?> venta(s)</small></div></div>
  <div class="col-md-3"><div class="card p-3"><small>Pedidos pendientes</small><span class="fs-4 fw-bold"><?= $pendientes ?></span></div></div>
  <div class="col-md-3"><div class="card p-3"><small>Productos</small><span class="fs-4 fw-bold"><?= $productos ?></span></div></div>
  <div class="col-md-3"><div class="card p-3"><small>Con stock bajo</small><span class="fs-4 fw-bold text-danger"><?= count($bajos) ?></span></div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
  <a class="btn btn-glowup" href="productos.php">Productos</a>
  <a class="btn btn-glowup" href="inventario.php">Inventario</a>
  <a class="btn btn-glowup" href="categorias.php">Categorías</a>
  <a class="btn btn-glowup" href="servicios.php">Servicios</a>
  <a class="btn btn-glowup" href="pedidos.php">Pedidos</a>
  <a class="btn btn-glowup" href="../vendedor/ventas.php">Ventas</a>
  <a class="btn btn-glowup" href="reportes.php">Reportes</a>
  <a class="btn btn-glowup" href="usuarios.php">Usuarios</a>
</div>

<?php if ($bajos): ?>
<div class="alert alert-warning">
  <h5 class="alert-heading"><i class="bi bi-exclamation-triangle"></i> Stock bajo (≤ <?= STOCK_MINIMO ?> piezas)</h5>
  <ul class="mb-0">
    <?php foreach ($bajos as $b): ?>
      <li><?= e($b['nombre']) ?>: <strong><?= (int) $b['stock'] === 0 ? 'AGOTADO' : (int) $b['stock'] . ' pzas' ?></strong>
        · <a href="inventario.php?id_producto=<?= $b['id_producto'] ?>">Registrar entrada</a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
