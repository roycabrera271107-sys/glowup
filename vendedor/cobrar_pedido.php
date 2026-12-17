<?php
// vendedor/cobrar_pedido.php — Convierte un pedido en VENTA al entregarlo en el local (HU5)
// El stock ya se descontó al confirmar el pedido, aquí NO se descuenta otra vez.
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pedidos.php';
requiere_rol([ROL_ADMIN, ROL_VENDEDOR]);

$id_pedido = (int) ($_GET['id'] ?? $_POST['id_pedido'] ?? 0);
$pedido    = obtener_pedido($pdo, $id_pedido);
if (!$pedido || $pedido['id_venta'] || (int) $pedido['id_estado'] === EDO_CANCELADO) {
    flash('warning', 'Ese pedido no existe, ya fue cobrado o está cancelado.');
    redirigir('../admin/pedidos.php');
}
$metodos = $pdo->query('SELECT id_metodo_pago, nombre FROM metodopago ORDER BY id_metodo_pago')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id_metodo = (int) ($_POST['id_metodo_pago'] ?? 0);
    if (!in_array($id_metodo, array_map('intval', array_column($metodos, 'id_metodo_pago')), true)) {
        flash('danger', 'Elige un método de pago.');
        redirigir('cobrar_pedido.php?id=' . $id_pedido);
    }

    try {
        $pdo->beginTransaction();
        // 0) Bloquear el pedido y volver a revisarlo: entre que se abrió esta pantalla y ahora
        //    alguien pudo cancelarlo (y regresar su stock) o cobrarlo en otra caja.
        $stmt = $pdo->prepare('SELECT pe.id_estado, v.id_venta FROM pedido pe LEFT JOIN venta v ON v.id_pedido = pe.id_pedido
                               WHERE pe.id_pedido = ? FOR UPDATE');
        $stmt->execute([$id_pedido]);
        $actual = $stmt->fetch();
        if (!$actual || $actual['id_venta'] || (int) $actual['id_estado'] === EDO_CANCELADO) {
            throw new RuntimeException('Ese pedido ya fue cobrado o cancelado hace un momento.');
        }

        // 1) Venta ligada al pedido (venta.id_pedido es UNIQUE: no se cobra dos veces)
        $pdo->prepare('INSERT INTO venta (id_pedido, id_vendedor, fecha, id_metodo_pago) VALUES (?, ?, NOW(), ?)')
            ->execute([$id_pedido, usuario_actual()['id_usuario'], $id_metodo]);
        $id_venta = (int) $pdo->lastInsertId();

        // 2) Copiar los renglones del pedido a la venta, con el precio pactado
        $pdo->prepare('INSERT INTO detalleventaproducto (id_venta, id_producto, cantidad, precio_unitario)
                       SELECT ?, id_producto, cantidad, precio_unitario FROM detallepedidoproducto WHERE id_pedido = ?')
            ->execute([$id_venta, $id_pedido]);
        $pdo->prepare('INSERT INTO detalleventaservicio (id_venta, id_servicio, cantidad, precio_unitario)
                       SELECT ?, id_servicio, cantidad, precio_unitario FROM detallepedidoservicio WHERE id_pedido = ?')
            ->execute([$id_venta, $id_pedido]);

        // 3) El pedido pasa a «Entregado»
        $pdo->prepare('UPDATE pedido SET id_estado = ? WHERE id_pedido = ?')->execute([EDO_ENTREGADO, $id_pedido]);

        $pdo->commit();
        flash('success', 'Venta #' . $id_venta . ' registrada. Pedido ' . folio($id_pedido) . ' entregado.');
        redirigir('ventas.php');
    } catch (RuntimeException $ex) {   // PDOException también entra aquí
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof PDOException) {
            error_log($ex->getMessage());
            flash('danger', 'No se pudo registrar la venta (¿ya estaba cobrado?).');
        } else {
            flash('danger', $ex->getMessage());
        }
        redirigir('../admin/pedidos.php');
    }
}

$titulo = 'Cobrar pedido';
require __DIR__ . '/../includes/header.php';
?>
<h2>Cobrar pedido <?= folio($id_pedido) ?></h2>
<p>Clienta: <strong><?= e($pedido['clienta']) ?></strong> · Tel. <?= e($pedido['telefono']) ?></p>
<?= tabla_renglones($pedido) ?>
<form method="post" class="card p-3" style="max-width:420px">
  <?= csrf_field() ?>
  <input type="hidden" name="id_pedido" value="<?= $id_pedido ?>">
  <p class="mb-2">Saldo a cobrar: <strong class="fs-5"><?= dinero($pedido['saldo']) ?></strong></p>
  <label class="form-label">Método de pago</label>
  <select name="id_metodo_pago" class="form-select mb-3" required>
    <?php foreach ($metodos as $m): ?><option value="<?= $m['id_metodo_pago'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-glowup">Registrar venta y entregar</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
