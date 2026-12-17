<?php
// index.php — Página de inicio estilo tienda de belleza
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/tarjeta.php';

$sql_producto = 'SELECT p.id_producto, p.nombre, p.precio_venta, p.imagen, c.nombre AS categoria, s.stock
                 FROM producto p
                 JOIN categoria c        ON c.id_categoria = p.id_categoria
                 JOIN v_stock_producto s ON s.id_producto  = p.id_producto';

// Lo más nuevo (8)
$nuevos = $pdo->query("$sql_producto ORDER BY p.id_producto DESC LIMIT 8")->fetchAll();

// Más vendidos (4) según las ventas registradas
$mas_vendidos = $pdo->query(
    "$sql_producto
     JOIN (SELECT id_producto, SUM(cantidad) AS piezas FROM detalleventaproducto GROUP BY id_producto) v
          ON v.id_producto = p.id_producto
     ORDER BY v.piezas DESC LIMIT 4"
)->fetchAll();

// Fotos para el banner y el bloque editorial (productos con imagen)
$con_foto = $pdo->query('SELECT id_producto, nombre, imagen FROM producto WHERE imagen IS NOT NULL ORDER BY id_producto DESC LIMIT 4')->fetchAll();

// Categorías con la foto de uno de sus productos
$categorias = $pdo->query(
    'SELECT c.id_categoria, c.nombre,
            (SELECT p.imagen FROM producto p WHERE p.id_categoria = c.id_categoria AND p.imagen IS NOT NULL
             ORDER BY p.id_producto DESC LIMIT 1) AS imagen
     FROM categoria c ORDER BY c.nombre'
)->fetchAll();

/** Ícono de respaldo para una categoría sin foto. */
function icono_categoria(string $nombre): string
{
    $n = mb_strtolower($nombre);
    return match (true) {
        str_contains($n, 'labi')                           => 'bi-heart',
        str_contains($n, 'ojo')                            => 'bi-eye',
        str_contains($n, 'rostro')                         => 'bi-emoji-smile',
        str_contains($n, 'skin') || str_contains($n, 'piel') => 'bi-droplet',
        str_contains($n, 'bisu') || str_contains($n, 'joy') => 'bi-gem',
        str_contains($n, 'cabello')                        => 'bi-stars',
        str_contains($n, 'bolso') || str_contains($n, 'cartera') => 'bi-handbag',
        str_contains($n, 'servic')                         => 'bi-brush',
        default                                            => 'bi-bag-heart',
    };
}

$favoritos = ids_favoritos($pdo);
$titulo  = 'Inicio';
$scripts = ['favoritos.js'];
require __DIR__ . '/includes/header.php';
?>

<!-- Banner principal -->
<section class="hero">
  <div class="row align-items-center">
    <div class="col-lg-6 position-relative" style="z-index:1">
      <span class="etiqueta">Nueva temporada</span>
      <h1>Tu belleza, <em>a tu manera</em></h1>
      <p>Maquillaje, skincare y accesorios a precios accesibles. Aparta en línea y recoge en tienda.</p>
      <div class="d-flex gap-2 flex-wrap mt-4">
        <a href="catalogo.php" class="btn btn-glowup btn-lg">Comprar ahora</a>
        <?php if (!usuario_actual()): ?><a href="registro.php" class="btn btn-claro btn-lg">Crear cuenta</a><?php endif; ?>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="hero-fotos">
        <?php foreach (array_slice($con_foto, 0, 3) as $i => $f): ?>
          <a class="foto f<?= $i + 1 ?>" href="producto.php?id=<?= $f['id_producto'] ?>"><img src="<?= e(url_imagen($f['imagen'])) ?>" alt="<?= e($f['nombre']) ?>"></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- Beneficios -->
<section class="beneficios">
  <div class="beneficio"><i class="bi bi-bag-check"></i><div><strong>Aparta en línea</strong><span>Recibe tu folio al instante</span></div></div>
  <div class="beneficio"><i class="bi bi-shop"></i><div><strong>Recoge en tienda</strong><span>Tolcayuca, Hidalgo</span></div></div>
  <div class="beneficio"><i class="bi bi-cash-coin"></i><div><strong>Paga como prefieras</strong><span>Efectivo o transferencia</span></div></div>
  <div class="beneficio"><i class="bi bi-star"></i><div><strong>Opiniones reales</strong><span>Reseñas de nuestras clientas</span></div></div>
</section>

<!-- Categorías -->
<div class="titulo-seccion"><h2>Compra por categoría</h2></div>
<div class="cats-circulo">
  <?php foreach ($categorias as $c): ?>
    <a class="cat-circulo" href="catalogo.php?cat=<?= $c['id_categoria'] ?>">
      <div class="circulo">
        <?php if ($c['imagen']): ?><img src="<?= e(url_imagen($c['imagen'])) ?>" alt=""><?php else: ?><i class="bi <?= icono_categoria($c['nombre']) ?>"></i><?php endif; ?>
      </div>
      <span><?= e($c['nombre']) ?></span>
    </a>
  <?php endforeach; ?>
</div>

<!-- Lo más nuevo -->
<div class="titulo-seccion"><h2>Lo más nuevo</h2><p>Recién llegados a la tienda</p></div>
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
  <?php foreach ($nuevos as $i => $p): ?>
    <div class="col"><?= tarjeta_producto($p, $favoritos, $i < 4) ?></div>
  <?php endforeach; ?>
</div>
<div class="text-center mt-4"><a href="catalogo.php" class="btn btn-glowup">Ver todo el catálogo</a></div>

<!-- Bloque editorial -->
<?php $destacado = $con_foto[0] ?? null; ?>
<section class="editorial">
  <div class="imagen">
    <?php if ($destacado): ?><img src="<?= e(url_imagen($destacado['imagen'])) ?>" alt="<?= e($destacado['nombre']) ?>"><?php else: ?><i class="bi bi-stars"></i><?php endif; ?>
  </div>
  <div>
    <h3>Brilla todos los días</h3>
    <p>Encuentra tus favoritos de maquillaje, cuidado de la piel y accesorios en un solo lugar. Revisa el stock en tiempo real, guarda tus productos favoritos y aparta tu pedido sin salir de casa.</p>
    <?php if ($destacado): ?>
      <a href="producto.php?id=<?= $destacado['id_producto'] ?>" class="btn btn-glowup mt-2">Ver <?= e($destacado['nombre']) ?></a>
    <?php else: ?>
      <a href="catalogo.php" class="btn btn-glowup mt-2">Explorar</a>
    <?php endif; ?>
  </div>
</section>

<!-- Más vendidos -->
<?php if ($mas_vendidos): ?>
<div class="titulo-seccion"><h2>Los más vendidos</h2><p>Lo que más se llevan nuestras clientas</p></div>
<div class="row row-cols-2 row-cols-md-4 g-3 g-md-4">
  <?php foreach ($mas_vendidos as $p): ?>
    <div class="col"><?= tarjeta_producto($p, $favoritos) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
