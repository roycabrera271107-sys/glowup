<?php
// admin/inventario.php — HU4: entradas de mercancía (lotes) y ajuste de stock
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requiere_rol([ROL_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'entrada') {                       // nuevo lote
        $id_producto = (int) ($_POST['id_producto'] ?? 0);
        $stock       = $_POST['stock'] ?? '';
        $compra      = $_POST['precio_compra'] ?? '';
        $fecha       = ($_POST['fecha_ingreso'] ?? '') ?: date('Y-m-d');
        $f           = DateTime::createFromFormat('!Y-m-d', $fecha);

        $existe = $pdo->prepare('SELECT 1 FROM producto WHERE id_producto = ?');
        $existe->execute([$id_producto]);

        if (!$existe->fetchColumn()) {
            flash('danger', 'Producto no encontrado.');
        } elseif (!ctype_digit((string) $stock) || (int) $stock <= 0 || !is_numeric($compra) || $compra < 0) {
            flash('danger', 'Piezas debe ser un entero mayor a 0 y el precio de compra un número no negativo.');
        } elseif (!$f || $f->format('Y-m-d') !== $fecha || $fecha > date('Y-m-d')) {
            flash('danger', 'La fecha de ingreso no es válida (no puede ser futura).');
        } else {
            $pdo->prepare('INSERT INTO inventario (id_producto, precio_compra, stock, fecha_ingreso) VALUES (?, ?, ?, ?)')
                ->execute([$id_producto, $compra, (int) $stock, $fecha]);
            flash('success', 'Entrada registrada.');
        }
        redirigir('inventario.php?id_producto=' . $id_producto);
    }

    if ($accion === 'ajuste') {                        // corrección de conteo físico
        $id_inventario = (int) ($_POST['id_inventario'] ?? 0);
        $id_producto   = (int) ($_POST['id_producto'] ?? 0);
        $stock         = $_POST['stock'] ?? '';

        // El lote debe ser del producto que se está viendo (evita ajustar otro lote por error o a propósito)
        $lote = $pdo->prepare('SELECT 1 FROM inventario WHERE id_inventario = ? AND id_producto = ?');
        $lote->execute([$id_inventario, $id_producto]);

        if (!$lote->fetchColumn()) {
            flash('danger', 'Ese lote no pertenece a este producto.');
        } elseif (!ctype_digit((string) $stock)) {
            flash('danger', 'El stock debe ser un entero mayor o igual a 0.');
        } else {
            $pdo->prepare('UPDATE inventario SET stock = ? WHERE id_inventario = ? AND id_producto = ?')
                ->execute([(int) $stock, $id_inventario, $id_producto]);
            flash('success', 'Lote ajustado.');
        }
        redirigir('inventario.php?id_producto=' . $id_producto);
    }
}

$id_producto = (int) ($_GET['id_producto'] ?? 0);
$productos = $pdo->query('SELECT id_producto, nombre FROM producto ORDER BY nombre')->fetchAll();
$lotes = [];
$stock_total = 0;
if ($id_producto) {
    $stmt = $pdo->prepare('SELECT id_inventario, precio_compra, stock, fecha_ingreso FROM inventario WHERE id_producto = ? ORDER BY fecha_ingreso DESC, id_inventario DESC');
    $stmt->execute([$id_producto]);
    $lotes = $stmt->fetchAll();
    $stock_total = array_sum(array_column($lotes, 'stock'));
}

$titulo = 'Inventario';
require __DIR__ . '/../includes/header.php';
?>
<h2>Inventario por lotes</h2>
<form class="d-flex gap-2 mb-3" method="get" style="max-width:520px">
  <select name="id_producto" class="form-select" onchange="this.form.submit()">
    <option value="0">Elige un producto…</option>
    <?php foreach ($productos as $pr): ?><option value="<?= $pr['id_producto'] ?>" <?= $id_producto === (int) $pr['id_producto'] ? 'selected' : '' ?>><?= e($pr['nombre']) ?></option><?php endforeach; ?>
  </select>
</form>

<?php if ($id_producto): ?>
<p>Stock total: <strong class="<?= $stock_total <= STOCK_MINIMO ? 'text-danger' : '' ?>"><?= $stock_total ?> pzas</strong>
  <?= $stock_total <= STOCK_MINIMO ? '<span class="badge bg-warning text-dark">Stock bajo</span>' : '' ?></p>
<div class="row g-4">
  <div class="col-lg-7">
    <table class="table table-sm bg-white align-middle">
      <thead><tr><th>Lote</th><th>Fecha ingreso</th><th class="text-end">Precio compra</th><th style="width:180px">Stock</th></tr></thead>
      <?php foreach ($lotes as $l): ?>
        <tr>
          <td>#<?= (int) $l['id_inventario'] ?></td>
          <td><?= e(date('d/m/Y', strtotime($l['fecha_ingreso']))) ?></td>
          <td class="text-end"><?= dinero($l['precio_compra']) ?></td>
          <td>
            <form method="post" class="d-flex gap-1">
              <?= csrf_field() ?><input type="hidden" name="accion" value="ajuste">
              <input type="hidden" name="id_inventario" value="<?= $l['id_inventario'] ?>"><input type="hidden" name="id_producto" value="<?= $id_producto ?>">
              <input type="number" min="0" name="stock" value="<?= (int) $l['stock'] ?>" class="form-control form-control-sm">
              <button class="btn btn-sm btn-outline-secondary">Ajustar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="col-lg-5">
    <form method="post" class="card p-3">
      <h5>Registrar entrada</h5>
      <?= csrf_field() ?><input type="hidden" name="accion" value="entrada"><input type="hidden" name="id_producto" value="<?= $id_producto ?>">
      <label class="form-label">Piezas</label><input type="number" min="1" name="stock" class="form-control mb-2" required>
      <label class="form-label">Precio de compra por pieza</label><input type="number" step="0.01" min="0" name="precio_compra" class="form-control mb-2" required>
      <label class="form-label">Fecha de ingreso</label><input type="date" name="fecha_ingreso" class="form-control mb-3" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
      <button class="btn btn-glowup">Guardar entrada</button>
    </form>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
