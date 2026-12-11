<?php
// admin/categorias.php — Alta, cambio de nombre y baja de categorías
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requiere_rol([ROL_ADMIN]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $accion = $_POST['accion'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $id     = (int) ($_POST['id_categoria'] ?? 0);
    try {
        if ($accion === 'crear' && $nombre !== '') {
            $pdo->prepare('INSERT INTO categoria (nombre) VALUES (?)')->execute([$nombre]);
            flash('success', 'Categoría creada.');
        } elseif ($accion === 'renombrar' && $nombre !== '') {
            $pdo->prepare('UPDATE categoria SET nombre = ? WHERE id_categoria = ?')->execute([$nombre, $id]);
            flash('success', 'Categoría actualizada.');
        } elseif ($accion === 'eliminar') {
            $pdo->prepare('DELETE FROM categoria WHERE id_categoria = ?')->execute([$id]);
            flash('success', 'Categoría eliminada.');
        }
    } catch (PDOException $ex) {
        flash('danger', $ex->getCode() === '23000'
            ? 'No se pudo: el nombre ya existe o la categoría tiene productos/servicios.'
            : 'Error al guardar la categoría.');
    }
    redirigir('categorias.php');
}

$categorias = $pdo->query(
    'SELECT c.id_categoria, c.nombre,
            (SELECT COUNT(*) FROM producto p WHERE p.id_categoria = c.id_categoria) AS productos
     FROM categoria c ORDER BY c.nombre'
)->fetchAll();

$titulo = 'Categorías';
require __DIR__ . '/../includes/header.php';
?>
<h2>Categorías</h2>
<form method="post" class="d-flex gap-2 mb-3" style="max-width:420px">
  <?= csrf_field() ?>
  <input type="hidden" name="accion" value="crear">
  <input class="form-control" name="nombre" placeholder="Nueva categoría" required>
  <button class="btn btn-glowup">Agregar</button>
</form>

<table class="table table-sm bg-white align-middle" style="max-width:720px">
  <thead><tr><th>Nombre</th><th class="text-end">Productos</th><th></th></tr></thead>
  <?php foreach ($categorias as $c): ?>
    <tr>
      <td>
        <form method="post" class="d-flex gap-1">
          <?= csrf_field() ?>
          <input type="hidden" name="accion" value="renombrar">
          <input type="hidden" name="id_categoria" value="<?= $c['id_categoria'] ?>">
          <input class="form-control form-control-sm" name="nombre" value="<?= e($c['nombre']) ?>">
          <button class="btn btn-sm btn-outline-secondary">Guardar</button>
        </form>
      </td>
      <td class="text-end"><?= (int) $c['productos'] ?></td>
      <td>
        <form method="post" onsubmit="return confirm('¿Eliminar la categoría?')">
          <?= csrf_field() ?>
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id_categoria" value="<?= $c['id_categoria'] ?>">
          <button class="btn btn-sm btn-outline-danger" <?= $c['productos'] ? 'disabled title="Tiene productos"' : '' ?>>Eliminar</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>