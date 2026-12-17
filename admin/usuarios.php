<?php
// admin/usuarios.php — Gestión de usuarios y roles (solo Administrador)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requiere_rol([ROL_ADMIN]);

$roles = $pdo->query('SELECT id_rol, nombre FROM rol ORDER BY id_rol')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $pass = $_POST['contrasena'] ?? '';
        $id_rol = (int) ($_POST['id_rol'] ?? 0);

        if (
            $nombre === ''
            || !filter_var($correo, FILTER_VALIDATE_EMAIL)
            || strlen($pass) < 8
            || !in_array($id_rol, array_column($roles, 'id_rol'))
        ) {
            flash('danger', 'Datos inválidos: revisa nombre, correo, contraseña (mín. 8) y rol.');
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO usuario (nombre, correo, contrasena_hash, id_rol) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$nombre, $correo, password_hash($pass, PASSWORD_DEFAULT), $id_rol]);
                flash('success', 'Usuario creado.');
            } catch (PDOException $ex) {
                flash('danger', 'Ese correo ya está registrado.');
            }
        }
    }

    if ($accion === 'rol') {
        $id_usuario = (int) ($_POST['id_usuario'] ?? 0);
        $id_rol = (int) ($_POST['id_rol'] ?? 0);

        if ($id_usuario === usuario_actual()['id_usuario']) {
            flash('warning', 'No puedes cambiar tu propio rol.');
        } elseif (!in_array($id_rol, array_map('intval', array_column($roles, 'id_rol')), true)) {
            flash('danger', 'Rol inválido.');
        } else {
            $pdo->prepare('UPDATE usuario SET id_rol = ? WHERE id_usuario = ?')
                ->execute([$id_rol, $id_usuario]);
            flash('success', 'Rol actualizado.');
        }
    }

    redirigir('usuarios.php');
}

$usuarios = $pdo->query(
    'SELECT u.id_usuario, u.nombre, u.correo, u.telefono, u.id_rol, r.nombre AS rol
     FROM usuario u
     JOIN rol r ON r.id_rol = u.id_rol
     ORDER BY u.id_rol, u.nombre'
)->fetchAll();

$titulo = 'Usuarios';
require __DIR__ . '/../includes/header.php';
?>
<h2>Usuarios y roles</h2>
<div class="row g-4">
  <div class="col-lg-8">
    <table class="table table-sm bg-white align-middle">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Correo</th>
          <th>Teléfono</th>
          <th>Rol</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $us): ?>
          <tr>
            <td><?= e($us['nombre']) ?></td>
            <td><?= e($us['correo']) ?></td>
            <td><?= e($us['telefono']) ?></td>
            <td>
              <form method="post" class="d-flex gap-1">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="rol">
                <input type="hidden" name="id_usuario" value="<?= (int) $us['id_usuario'] ?>">
                <select name="id_rol" class="form-select form-select-sm">
                  <?php foreach ($roles as $r): ?>
                    <option value="<?= (int) $r['id_rol'] ?>" <?= (int) $r['id_rol'] === (int) $us['id_rol'] ? 'selected' : '' ?>>
                      <?= e($r['nombre']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline-secondary">Guardar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="col-lg-4">
    <div class="card p-3">
      <h5>Nuevo usuario</h5>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="crear">
        <input class="form-control mb-2" name="nombre" placeholder="Nombre" required>
        <input type="email" class="form-control mb-2" name="correo" placeholder="Correo" required>
        <input type="password" class="form-control mb-2" name="contrasena" placeholder="Contraseña (mín. 8)" required>
        <select name="id_rol" class="form-select mb-2">
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id_rol'] ?>"><?= e($r['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-glowup w-100">Crear</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>