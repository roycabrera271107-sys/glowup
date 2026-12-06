<?php
// registro.php — HU1: registro de clientas (rol 3)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$errores = [];
$datos = ['nombre' => '', 'correo' => '', 'telefono' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $datos['nombre'] = trim($_POST['nombre'] ?? '');
    $datos['correo'] = trim($_POST['correo'] ?? '');
    $datos['telefono'] = trim($_POST['telefono'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    // Validaciones (criterios de aceptación de HU1)
    if (mb_strlen($datos['nombre']) < 3) {
        $errores[] = 'Escribe tu nombre completo.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo no tiene un formato válido.';
    }
    if ($datos['telefono'] !== '' && !preg_match('/^\d{10}$/', $datos['telefono'])) {
        $errores[] = 'El teléfono debe tener 10 dígitos.';
    }
    if (strlen($contrasena) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }
    if ($contrasena !== $confirmar) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if (!$errores) {
        $stmt = $pdo->prepare('SELECT 1 FROM usuario WHERE correo = ?');
        $stmt->execute([$datos['correo']]);
        if ($stmt->fetch()) {
            $errores[] = 'Ese correo ya está registrado.'; // CP02
        }
    }

    if (!$errores) {
        $hash = password_hash($contrasena, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO usuario (nombre, correo, contrasena_hash, telefono, id_rol) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$datos['nombre'], $datos['correo'], $hash, $datos['telefono'] ?: null, ROL_CLIENTE]);

        iniciar_sesion([
            'id_usuario' => (int) $pdo->lastInsertId(),
            'nombre'     => $datos['nombre'],
            'id_rol'     => ROL_CLIENTE,
        ]);

        flash('success', '¡Cuenta creada! Ya puedes comprar.'); // CP01
        redirigir(BASE_URL . '/catalogo.php');
    }
}

$titulo = 'Registro';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm p-4">
            <h2 class="text-center mb-3">Crear cuenta</h2>
            <?php foreach ($errores as $err): ?>
                <div class="alert alert-danger py-2"><?= e($err) ?></div>
            <?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="nombre">Nombre completo</label>
                    <input class="form-control" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="correo">Correo electrónico</label>
                    <input type="email" class="form-control" id="correo" name="correo" value="<?= e($datos['correo']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="telefono">Teléfono (10 dígitos)</label>
                    <input class="form-control" id="telefono" name="telefono" value="<?= e($datos['telefono']) ?>" maxlength="10">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="contrasena">Contraseña</label>
                        <input type="password" class="form-control" id="contrasena" name="contrasena" minlength="8" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="confirmar">Confirmar contraseña</label>
                        <input type="password" class="form-control" id="confirmar" name="confirmar" minlength="8" required>
                    </div>
                </div>
                <button class="btn btn-glowup w-100">Registrarme</button>
            </form>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>