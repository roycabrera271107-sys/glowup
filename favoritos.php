<?php
// favoritos.php — Lista de favoritos de la clienta (HU6)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requiere_rol([ROL_CLIENTE]);

$stmt = $pdo->prepare(
    'SELECT p.id_producto, p.nombre, p.precio_venta, p.imagen, s.stock
     FROM favorito f
     JOIN producto p ON p.id_producto = f.id_producto
     JOIN v_stock_producto s ON s.id_producto = p.id_producto
     WHERE f.id_usuario = ?
     ORDER BY p.nombre'
);
$stmt->execute([usuario_actual()['id_usuario']]);
$favoritos = $stmt->fetchAll();

$titulo  = 'Mis favoritos';
$scripts = ['favoritos.js'];
require __DIR__ . '/includes/header.php';
?>
<h2>Mis favoritos</h2>
<?php if (!$favoritos): ?>
  <p>Aún no tienes favoritos. Toca el corazón en un producto para guardarlo.</p>
<?php endif; ?>

<div class="row row-cols-2 row-cols-md-4 g-3">
  <?php foreach ($favoritos as $p):
      $img = $p['imagen'] ? BASE_URL . '/' . $p['imagen'] : BASE_URL . '/assets/img/sin-imagen.png'; ?>
    <div class="col" data-tarjeta-fav>
      <div class="card card-producto h-100">
        <img src="<?= e($img) ?>" class="card-img-top" alt="<?= e($p['nombre']) ?>">
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <a href="producto.php?id=<?= (int) $p['id_producto'] ?>"><?= e($p['nombre']) ?></a>
            <button class="btn-fav" data-producto="<?= (int) $p['id_producto'] ?>" data-url="<?= e(BASE_URL) ?>/api/favorito.php"><i class="bi bi-heart-fill"></i></button>
          </div>
          <strong><?= dinero($p['precio_venta']) ?></strong>
          <?php if ((int) $p['stock'] === 0): ?><span class="badge badge-agotado">Agotado</span><?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
