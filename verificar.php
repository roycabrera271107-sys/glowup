<?php
// verificar.php — Diagnóstico automático de la parte de la Persona 1.
// Ábrelo en http://localhost/glowup/verificar.php
// NO lo subas a GitHub ni lo dejes en la entrega (está en .gitignore).

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Solo disponible desde esta computadora.');
}

$resultados = [];   // [seccion, prueba, ok(true/false/null=aviso), detalle]
function r(string $sec, string $prueba, ?bool $ok, string $detalle = ''): void
{
    global $resultados;
    $resultados[] = [$sec, $prueba, $ok, $detalle];
}

// ------------------------------------------------------------------ 1. PHP
r('PHP', 'Versión 8.0 o superior', version_compare(PHP_VERSION, '8.0.0', '>='), 'Tienes ' . PHP_VERSION);
r('PHP', 'Extensión pdo_mysql', extension_loaded('pdo_mysql'));
r('PHP', 'Extensión fileinfo (subir imágenes)', extension_loaded('fileinfo'), 'Si falla: en php.ini quita el ; de extension=fileinfo y reinicia Apache');

// ------------------------------------------------------------------ 2. Archivos
$archivos = [
    'sql/glowup.sql', 'config/db.php', 'config/db.example.php', '.gitignore',
    'includes/funciones.php', 'includes/auth.php', 'includes/header.php', 'includes/footer.php',
    'assets/css/glowup.css', 'assets/img/sin-imagen.png', 'assets/img/productos/.gitkeep',
    'login.php', 'registro.php', 'logout.php', 'admin/usuarios.php',
];
foreach ($archivos as $a) {
    r('Archivos', $a, is_file(__DIR__ . '/' . $a), is_file(__DIR__ . '/' . $a) ? '' : 'No existe');
}
foreach (['admin', 'api', 'vendedor', 'assets/js'] as $c) {
    r('Archivos', "Carpeta $c/", is_dir(__DIR__ . '/' . $c));
}
$gi = is_file(__DIR__ . '/.gitignore') ? file_get_contents(__DIR__ . '/.gitignore') : '';
r('Archivos', '.gitignore excluye config/db.php', str_contains($gi, 'config/db.php'));
r('Archivos', 'Repositorio Git inicializado (.git)', is_dir(__DIR__ . '/.git'));

// Contenido clave (detecta copias de la guía vieja)
$login = @file_get_contents(__DIR__ . '/login.php') ?: '';
r('Archivos', 'login.php usa contrasena_hash (no la columna vieja)', str_contains($login, 'contrasena_hash'));
r('Archivos', 'login.php valida CSRF', str_contains($login, 'csrf_check'));

// ------------------------------------------------------------------ 3. Funciones
$ok_inc = is_file(__DIR__ . '/includes/auth.php');
if ($ok_inc) {
    require_once __DIR__ . '/includes/auth.php';
    r('Funciones', 'e() escapa HTML', e('<b>"x"</b>') === '&lt;b&gt;&quot;x&quot;&lt;/b&gt;');
    r('Funciones', 'dinero(1234.5) = $1,234.50', dinero(1234.5) === '$1,234.50');
    r('Funciones', 'folio(7) = GU-00007', folio(7) === 'GU-00007');
    r('Funciones', 'Token CSRF de 64 caracteres', strlen(csrf_token()) === 64);
    foreach (['requiere_rol', 'requiere_login', 'usuario_actual', 'iniciar_sesion', 'inicio_por_rol', 'es_rol'] as $f) {
        r('Funciones', "Existe $f()", function_exists($f));
    }
    $carpeta = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    r('Funciones', 'BASE_URL coincide con la carpeta real', BASE_URL === $carpeta, 'BASE_URL = ' . BASE_URL . ' · carpeta = ' . $carpeta);
    r('Funciones', 'Constantes de roles 1/2/3', ROL_ADMIN === 1 && ROL_VENDEDOR === 2 && ROL_CLIENTE === 3);
    r('Funciones', 'STOCK_MINIMO = 5', STOCK_MINIMO === 5);
}

// ------------------------------------------------------------------ 4. Base de datos
$pdo = null;
if (is_file(__DIR__ . '/config/db.php')) {
    try {
        require __DIR__ . '/config/db.php';   // crea $pdo (si falla, db.php termina con su mensaje)
    } catch (Throwable $ex) {
        r('Base de datos', 'Conexión', false, $ex->getMessage());
    }
}

if ($pdo instanceof PDO) {
    $q = fn(string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s; })();

    r('Base de datos', 'Conexión PDO', true);
    $bd = $q('SELECT DATABASE()')->fetchColumn();
    r('Base de datos', 'Base seleccionada = sistema_gestion', $bd === 'sistema_gestion', "Actual: $bd");
    r('Base de datos', 'Modo de errores = excepciones', $pdo->getAttribute(PDO::ATTR_ERRMODE) === PDO::ERRMODE_EXCEPTION);

    // Tablas y vistas
    $esperadas = ['rol', 'categoria', 'estadopedido', 'metodopago', 'usuario', 'producto', 'servicio', 'inventario',
                  'favorito', 'resena', 'pedido', 'detallepedidoproducto', 'detallepedidoservicio', 'venta',
                  'detalleventaproducto', 'detalleventaservicio'];
    $hay = $q("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchAll(PDO::FETCH_KEY_PAIR);
    $faltan = array_diff($esperadas, array_keys(array_filter($hay, fn($t) => $t === 'BASE TABLE')));
    r('Esquema', '16 tablas', !$faltan, $faltan ? 'Faltan: ' . implode(', ', $faltan) : '');
    $vistas = ['v_stock_producto', 'v_total_pedido', 'v_total_venta'];
    $faltanV = array_diff($vistas, array_keys(array_filter($hay, fn($t) => $t === 'VIEW')));
    r('Esquema', '3 vistas', !$faltanV, $faltanV ? 'Faltan: ' . implode(', ', $faltanV) : '');
    $sobran = array_diff(array_keys($hay), $esperadas, $vistas);
    r('Esquema', 'Sin tablas viejas sobrantes', $sobran ? null : true, $sobran ? 'Sobran: ' . implode(', ', $sobran) . ' (¿del diagrama anterior?)' : '');

    // Columnas clave del diagrama nuevo
    $col = fn($t, $c) => (bool) $q('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$t, $c])->fetchColumn();
    r('Esquema', 'usuario.contrasena_hash', $col('usuario', 'contrasena_hash'));
    r('Esquema', 'resena.id_producto (reseña de producto)', $col('resena', 'id_producto'));
    r('Esquema', 'inventario.stock y fecha_ingreso', $col('inventario', 'stock') && $col('inventario', 'fecha_ingreso'));
    r('Esquema', 'venta.id_pedido y id_metodo_pago', $col('venta', 'id_pedido') && $col('venta', 'id_metodo_pago'));

    $fks = (int) $q('SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL')->fetchColumn();
    r('Esquema', '21 llaves foráneas', $fks === 21, "Encontradas: $fks");
    $checks = (int) $q("SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()")->fetchColumn();
    r('Esquema', 'Restricciones CHECK creadas', $checks >= 15, "Encontradas: $checks");
    $motor = $q("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND ENGINE <> 'InnoDB'")->fetchColumn();
    r('Esquema', 'Todas las tablas son InnoDB', (int) $motor === 0);

    // Datos iniciales
    $cuenta = fn($t) => (int) $q("SELECT COUNT(*) FROM $t")->fetchColumn();   // $t es fijo, no viene del usuario
    r('Datos', '3 roles', $cuenta('rol') === 3);
    r('Datos', '4 estados de pedido', $cuenta('estadopedido') === 4);
    r('Datos', '2 métodos de pago', $cuenta('metodopago') >= 2);
    r('Datos', 'Al menos 1 categoría y 1 producto', $cuenta('categoria') > 0 && $cuenta('producto') > 0);

    foreach (['admin@glowup.com' => ['Admin123!', 1], 'vendedor@glowup.com' => ['Vendedor123!', 2], 'cliente@glowup.com' => ['Cliente123!', 3]] as $correo => [$pass, $rol]) {
        $u = $q('SELECT contrasena_hash, id_rol FROM usuario WHERE correo = ?', [$correo])->fetch();
        r('Datos', "Login de $correo con su contraseña", $u && password_verify($pass, $u['contrasena_hash']) && (int) $u['id_rol'] === $rol,
          $u ? '' : 'El usuario no existe');
    }
    $texto_plano = (int) $q("SELECT COUNT(*) FROM usuario WHERE contrasena_hash NOT LIKE '$2y$%'")->fetchColumn();
    r('Datos', 'Todas las contraseñas cifradas ($2y$)', $texto_plano === 0, $texto_plano ? "$texto_plano usuario(s) sin cifrar" : '');

    // Vistas con datos de prueba
    $lab = $q('SELECT stock FROM v_stock_producto WHERE id_producto = 1')->fetchColumn();
    r('Datos', 'v_stock_producto suma lotes (Labial = 30)', $lab === false ? null : (int) $lab === 30, $lab === false ? 'No hay producto 1' : "Labial: $lab (puede variar si ya hubo ventas)");

    // Restricciones: se prueban dentro de una transacción que SIEMPRE se deshace
    $debe_fallar = [
        'CHECK precio negativo'        => "INSERT INTO producto (nombre, precio_venta, id_categoria) VALUES ('_prueba', -10, 1)",
        'CHECK calificación 7'         => "INSERT INTO resena (id_usuario, id_producto, calificacion) VALUES (1, 1, 7)",
        'CHECK stock negativo'         => "UPDATE inventario SET stock = -1 ORDER BY id_inventario LIMIT 1",
        'UNIQUE correo repetido'       => "INSERT INTO usuario (nombre, correo, contrasena_hash, id_rol) VALUES ('_x', 'admin@glowup.com', 'x', 3)",
        'FK categoría inexistente'     => "INSERT INTO producto (nombre, precio_venta, id_categoria) VALUES ('_prueba', 10, 999999)",
        'FK borrar rol en uso'         => "DELETE FROM rol WHERE id_rol = 1",
        'UNIQUE un pedido = una venta' => "INSERT INTO venta (id_pedido, id_vendedor, id_metodo_pago) SELECT id_pedido, 1, 1 FROM venta WHERE id_pedido IS NOT NULL LIMIT 1",
    ];
    foreach ($debe_fallar as $nombre => $sql) {
        $pdo->beginTransaction();
        try {
            $af = $pdo->exec($sql);
            // El último solo aplica si ya existe una venta con pedido
            if ($nombre === 'UNIQUE un pedido = una venta' && $af === 0) {
                r('Integridad', $nombre, null, 'Aún no hay ventas de pedidos para probarlo');
            } else {
                r('Integridad', $nombre . ' → rechazado', false, 'La BD lo ACEPTÓ: la restricción no existe');
            }
        } catch (PDOException $ex) {
            r('Integridad', $nombre . ' → rechazado', true, 'Error ' . ($ex->errorInfo[1] ?? '') . ' (esperado)');
        }
        $pdo->rollBack();
    }
}

// ------------------------------------------------------------------ Salida
$total = count(array_filter($resultados, fn($x) => $x[2] !== null));
$bien  = count(array_filter($resultados, fn($x) => $x[2] === true));
$mal   = array_filter($resultados, fn($x) => $x[2] === false);
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Verificación P1 · GlowUp</title>
<style>
 body{font-family:system-ui,sans-serif;background:#FFF3F3;margin:24px;color:#333}
 h1{color:#8E3A66} table{border-collapse:collapse;width:100%;background:#fff}
 td,th{border:1px solid #e6c6d2;padding:6px 8px;text-align:left;font-size:14px}
 th{background:#E5A0B5;color:#fff} .ok{color:#1a7f37;font-weight:700} .no{color:#c62828;font-weight:700} .av{color:#b26a00;font-weight:700}
 .res{font-size:20px;padding:12px;border-radius:8px;margin-bottom:16px}
 .verde{background:#e6f4ea} .rojo{background:#fde7e9} small{color:#777}
</style></head><body>
<h1>Verificación de la Persona 1</h1>
<div class="res <?= $mal ? 'rojo' : 'verde' ?>">
  <?= $bien ?> de <?= $total ?> pruebas correctas.
  <?= $mal ? 'Corrige las marcadas con ✗ (de arriba hacia abajo).' : '¡Todo listo! Tu parte funciona.' ?>
</div>
<table><tr><th>Sección</th><th>Prueba</th><th>Resultado</th><th>Detalle</th></tr>
<?php foreach ($resultados as [$sec, $prueba, $ok, $det]): ?>
<tr><td><?= htmlspecialchars($sec) ?></td><td><?= htmlspecialchars($prueba) ?></td>
<td class="<?= $ok === true ? 'ok' : ($ok === false ? 'no' : 'av') ?>"><?= $ok === true ? '✓' : ($ok === false ? '✗' : 'Aviso') ?></td>
<td><small><?= htmlspecialchars($det) ?></small></td></tr>
<?php endforeach; ?>
</table>
<p><small>Las pruebas de integridad se hacen dentro de una transacción que se deshace: no se modifica ningún dato.
Borra este archivo antes de entregar.</small></p>
</body></html>
