<?php
// admin/servicios.php — CRUD sencillo de servicios (tabla servicio)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requiere_rol([ROL_ADMIN]);

$categorias = $pdo->query('SELECT id_categoria, nombre FROM categoria ORDER BY nombre')->fetchAll();
$ids_cat    = array_map('intval', array_column($categorias, 'id_categoria'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $accion = $_POST['accion'] ?? '';
    $id     = (int) ($_POST['id_servicio'] ?? 0);

    if ($accion === 'eliminar') {
        try {
            $pdo->prepare('DELETE FROM servicio WHERE id_servicio = ?')->execute([$id]);
            flash('success', 'Servicio eliminado.');
        } catch (PDOException $ex) {
            flash('danger', 'No se puede eliminar: el servicio ya está en pedidos o ventas.');
        }
    } else {
        $nombre   = trim($_POST['nombre'] ?? '');
        $desc     = trim($_POST['descripcion'] ?? '');
        $precio   = $_POST['precio'] ?? '';
        $duracion = $_POST['duracion'] ?? '';
        $id_cat   = (int) ($_POST['id_categoria'] ?? 0);

        if ($nombre === '' || !is_numeric($precio) || $precio < 0
            || !ctype_digit((string) $duracion) || (int) $duracion <= 0
            || !in_array($id_cat, $ids_cat, true)) {
            flash('danger', 'Revisa los datos: precio ≥ 0, duración en minutos mayor a 0 y una categoría válida.');
        } elseif ($accion === 'crear') {
            $pdo->prepare('INSERT INTO servicio (nombre, descripcion, precio, duracion, id_categoria) VALUES (?, ?, ?, ?, ?)')
                ->execute([$nombre, $desc, $precio, (int) $duracion, $id_cat]);
            flash('success', 'Servicio creado.');
        } elseif ($accion === 'editar') {
            $pdo->prepare('UPDATE servicio SET nombre = ?, descripcion = ?, precio = ?, duracion = ?, id_categoria = ? WHERE id_servicio = ?')
                ->execute([$nombre, $desc, $precio, (int) $duracion, $id_cat, $id]);
            flash('success', 'Servicio actualizado.');
        }
    }
    redirigir('servicios.php');
}

$servicios = $pdo->query('SELECT s.*, c.nombre AS categoria FROM servicio s
                          JOIN categoria c ON c.id_categoria = s.id_categoria ORDER BY s.nombre')->fetchAll();
$editar = null;
foreach ($servicios as $s) {
    if ((int) $s['id_servicio'] === (int) ($_GET['editar'] ?? 0)) {
        $editar = $s;
    }
}

$titulo = 'Servicios';
require __DIR__ . '/../includes/header.php';
?>
<h2>Servicios</h2>
<div class="row g-4">
  <div class="col-lg-7">
    <table class="table table-sm bg-white align-middle">
      <thead><tr><th>Servicio</th><th>Categoría</th><th class="text-end">Precio</th><th class="text-end">Min.</th><th></th></tr></thead>
      <?php foreach ($servicios as $s): ?>
        <tr>
          <td><?= e($s['nombre']) ?></td>
          <td><?= e($s['categoria']) ?></td>
          <td class="text-end"><?= dinero($s['precio']) ?></td>
          <td class="text-end"><?= (int) $s['duracion'] ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-secondary" href="?editar=<?= $s['id_servicio'] ?>">Editar</a>
            <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar?')">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="id_servicio" value="<?= $s['id_servicio'] ?>">
              <button class="btn btn-sm btn-outline-danger">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$servicios): ?><tr><td colspan="5">No hay servicios registrados.</td></tr><?php endif; ?>
    </table>
  </div>

  <div class="col-lg-5">
    <form method="post" class="card p-3">
      <h5><?= $editar ? 'Editar servicio' : 'Nuevo servicio' ?></h5>
      <?= csrf_field() ?>
      <input type="hidden" name="accion" value="<?= $editar ? 'editar' : 'crear' ?>">
      <input type="hidden" name="id_servicio" value="<?= (int) ($editar['id_servicio'] ?? 0) ?>">
      <input class="form-control mb-2" name="nombre" placeholder="Nombre" value="<?= e($editar['nombre'] ?? '') ?>" required>
      <textarea class="form-control mb-2" name="descripcion" placeholder="Descripción"><?= e($editar['descripcion'] ?? '') ?></textarea>
      <div class="row g-2 mb-2">
        <div class="col"><input type="number" step="0.01" min="0" class="form-control" name="precio" placeholder="Precio" value="<?= e($editar['precio'] ?? '') ?>" required></div>
        <div class="col"><input type="number" min="1" class="form-control" name="duracion" placeholder="Minutos" value="<?= e($editar['duracion'] ?? '') ?>" required></div>
      </div>
      <select class="form-select mb-3" name="id_categoria" required>
        <?php foreach ($categorias as $c): ?>
          <option value="<?= $c['id_categoria'] ?>" <?= (int) ($editar['id_categoria'] ?? 0) === (int) $c['id_categoria'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="d-flex gap-2">
        <button class="btn btn-glowup">Guardar</button>
        <?php if ($editar): ?><a href="servicios.php" class="btn btn-outline-secondary">Cancelar</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>