<?php
// catalogo.php — HU2: catálogo con búsqueda, filtros, paginación y «Agotado»
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!defined('POR_PAGINA')) {
    define('POR_PAGINA', 12);
}

// 1) Leer filtros de la URL (GET) con valores seguros
$q      = trim($_GET['q'] ?? '');
$cat    = (int) ($_GET['cat'] ?? 0);
$min    = ($_GET['min'] ?? '') === '' ? null : max(0, (float) $_GET['min']);
$max    = ($_GET['max'] ?? '') === '' ? null : max(0, (float) $_GET['max']);
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

// 2) WHERE dinámico: solo se agregan los filtros que vienen llenos
$where  = [];
$params = [];
if ($q !== '')     { $where[] = 'p.nombre LIKE ?';        $params[] = '%' . $q . '%'; }
if ($cat > 0)      { $where[] = 'p.id_categoria = ?';     $params[] = $cat; }
if ($min !== null) { $where[] = 'p.precio_venta >= ?';    $params[] = $min; }
if ($max !== null) { $where[] = 'p.precio_venta <= ?';    $params[] = $max; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// 3) Total de resultados para la paginación
$stmt = $pdo->prepare("SELECT COUNT(*) FROM producto p $sqlWhere");
$stmt->execute($params);
$total   = (int) $stmt->fetchColumn();
$paginas = max(1, (int) ceil($total / POR_PAGINA));
$pagina  = min($pagina, $paginas);
$offset  = ($pagina - 1) * POR_PAGINA;

// 4) Productos de la página actual con su stock (vista v_stock_producto)
$sql = "SELECT p.id_producto, p.nombre, p.precio_venta, p.imagen, c.nombre AS categoria, s.stock
        FROM producto p
        JOIN categoria c ON c.id_categoria = p.id_categoria
        JOIN v_stock_producto s ON s.id_producto = p.id_producto
        $sqlWhere
        ORDER BY p.nombre
        LIMIT " . POR_PAGINA . " OFFSET $offset";   // ambos son enteros calculados aquí, no vienen del usuario
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

$categorias = $pdo->query('SELECT id_categoria, nombre FROM categoria ORDER BY nombre')->fetchAll();
$servicios  = $pdo->query('SELECT id_servicio, nombre, descripcion, precio, duracion FROM servicio ORDER BY nombre')->fetchAll();

/** Conserva los filtros al cambiar de página. */
function url_pagina(int $n): string
{
    return '?' . http_build_query(array_merge($_GET, ['pagina' => $n]));
}

$puede_comprar = usuario_actual() === null || es_rol(ROL_CLIENTE);

$titulo = 'Catálogo';
require __DIR__ . '/includes/header.php';
?>
<h2 class="mb-3">Catálogo</h2>

<form class="row g-2 mb-4 bg-white p-3 rounded border" method="get">
  <div class="col-md-4"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Buscar por nombre"></div>
  <div class="col-md-3">
    <select class="form-select" name="cat">
      <option value="0">Todas las categorías</option>
      <?php foreach ($categorias as $c): ?>
        <option value="<?= (int) $c['id_categoria'] ?>" <?= $cat === (int) $c['id_categoria'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><input type="number" step="0.01" min="0" class="form-control" name="min" value="<?= e((string) ($min ?? '')) ?>" placeholder="Precio mín."></div>
  <div class="col-md-2"><input type="number" step="0.01" min="0" class="form-control" name="max" value="<?= e((string) ($max ?? '')) ?>" placeholder="Precio máx."></div>
  <div class="col-md-1 d-grid"><button class="btn btn-glowup"><i class="bi bi-search"></i></button></div>
</form>

<p class="text-muted small"><?= $total ?> producto(s) encontrados</p>

<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
  <?php foreach ($productos as $p):
      $agotado = (int) $p['stock'] === 0;
      $img = $p['imagen'] ? BASE_URL . '/' . $p['imagen'] : BASE_URL . '/assets/img/sin-imagen.png'; ?>
    <div class="col">
      <div class="card card-producto h-100">
        <a href="producto.php?id=<?= (int) $p['id_producto'] ?>">
          <img src="<?= e($img) ?>" class="card-img-top" alt="<?= e($p['nombre']) ?>">
        </a>
        <div class="card-body d-flex flex-column">
          <small class="text-muted"><?= e($p['categoria']) ?></small>
          <h6 class="card-title"><a class="text-decoration-none text-dark" href="producto.php?id=<?= (int) $p['id_producto'] ?>"><?= e($p['nombre']) ?></a></h6>
          <p class="fw-bold mb-2"><?= dinero($p['precio_venta']) ?></p>
          <?php if ($agotado): ?>
            <span class="badge badge-agotado mt-auto">Agotado</span>
          <?php elseif ($puede_comprar): ?>
            <form method="post" action="carrito_accion.php" class="mt-auto">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="agregar">
              <input type="hidden" name="tipo" value="p">
              <input type="hidden" name="id" value="<?= (int) $p['id_producto'] ?>">
              <input type="hidden" name="cantidad" value="1">
              <button class="btn btn-sm btn-glowup w-100"><i class="bi bi-bag-plus"></i> Agregar</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$productos): ?><p>No hay productos con esos filtros.</p><?php endif; ?>
</div>

<?php if ($paginas > 1): ?>
  <nav class="mt-4"><ul class="pagination justify-content-center">
    <?php for ($i = 1; $i <= $paginas; $i++): ?>
      <li class="page-item <?= $i === $pagina ? 'active' : '' ?>"><a class="page-link" href="<?= e(url_pagina($i)) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
  </ul></nav>
<?php endif; ?>

<?php if ($servicios): ?>
  <h3 class="mt-5">Servicios</h3>
  <div class="row g-3">
    <?php foreach ($servicios as $s): ?>
      <div class="col-md-4">
        <div class="card h-100 p-3">
          <h6><?= e($s['nombre']) ?></h6>
          <p class="small text-muted mb-1"><?= e((string) $s['descripcion']) ?></p>
          <p class="mb-2"><?= dinero($s['precio']) ?> · <?= (int) $s['duracion'] ?> min</p>
          <?php if ($puede_comprar): ?>
            <form method="post" action="carrito_accion.php" class="mt-auto">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="agregar">
              <input type="hidden" name="tipo" value="s">
              <input type="hidden" name="id" value="<?= (int) $s['id_servicio'] ?>">
              <input type="hidden" name="cantidad" value="1">
              <button class="btn btn-sm btn-outline-secondary w-100">Agregar servicio</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
