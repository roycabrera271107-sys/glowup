<?php
// mi_pedido.php — Confirmación / detalle de un pedido de la clienta
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pedidos.php';
requiere_rol([ROL_CLIENTE]);

$pedido = obtener_pedido($pdo, (int) ($_GET['id'] ?? 0));
// Una clienta solo puede ver SUS pedidos
if (!$pedido || (int) $pedido['id_usuario'] !== (int) usuario_actual()['id_usuario']) {
    flash('warning', 'Pedido no encontrado.');
    redirigir('mis_pedidos.php');
}

$titulo = 'Pedido ' . folio((int) $pedido['id_pedido']);
require __DIR__ . '/includes/header.php';
?>
<h2>Pedido <?= folio((int) $pedido['id_pedido']) ?></h2>
<p>Fecha: <?= e(date('d/m/Y H:i', strtotime($pedido['fecha']))) ?> · Estado: <strong><?= e($pedido['estado']) ?></strong></p>
<?= tabla_renglones($pedido) ?>
<p class="small text-muted">Presenta tu folio en el local para recoger y liquidar el saldo.</p>
<a href="mis_pedidos.php" class="btn btn-outline-secondary">Volver</a>
<?php require __DIR__ . '/includes/footer.php'; ?>
