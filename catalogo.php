<?php
// catalogo.php — HU2: catálogo con búsqueda, filtros, orden, paginación y «Agotado»
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/tarjeta.php';

// 1) Leer filtros de la URL (GET) con valores seguros
$q      = trim($_GET['q'] ?? '');
$cat    = (int) ($_GET['cat'] ?? 0);
$min    = ($_GET['min'] ?? '') === '' ? null : max(0, (float) $_GET['min']);
$max    = ($_GET['max'] ?? '') === '' ? null : max(0, (float) $_GET['max']);
$pagina = max(1, (int) ($_GET['pagina'] ?? 1));

// Orden: solo valores de esta lista blanca llegan al SQL
$ordenes = [
    'nombre'      => ['Nombre A-Z',          'p.nombre'],
    'precio_asc'  => ['Precio: menor a mayor', 'p.precio_venta ASC, p.nombre'],
    'precio_desc' => ['Precio: mayor a menor', 'p.precio_venta DESC, p.nombre'],
    'nuevos'      => ['Más nuevos',          'p.id_producto DESC'],
];
$orden = isset($ordenes[$_GET['orden'] ?? '']) ? $_GET['orden'] : 'nombre';

// 2) WHERE dinámico: solo se agregan los filtros que vienen llenos
$where  = [];
$params = [];
if ($q !== '')     { $where[] = 'p.nombre LIKE ?';     $params[] = '%' . $q . '%'; }
if ($cat > 0)      { $where[] = 'p.id_categoria = ?';  $params[] = $cat; }
if ($min !== null) { $where[] = 'p.precio_venta >= ?'; $params[] = $min; }
if ($max !== null) { $where[] = 'p.precio_venta <= ?'; $params[] = $max; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// 3) Total para la paginación (la tienda maneja más de 1000 productos)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM producto p $sqlWhere");
$stmt->execute($params);
$total   = (int) $stmt->fetchColumn();
$paginas = max(1, (int) ceil($total / POR_PAGINA));
$pagina  = min($pagina, $paginas);
$offset  = ($pagina - 1) * POR_PAGINA;

// 4) Productos de la página actual con su stock (vista v_stock_producto)
$sql = "SELECT p.id_producto, p.nombre, p.precio_venta, p.imagen, c.nombre AS categoria, s.stock
        FROM producto p
        JOIN categoria c        ON c.id_categoria = p.id_categoria
        JOIN v_stock_producto s ON s.id_producto  = p.id_producto
        $sqlWhere
        ORDER BY {$ordenes[$orden][1]}
        LIMIT " . POR_PAGINA . " OFFSET $offset";   // enteros calculados aquí, no vienen del usuario
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

$categorias = $pdo->query('SELECT id_categoria, nombre FROM categoria ORDER BY nombre')->fetchAll();
$servicios  = $pdo->query('SELECT id_servicio, nombre, descripcion, precio, duracion FROM servicio ORDER BY nombre')->fetchAll();
$favoritos  = ids_favoritos($pdo);

/** URL que conserva los filtros actuales cambiando solo algunos. */
function url_con(array $cambios): string
{
    $params = array_filter(array_merge($_GET, $cambios), fn($v) => $v !== '' && $v !== null && $v !== 0);
    return '?' . http_build_query($params);
}

$nombre_cat = '';
foreach ($categorias as $c) {
    if ((int) $c['id_categoria'] === $cat) $nombre_cat = $c['nombre'];
}

$puede_comprar = usuario_actual() === null || es_rol(ROL_CLIENTE);
$titulo  = $nombre_cat ?: 'Catálogo';
$scripts = ['favoritos.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="titulo-seccion mt-3 mb-4">
  <h2><?= e($nombre_cat ?: ($q !== '' ? 'Resultados para «' . $q . '»' : 'Catálogo')) ?></h2>
  <p><?= $total ?> producto<?= $total === 1 ? '' : 's' ?></p>
</div>

<!-- Categorías como chips -->
<div class="chips justify-content-center mb-3">
  <a class="chip <?= $cat === 0 ? 'activo' : '' ?>" href="<?= e(url_con(['cat' => null, 'pagina' => null])) ?>">Todo</a>
  <?php foreach ($categorias as $c): ?>
    <a class="chip <?= $cat === (int) $c['id_categoria'] ? 'activo' : '' ?>" href="<?= e(url_con(['cat' => $c['id_categoria'], 'pagina' => null])) ?>"><?= e($c['nombre']) ?></a>
  <?php endforeach; ?>
</div>

<!-- Precio y orden -->
<form class="filtros row g-2 align-items-end mb-4" method="get">
  <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
  <?php if ($cat > 0): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
  <div class="col-6 col-md-3"><label class="form-label small mb-1">Precio mínimo</label>
    <input type="number" step="0.01" min="0" class="form-control" name="min" value="<?= e($min) ?>" placeholder="$0"></div>
  <div class="col-6 col-md-3"><label class="form-label small mb-1">Precio máximo</label>
    <input type="number" step="0.01" min="0" class="form-control" name="max" value="<?= e($max) ?>" placeholder="$999"></div>
  <div class="col-8 col-md-4"><label class="form-label small mb-1">Ordenar por</label>
    <select name="orden" class="form-select">
      <?php foreach ($ordenes as $clave => [$etiqueta]): ?>
        <option value="<?= $clave ?>" <?= $orden === $clave ? 'selected' : '' ?>><?= $etiqueta ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="col-4 col-md-2 d-grid"><button class="btn btn-glowup">Aplicar</button></div>
</form>

<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
  <?php foreach ($productos as $p): ?>
    <div class="col"><?= tarjeta_producto($p, $favoritos) ?></div>
  <?php endforeach; ?>
</div>
<?php if (!$productos): ?>
  <div class="text-center py-5">
    <i class="bi bi-search fs-1 text-muted"></i>
    <p class="mt-2">No encontramos productos con esos filtros.</p>
    <a class="btn btn-contorno" href="catalogo.php">Ver todo</a>
  </div>
<?php endif; ?>

<?php if ($paginas > 1): ?>
<nav class="mt-5"><ul class="pagination justify-content-center">
  <?php for ($i = 1; $i <= $paginas; $i++): ?>
    <li class="page-item <?= $i === $pagina ? 'active' : '' ?>"><a class="page-link" href="<?= e(url_con(['pagina' => $i])) ?>"><?= $i ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<?php if ($servicios && $cat === 0 && $q === ''): ?>
<div class="titulo-seccion"><h2>Servicios</h2></div>
<div class="row g-3">
  <?php foreach ($servicios as $s): ?>
  <div class="col-md-4">
    <div class="tarjeta p-3">
      <span class="cat"><i class="bi bi-clock me-1"></i><?= (int) $s['duracion'] ?> min</span>
      <span class="nombre"><?= e($s['nombre']) ?></span>
      <p class="small text-muted mb-2"><?= e($s['descripcion']) ?></p>
      <div class="precio"><?= dinero($s['precio']) ?></div>
      <?php if ($puede_comprar): ?>
      <form method="post" action="carrito_accion.php">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="agregar"><input type="hidden" name="tipo" value="s">
        <input type="hidden" name="id" value="<?= $s['id_servicio'] ?>"><input type="hidden" name="cantidad" value="1">
        <button class="btn-contorno w-100">Agregar servicio</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
