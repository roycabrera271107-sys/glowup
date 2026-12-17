<?php
// admin/pedido_detalle.php — Detalle de un pedido para el personal (HU5)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pedidos.php';
requiere_rol([ROL_ADMIN, ROL_VENDEDOR]);

$id_pedido = (int) ($_GET['id'] ?? 0);

// ----- Registrar anticipo (POST): solo el personal, cuando recibe el dinero -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $monto = $_POST['anticipo'] ?? '';
    try {
        if (!is_numeric($monto) || (float) $monto < 0) {
            throw new RuntimeException('El anticipo debe ser un número mayor o igual a 0.');
        }
        $monto = round((float) $monto, 2);

        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'SELECT pe.id_estado, t.total, v.id_venta
             FROM pedido pe
             JOIN v_total_pedido t ON t.id_pedido = pe.id_pedido
             LEFT JOIN venta v     ON v.id_pedido = pe.id_pedido
             WHERE pe.id_pedido = ? FOR UPDATE'
        );
        $stmt->execute([$id_pedido]);
        $actual = $stmt->fetch();

        if (!$actual)                                     throw new RuntimeException('Pedido no encontrado.');
        if ($actual['id_venta'])                          throw new RuntimeException('El pedido ya fue cobrado; no se puede cambiar el anticipo.');
        if ((int) $actual['id_estado'] === EDO_CANCELADO) throw new RuntimeException('El pedido está cancelado.');
        if ($monto > (float) $actual['total'])            throw new RuntimeException('El anticipo no puede ser mayor que el total (' . dinero($actual['total']) . ').');

        $pdo->prepare('UPDATE pedido SET anticipo = ? WHERE id_pedido = ?')->execute([$monto, $id_pedido]);
        $pdo->commit();
        flash('success', 'Anticipo de ' . dinero($monto) . ' registrado.');
    } catch (RuntimeException $ex) {   // PDOException también entra aquí
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof PDOException) {
            error_log($ex->getMessage());
            flash('danger', 'No se pudo registrar el anticipo.');
        } else {
            flash('danger', $ex->getMessage());
        }
    }
    redirigir('pedido_detalle.php?id=' . $id_pedido);
}

$pedido = obtener_pedido($pdo, $id_pedido);
if (!$pedido) {
    flash('warning', 'Pedido no encontrado.');
    redirigir('pedidos.php');
}

$titulo = 'Pedido ' . folio((int) $pedido['id_pedido']);
require __DIR__ . '/../includes/header.php';
?>
<h2>Pedido <?= folio((int) $pedido['id_pedido']) ?></h2>
<div class="row mb-3">
  <div class="col-md-6">
    <p class="mb-1"><strong>Clienta:</strong> <?= e($pedido['clienta']) ?></p>
    <p class="mb-1"><strong>Teléfono:</strong> <?= e($pedido['telefono']) ?> · <strong>Correo:</strong> <?= e($pedido['correo']) ?></p>
  </div>
  <div class="col-md-6">
    <p class="mb-1"><strong>Fecha:</strong> <?= e(date('d/m/Y H:i', strtotime($pedido['fecha']))) ?></p>
    <p class="mb-1"><strong>Estado:</strong> <?= e($pedido['estado']) ?>
      <?= $pedido['id_venta'] ? '· <span class="badge bg-success">Venta #' . (int) $pedido['id_venta'] . '</span>' : '' ?></p>
  </div>
</div>
<?= tabla_renglones($pedido) ?>

<?php if (!$pedido['id_venta'] && (int) $pedido['id_estado'] !== EDO_CANCELADO): ?>
<form method="post" class="card p-3 mb-3" style="max-width:420px">
  <?= csrf_field() ?>
  <h6>Registrar anticipo recibido</h6>
  <p class="small text-muted mb-2">Captúralo solo cuando el dinero ya esté en caja o en la cuenta. Un pedido con anticipo no se cancela automáticamente.</p>
  <div class="d-flex gap-2">
    <input type="number" name="anticipo" class="form-control" min="0" max="<?= e($pedido['total']) ?>" step="0.01" value="<?= e($pedido['anticipo']) ?>" required>
    <button class="btn btn-glowup text-nowrap">Guardar</button>
  </div>
</form>
<?php endif; ?>
<a href="pedidos.php" class="btn btn-outline-secondary">Volver</a>
<?php require __DIR__ . '/../includes/footer.php'; ?>
