<?php
// carrito.php — Ver carrito, cambiar cantidades y confirmar pedido (HU3)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/stock.php';

$carrito = $_SESSION['carrito'] ?? ['p' => [], 's' => []];
$renglones = [];
$total = 0;

// Precios SIEMPRE desde la base de datos, nunca desde el navegador
if ($carrito['p']) {
    $ids = array_map('intval', array_keys($carrito['p']));
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT p.id_producto AS id, p.nombre, p.precio_venta AS precio, s.stock
                           FROM producto p JOIN v_stock_producto s ON s.id_producto = p.id_producto
                           WHERE p.id_producto IN ($marcas)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $r) {
        $r['tipo'] = 'p';
        $r['cantidad'] = $carrito['p'][$r['id']];
        $renglones[] = $r;
    }
}
if ($carrito['s']) {
    $ids = array_map('intval', array_keys($carrito['s']));
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id_servicio AS id, nombre, precio, NULL AS stock FROM servicio WHERE id_servicio IN ($marcas)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $r) {
        $r['tipo'] = 's';
        $r['cantidad'] = $carrito['s'][$r['id']];
        $renglones[] = $r;
    }
}
foreach ($renglones as &$r) {
    $r['importe'] = $r['precio'] * $r['cantidad'];
    $total += $r['importe'];
}
unset($r);

$titulo = 'Carrito';
require __DIR__ . '/includes/header.php';
?>
<h2>Mi carrito</h2>

<?php if (!$renglones): ?>
  <p>Tu carrito está vacío. <a href="catalogo.php">Ir al catálogo</a></p>
<?php else: ?>
  <table class="table bg-white align-middle">
    <thead><tr><th>Artículo</th><th>Precio</th><th style="width:160px">Cantidad</th><th class="text-end">Importe</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($renglones as $r): ?>
      <tr>
        <td><?= e($r['nombre']) ?> <?= $r['tipo'] === 's' ? '<span class="badge bg-secondary">Servicio</span>' : '' ?></td>
        <td><?= dinero($r['precio']) ?></td>
        <td>
          <form method="post" action="carrito_accion.php" class="d-flex gap-1">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="actualizar">
            <input type="hidden" name="tipo" value="<?= $r['tipo'] ?>">
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <input type="number" name="cantidad" value="<?= (int) $r['cantidad'] ?>" min="0"
                   <?= $r['tipo'] === 'p' ? 'max="' . (int) $r['stock'] . '"' : '' ?> class="form-control form-control-sm">
            <button class="btn btn-sm btn-outline-secondary" title="Actualizar"><i class="bi bi-arrow-repeat"></i></button>
          </form>
        </td>
        <td class="text-end"><?= dinero($r['importe']) ?></td>
        <td>
          <form method="post" action="carrito_accion.php">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="quitar">
            <input type="hidden" name="tipo" value="<?= $r['tipo'] ?>">
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-sm btn-outline-danger" title="Quitar"><i class="bi bi-trash"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end fs-5"><?= dinero($total) ?></th><th></th></tr></tfoot>
  </table>

  <div class="card p-3" style="max-width:480px">
    <h5>Confirmar pedido</h5>
    <p class="small text-muted mb-2">Las entregas son en el local. Puedes dejar un anticipo por transferencia; el resto se paga al recoger (efectivo o transferencia).</p>
    <?php if (!usuario_actual()): ?>
      <a class="btn btn-glowup" href="login.php">Inicia sesión para confirmar</a>
    <?php else: ?>
      <form method="post" action="checkout.php">
        <?= csrf_field() ?>
        <label class="form-label">Anticipo (opcional)</label>
        <input type="number" name="anticipo" class="form-control mb-2" min="0" max="<?= e($total) ?>" step="0.01" value="0">
        <button class="btn btn-glowup w-100">Confirmar pedido por <?= dinero($total) ?></button>
      </form>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
