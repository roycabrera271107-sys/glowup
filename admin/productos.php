<?php
// admin/productos.php — HU4: lista de productos con búsqueda, paginación y eliminar
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requiere_rol([ROL_ADMIN]);

// ----- Eliminar (POST) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    csrf_check();
    $id = (int) $_POST['id_producto'];
    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM inventario WHERE id_producto = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM producto WHERE id_producto = ?')->execute([$id]);
        $pdo->commit();
        flash('success', 'Producto eliminado.');
    } catch (PDOException $ex) {
        $pdo->rollBack();
        flash('danger', 'No se puede eliminar: el producto ya tiene pedidos o ventas. Déjalo sin stock para ocultarlo como «Agotado».');
    }
    redirigir('productos.php');
}

// ----- Búsqueda y paginación -----
$q      = trim($_GET['q'] ?? '');
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$por    = 20;
$where  = $q !== '' ? 'WHERE p.nombre LIKE ?' : '';
$params = $q !== '' ? ['%' . $q . '%'] : [];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM producto p $where");
$stmt->execute($params);
$paginas = max(1, (int) ceil($stmt->fetchColumn() / $por));
$pagina  = min($pagina, $paginas);
$offset  = ($pagina - 1) * $por;

$stmt = $pdo->prepare("SELECT p.id_producto, p.nombre, p.precio_venta, c.nombre AS categoria, s.stock
                       FROM producto p
                       JOIN categoria c ON c.id_categoria = p.id_categoria
                       JOIN v_stock_producto s ON s.id_producto = p.id_producto
                       $where ORDER BY p.nombre LIMIT $por OFFSET $offset");
$stmt->execute($params);
$productos = $stmt->fetchAll();

$titulo = 'Productos';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="mb-0">Productos</h2>
  <a href="producto_form.php" class="btn btn-glowup"><i class="bi bi-plus-lg"></i> Nuevo producto</a>
</div>

<form class="d-flex gap-2 mb-3" style="max-width:420px">
  <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre">
  <button class="btn btn-outline-secondary">Buscar</button>
</form>

<table class="table table-sm bg-white align-middle">
  <thead><tr><th>Nombre</th><th>Categoría</th><th class="text-end">Precio venta</th><th class="text-end">Stock</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($productos as $p): $bajo = $p['stock'] <= STOCK_MINIMO; ?>
    <tr class="<?= $bajo ? 'table-warning' : '' ?>">
      <td><?= e($p['nombre']) ?></td>
      <td><?= e($p['categoria']) ?></td>
      <td class="text-end"><?= dinero($p['precio_venta']) ?></td>
      <td class="text-end"><?= (int) $p['stock'] ?> <?= $bajo ? '<i class="bi bi-exclamation-triangle text-danger" title="Stock bajo"></i>' : '' ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="producto_form.php?id=<?= $p['id_producto'] ?>">Editar</a>
        <a class="btn btn-sm btn-outline-secondary" href="inventario.php?id_producto=<?= $p['id_producto'] ?>">Lotes</a>
        <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este producto?')">
          <?= csrf_field() ?>
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id_producto" value="<?= $p['id_producto'] ?>">
          <button class="btn btn-sm btn-outline-danger">Eliminar</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$productos): ?><tr><td colspan="5">No se encontraron productos.</td></tr><?php endif; ?>
  </tbody>
</table>

<?php if ($paginas > 1): ?>
  <ul class="pagination">
    <?php for ($i = 1; $i <= $paginas; $i++): ?>
      <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
        <a class="page-link" href="?<?= e(http_build_query(['q' => $q, 'pagina' => $i])) ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
  </ul>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>