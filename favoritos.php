<?php
// favoritos.php — Lista de favoritos de la clienta (HU6)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/tarjeta.php';
requiere_rol([ROL_CLIENTE]);

$stmt = $pdo->prepare(
    'SELECT p.id_producto, p.nombre, p.precio_venta, p.imagen, c.nombre AS categoria, s.stock
     FROM favorito f
     JOIN producto p         ON p.id_producto  = f.id_producto
     JOIN categoria c        ON c.id_categoria = p.id_categoria
     JOIN v_stock_producto s ON s.id_producto  = p.id_producto
     WHERE f.id_usuario = ?
     ORDER BY p.nombre'
);
$stmt->execute([usuario_actual()['id_usuario']]);
$favoritos = $stmt->fetchAll();
$ids = array_map('intval', array_column($favoritos, 'id_producto'));

$titulo  = 'Mis favoritos';
$scripts = ['favoritos.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="titulo-seccion mt-3"><h2>Mis favoritos</h2><p>Los productos que guardaste con <i class="bi bi-heart-fill text-danger"></i></p></div>
<?php if (!$favoritos): ?>
  <div class="text-center py-4">
    <i class="bi bi-heart fs-1" style="color:var(--rosa)"></i>
    <p class="mt-2">Aún no tienes favoritos. Toca el corazón en un producto para guardarlo.</p>
    <a href="catalogo.php" class="btn btn-glowup">Ir al catálogo</a>
  </div>
<?php endif; ?>
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
  <?php foreach ($favoritos as $p): ?>
    <div class="col" data-tarjeta-fav><?= tarjeta_producto($p, $ids) ?></div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
