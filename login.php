<?php
// login.php — HU1: inicio de sesión
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (usuario_actual()) {
    redirigir(inicio_por_rol((int) usuario_actual()['id_rol']));
}

$error = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    $espera = segundos_bloqueo_login($correo);
    if ($espera > 0) {
        $error = 'Demasiados intentos fallidos. Intenta de nuevo en ' . (int) ceil($espera / 60) . ' minuto(s).';
    } else {
        $stmt = $pdo->prepare('SELECT id_usuario, nombre, contrasena_hash, id_rol FROM usuario WHERE correo = ?');
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($contrasena, $usuario['contrasena_hash'])) {
            limpiar_fallos_login($correo);
            iniciar_sesion($usuario);
            flash('success', 'Bienvenida, ' . $usuario['nombre']);
            redirigir(inicio_por_rol((int) $usuario['id_rol']));
        }

        registrar_fallo_login($correo);
        // Mensaje genérico: no revelamos si el correo existe (CP03)
        $error = 'Correo o contraseña incorrectos.';
    }
}

$titulo = 'Iniciar sesión';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm p-4">
            <h2 class="text-center mb-3">Iniciar sesión</h2>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="correo">Correo electrónico</label>
                    <input type="email" class="form-control" id="correo" name="correo" value="<?= e($correo) ?>" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contrasena">Contraseña</label>
                    <input type="password" class="form-control" id="contrasena" name="contrasena" required>
                </div>
                <button class="btn btn-glowup w-100">Entrar</button>
            </form>
            <p class="text-center mt-3 mb-0">¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>