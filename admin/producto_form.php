<?php
// admin/producto_form.php — Crear / editar producto con imagen y lote inicial (HU4, CP10)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requiere_rol([ROL_ADMIN]);

$id     = (int) ($_GET['id'] ?? 0);
$editar = $id > 0;
$p = ['nombre' => '', 'descripcion' => '', 'precio_venta' => '', 'id_categoria' => 0, 'imagen' => null];

if ($editar) {
    $stmt = $pdo->prepare('SELECT * FROM producto WHERE id_producto = ?');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) {
        redirigir('productos.php');
    }
}

$categorias = $pdo->query('SELECT id_categoria, nombre FROM categoria ORDER BY nombre')->fetchAll();
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p['nombre']       = trim($_POST['nombre'] ?? '');
    $p['descripcion']  = trim($_POST['descripcion'] ?? '');
    $p['precio_venta'] = $_POST['precio_venta'] ?? '';
    $p['id_categoria'] = (int) ($_POST['id_categoria'] ?? 0);
    $stock_ini  = $_POST['stock_inicial'] ?? '';
    $compra_ini = $_POST['precio_compra'] ?? '';

    // --- Validaciones: números no negativos (CP10) ---
    $ids_cat = array_map('intval', array_column($categorias, 'id_categoria'));
    if ($p['nombre'] === '') {
        $errores[] = 'El nombre es obligatorio.';
    }
    if (!is_numeric($p['precio_venta']) || $p['precio_venta'] < 0) {
        $errores[] = 'El precio de venta debe ser un número mayor o igual a 0.';
    }
    if (!in_array($p['id_categoria'], $ids_cat, true)) {
        $errores[] = 'Elige una categoría.';
    }
    if (!$editar && $stock_ini !== '') {
        if (!ctype_digit((string) $stock_ini)) {
            $errores[] = 'El stock inicial debe ser un entero mayor o igual a 0.';
        }
        if (!is_numeric($compra_ini) || $compra_ini < 0) {
            $errores[] = 'El precio de compra debe ser mayor o igual a 0.';
        }
    }

    // --- Imagen opcional: JPG/PNG/WEBP de máx. 2 MB (se valida, pero se mueve al final) ---
    $nueva_imagen = null;
    if (!empty($_FILES['imagen']['name'])) {
        $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $tipo = $_FILES['imagen']['error'] === UPLOAD_ERR_OK
            ? (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['imagen']['tmp_name'])
            : '';
        if (!isset($permitidos[$tipo])) {
            $errores[] = 'La imagen debe ser JPG, PNG o WEBP.';
        } elseif ($_FILES['imagen']['size'] > 2 * 1024 * 1024) {
            $errores[] = 'La imagen no puede pesar más de 2 MB.';
        } else {
            $nueva_imagen = 'assets/img/productos/' . bin2hex(random_bytes(8)) . '.' . $permitidos[$tipo];
        }
    }

    // --- Guardar solo si no hay errores ---
    if (!$errores) {
        if ($nueva_imagen) {
            move_uploaded_file($_FILES['imagen']['tmp_name'], __DIR__ . '/../' . $nueva_imagen);
        }
        $imagen = $nueva_imagen ?? $p['imagen'];

        if ($editar) {
            $pdo->prepare('UPDATE producto SET nombre = ?, descripcion = ?, imagen = ?, precio_venta = ?, id_categoria = ? WHERE id_producto = ?')
                ->execute([$p['nombre'], $p['descripcion'], $imagen, $p['precio_venta'], $p['id_categoria'], $id]);
            flash('success', 'Producto actualizado.');
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO producto (nombre, descripcion, imagen, precio_venta, id_categoria) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$p['nombre'], $p['descripcion'], $imagen, $p['precio_venta'], $p['id_categoria']]);
                $nuevo_id = (int) $pdo->lastInsertId();
                if ($stock_ini !== '' && (int) $stock_ini > 0) {
                    $pdo->prepare('INSERT INTO inventario (id_producto, precio_compra, stock, fecha_ingreso) VALUES (?, ?, ?, CURDATE())')
                        ->execute([$nuevo_id, $compra_ini, (int) $stock_ini]);
                }
                $pdo->commit();
                flash('success', 'Producto creado.');
            } catch (PDOException $ex) {
                $pdo->rollBack();
                flash('danger', 'No se pudo guardar el producto.');
            }
        }
        redirigir('productos.php');
    }
}

$titulo = $editar ? 'Editar producto' : 'Nuevo producto';
require __DIR__ . '/../includes/header.php';
?>
<h2><?= e($titulo) ?></h2>
<?php foreach ($errores as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card p-4" style="max-width:720px">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label">Nombre</label>
    <input class="form-control" name="nombre" value="<?= e($p['nombre']) ?>" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Descripción</label>
    <textarea class="form-control" name="descripcion" rows="3"><?= e($p['descripcion']) ?></textarea>
  </div>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Precio de venta</label>
      <input type="number" step="0.01" class="form-control" name="precio_venta" value="<?= e($p['precio_venta']) ?>" required>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Categoría</label>
      <select class="form-select" name="id_categoria" required>
        <option value="">Elige…</option>
        <?php foreach ($categorias as $c): ?>
          <option value="<?= $c['id_categoria'] ?>" <?= (int) $p['id_categoria'] === (int) $c['id_categoria'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="mb-3">
    <label class="form-label">Imagen (JPG, PNG o WEBP, máx. 2 MB)</label>
    <input type="file" class="form-control" name="imagen" accept="image/jpeg,image/png,image/webp">
    <?php if ($p['imagen']): ?><img src="<?= e(BASE_URL . '/' . $p['imagen']) ?>" class="mt-2 rounded" style="height:80px" alt=""><?php endif; ?>
  </div>

  <?php if (!$editar): ?>
    <fieldset class="border rounded p-3 mb-3">
      <legend class="fs-6 w-auto px-2">Lote inicial (opcional)</legend>
      <div class="row">
        <div class="col-md-6"><label class="form-label">Piezas</label><input type="number" min="0" class="form-control" name="stock_inicial"></div>
        <div class="col-md-6"><label class="form-label">Precio de compra</label><input type="number" step="0.01" min="0" class="form-control" name="precio_compra"></div>
      </div>
    </fieldset>
  <?php endif; ?>

  <div class="d-flex gap-2">
    <button class="btn btn-glowup">Guardar</button>
    <a href="productos.php" class="btn btn-outline-secondary">Cancelar</a>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>