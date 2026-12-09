<?php
// admin/pedido_detalle.php — Detalle de un pedido para el personal (HU5)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pedidos.php';
requiere_rol([ROL_ADMIN, ROL_VENDEDOR]);

$pedido = obtener_pedido($pdo, (int) ($_GET['id'] ?? 0));
if (!$pedido) {
    flash('warning', 'Pedido no encontrado.');
    redirigir('pedidos.php');
}

$titulo = 'Pedido ' . folio((int) $pedido['id_pedido']);
require __DIR__ . '/../includes/header.php';
?>
<h2>Pedido <?= folio((int) $pedido['id_pedido']) ?></h2>
<div class="row mb-3">
  <div class="col-md-6">
    <p class="mb-1"><strong>Clienta:</strong> <?= e($pedido['clienta']) ?></p>
    <p class="mb-1"><strong>Teléfono:</strong> <?= e($pedido['telefono']) ?> · <strong>Correo:</strong> <?= e($pedido['correo']) ?></p>
  </div>
  <div class="col-md-6">
    <p class="mb-1"><strong>Fecha:</strong> <?= e(date('d/m/Y H:i', strtotime($pedido['fecha']))) ?></p>
    <p class="mb-1"><strong>Estado:</strong> <?= e($pedido['estado']) ?>
      <?= $pedido['id_venta'] ? '· <span class="badge bg-success">Venta #' . (int) $pedido['id_venta'] . '</span>' : '' ?></p>
  </div>
</div>
<?= tabla_renglones($pedido) ?>
<a href="pedidos.php" class="btn btn-outline-secondary">Volver</a>
<?php require __DIR__ . '/../includes/footer.php'; ?>
