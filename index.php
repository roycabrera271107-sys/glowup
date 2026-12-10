<?php
// index.php — Página de inicio: portada, categorías y productos nuevos
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$categorias = $pdo->query('SELECT id_categoria, nombre FROM categoria ORDER BY nombre')->fetchAll();
$nuevos = $pdo->query(
    'SELECT p.id_producto, p.nombre, p.precio_venta, p.imagen, s.stock
     FROM producto p JOIN v_stock_producto s ON s.id_producto = p.id_producto
     ORDER BY p.id_producto DESC LIMIT 4'
)->fetchAll();

$titulo = 'Inicio';
require __DIR__ . '/includes/header.php';
?>
<section class="p-5 mb-4 rounded text-center" style="background:#E5A0B5;color:#fff">
  <h1 class="text-white fw-bold">Blush · Maquillaje y accesorios</h1>
  <p class="lead">Conoce todo nuestro catálogo las 24 horas y aparta tus productos en línea.</p>
  <a href="catalogo.php" class="btn btn-light btn-lg">Ver catálogo</a>
</section>

<h3>Categorías</h3>
<div class="d-flex flex-wrap gap-2 mb-4">
  <?php foreach ($categorias as $c): ?>
    <a class="btn btn-outline-secondary" href="catalogo.php?cat=<?= (int) $c['id_categoria'] ?>"><?= e($c['nombre']) ?></a>
  <?php endforeach; ?>
</div>

<h3>Lo más nuevo</h3>
<div class="row row-cols-2 row-cols-md-4 g-3">
  <?php foreach ($nuevos as $p):
      $img = $p['imagen'] ? BASE_URL . '/' . $p['imagen'] : BASE_URL . '/assets/img/sin-imagen.png'; ?>
    <div class="col">
      <a class="card card-producto h-100 text-decoration-none text-dark" href="producto.php?id=<?= (int) $p['id_producto'] ?>">
        <img src="<?= e($img) ?>" class="card-img-top" alt="<?= e($p['nombre']) ?>">
        <div class="card-body">
          <h6><?= e($p['nombre']) ?></h6>
          <strong><?= dinero($p['precio_venta']) ?></strong>
          <?php if ((int) $p['stock'] === 0): ?><span class="badge badge-agotado ms-1">Agotado</span><?php endif; ?>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
