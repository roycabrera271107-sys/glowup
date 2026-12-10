<?php
// producto.php — Detalle de producto + favorito + reseñas (HU2 y HU6)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? 0);

// --- Guardar reseña (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    requiere_rol([ROL_CLIENTE]);

    $calificacion = (int) ($_POST['calificacion'] ?? 0);
    $comentario   = trim($_POST['comentario'] ?? '');

    $existe = $pdo->prepare('SELECT 1 FROM producto WHERE id_producto = ?');
    $existe->execute([$id]);

    if (!$existe->fetch()) {
        flash('danger', 'El producto no existe.');
        redirigir('catalogo.php');
    } elseif ($calificacion < 1 || $calificacion > 5) {
        flash('danger', 'Elige una calificación de 1 a 5 estrellas.');
    } elseif (mb_strlen($comentario) > 500) {
        flash('danger', 'El comentario no puede pasar de 500 caracteres.');
    } else {
        // Una reseña por clienta y producto: si ya existe, se actualiza
        $stmt = $pdo->prepare(
            'INSERT INTO resena (id_usuario, id_producto, calificacion, comentario)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE calificacion = VALUES(calificacion),
                                     comentario   = VALUES(comentario),
                                     fecha        = CURRENT_TIMESTAMP'
        );
        $stmt->execute([usuario_actual()['id_usuario'], $id, $calificacion, $comentario !== '' ? $comentario : null]);
        flash('success', '¡Gracias por tu reseña!');
    }
    redirigir('producto.php?id=' . $id);
}

// --- Datos del producto ---
$stmt = $pdo->prepare(
    'SELECT p.*, c.nombre AS categoria, s.stock
     FROM producto p
     JOIN categoria c ON c.id_categoria = p.id_categoria
     JOIN v_stock_producto s ON s.id_producto = p.id_producto
     WHERE p.id_producto = ?'
);
$stmt->execute([$id]);
$producto = $stmt->fetch();
if (!$producto) {
    http_response_code(404);
    flash('warning', 'El producto no existe.');
    redirigir('catalogo.php');
}

// Promedio y número de reseñas
$stmt = $pdo->prepare('SELECT ROUND(AVG(calificacion), 1) AS promedio, COUNT(*) AS total FROM resena WHERE id_producto = ?');
$stmt->execute([$id]);
$resumen = $stmt->fetch();

// Lista de reseñas
$stmt = $pdo->prepare(
    'SELECT r.calificacion, r.comentario, r.fecha, u.nombre
     FROM resena r JOIN usuario u ON u.id_usuario = r.id_usuario
     WHERE r.id_producto = ? ORDER BY r.fecha DESC'
);
$stmt->execute([$id]);
$resenas = $stmt->fetchAll();

// ¿Es favorito de la clienta actual?
$es_favorito = false;
if (es_rol(ROL_CLIENTE)) {
    $stmt = $pdo->prepare('SELECT 1 FROM favorito WHERE id_usuario = ? AND id_producto = ?');
    $stmt->execute([usuario_actual()['id_usuario'], $id]);
    $es_favorito = (bool) $stmt->fetch();
}

function estrellas(float $n): string
{
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $n >= $i ? '<i class="bi bi-star-fill"></i>'
               : ($n >= $i - 0.5 ? '<i class="bi bi-star-half"></i>' : '<i class="bi bi-star"></i>');
    }
    return '<span class="estrellas">' . $html . '</span>';
}

$agotado = (int) $producto['stock'] === 0;
$img = $producto['imagen'] ? BASE_URL . '/' . $producto['imagen'] : BASE_URL . '/assets/img/sin-imagen.png';
$titulo  = $producto['nombre'];
$scripts = ['favoritos.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-md-5">
    <img class="img-fluid rounded border" src="<?= e($img) ?>" alt="<?= e($producto['nombre']) ?>">
  </div>
  <div class="col-md-7">
    <small class="text-muted"><?= e($producto['categoria']) ?></small>
    <h2 class="d-flex align-items-center gap-2">
      <?= e($producto['nombre']) ?>
      <?php if (es_rol(ROL_CLIENTE)): ?>
        <button class="btn-fav" data-producto="<?= $id ?>" data-url="<?= e(BASE_URL) ?>/api/favorito.php" title="Favorito">
          <i class="bi <?= $es_favorito ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
        </button>
      <?php endif; ?>
    </h2>
    <p><?= estrellas((float) $resumen['promedio']) ?>
       <?= $resumen['total'] ? e((string) $resumen['promedio']) . ' (' . (int) $resumen['total'] . ' reseñas)' : 'Sin reseñas' ?></p>
    <p class="fs-4 fw-bold"><?= dinero($producto['precio_venta']) ?></p>
    <p><?= nl2br(e((string) $producto['descripcion'])) ?></p>

    <?php if ($agotado): ?>
      <span class="badge badge-agotado fs-6">Agotado</span>
    <?php elseif (usuario_actual() === null || es_rol(ROL_CLIENTE)): ?>
      <form method="post" action="carrito_accion.php" class="d-flex gap-2" style="max-width:280px">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="agregar">
        <input type="hidden" name="tipo" value="p">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="number" name="cantidad" class="form-control" value="1" min="1" max="<?= (int) $producto['stock'] ?>">
        <button class="btn btn-glowup text-nowrap">Agregar al carrito</button>
      </form>
      <small class="text-muted"><?= (int) $producto['stock'] ?> disponibles</small>
    <?php endif; ?>
  </div>
</div>

<hr class="my-4">
<h4>Reseñas</h4>

<?php if (es_rol(ROL_CLIENTE)): ?>
  <form method="post" class="card p-3 mb-4" style="max-width:600px">
    <?= csrf_field() ?>
    <label class="form-label">Tu calificación</label>
    <select name="calificacion" class="form-select mb-2" required>
      <option value="">Elige…</option>
      <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> estrella<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?>
    </select>
    <textarea name="comentario" class="form-control mb-2" maxlength="500" placeholder="Cuéntanos qué te pareció (opcional)"></textarea>
    <button class="btn btn-glowup">Publicar reseña</button>
  </form>
<?php elseif (!usuario_actual()): ?>
  <p><a href="login.php">Inicia sesión</a> para dejar una reseña.</p>
<?php endif; ?>

<?php foreach ($resenas as $r): ?>
  <div class="border-bottom py-2">
    <?= estrellas((float) $r['calificacion']) ?> <strong><?= e($r['nombre']) ?></strong>
    <small class="text-muted"><?= e(date('d/m/Y', strtotime($r['fecha']))) ?></small>
    <?php if ($r['comentario']): ?><p class="mb-0"><?= e($r['comentario']) ?></p><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$resenas): ?><p class="text-muted">Todavía no hay reseñas.</p><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
