<?php
// admin/pedidos.php — HU5: lista de pedidos con filtros y cambio de estado
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pedidos.php';
requiere_rol([ROL_ADMIN, ROL_VENDEDOR]);

// ----- Cambio de estado (POST) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id_pedido = (int) ($_POST['id_pedido'] ?? 0);
    $nuevo     = (int) ($_POST['id_estado'] ?? 0);

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT pe.id_estado, v.id_venta FROM pedido pe LEFT JOIN venta v ON v.id_pedido = pe.id_pedido
                               WHERE pe.id_pedido = ? FOR UPDATE');
        $stmt->execute([$id_pedido]);
        $actual = $stmt->fetch();

        if (!$actual)                                   throw new RuntimeException('Pedido no encontrado.');
        if ((int) $actual['id_estado'] === EDO_CANCELADO) throw new RuntimeException('Un pedido cancelado ya no puede cambiar.');
        if ($actual['id_venta'])                        throw new RuntimeException('El pedido ya fue cobrado; no se puede modificar.');
        if ($nuevo === EDO_ENTREGADO)                   throw new RuntimeException('Para marcarlo «Entregado» usa «Cobrar pedido» en Ventas: así se registra la venta.');
        if (!in_array($nuevo, [EDO_PENDIENTE, EDO_ENVIADO, EDO_CANCELADO], true)) throw new RuntimeException('Estado inválido.');

        // Al cancelar se regresa el stock que se apartó al confirmar el pedido
        if ($nuevo === EDO_CANCELADO) {
            regresar_stock_pedido($pdo, $id_pedido);
        }
        $pdo->prepare('UPDATE pedido SET id_estado = ? WHERE id_pedido = ?')->execute([$nuevo, $id_pedido]);
        $pdo->commit();
        flash('success', 'Pedido ' . folio($id_pedido) . ' actualizado.');   // CP12
    } catch (RuntimeException $ex) {   // PDOException también entra aquí
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex instanceof PDOException) {
            error_log($ex->getMessage());
            flash('danger', 'No se pudo actualizar el pedido.');
        } else {
            flash('danger', $ex->getMessage());
        }
    }
    redirigir('pedidos.php?' . http_build_query(array_intersect_key($_GET, array_flip(['desde', 'hasta', 'estado']))));
}

// Pedidos pendientes sin anticipo y con más de HORAS_APARTADO horas: se cancelan y regresan su stock
if ($n = cancelar_pedidos_vencidos($pdo)) {
    flash('info', "$n pedido(s) sin anticipo vencieron (más de " . HORAS_APARTADO . ' h) y se cancelaron automáticamente.');
}

// ----- Filtros (GET) -----
$desde  = $_GET['desde']  ?? date('Y-m-01');
$hasta  = $_GET['hasta']  ?? date('Y-m-d');
$estado = (int) ($_GET['estado'] ?? 0);

$sql = 'SELECT pe.id_pedido, pe.fecha, u.nombre AS clienta, e.nombre AS estado, pe.id_estado,
               t.total, pe.anticipo, v.id_venta
        FROM pedido pe
        JOIN usuario u        ON u.id_usuario = pe.id_usuario
        JOIN estadopedido e   ON e.id_estado  = pe.id_estado
        JOIN v_total_pedido t ON t.id_pedido  = pe.id_pedido
        LEFT JOIN venta v     ON v.id_pedido  = pe.id_pedido
        WHERE DATE(pe.fecha) BETWEEN ? AND ?';
$params = [$desde, $hasta];
if ($estado > 0) {
    $sql .= ' AND pe.id_estado = ?';
    $params[] = $estado;
}
$sql .= ' ORDER BY pe.fecha DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pedidos = $stmt->fetchAll();
$estados = $pdo->query('SELECT id_estado, nombre FROM estadopedido ORDER BY id_estado')->fetchAll();

$titulo = 'Pedidos';
require __DIR__ . '/../includes/header.php';
?>
<h2>Pedidos</h2>
<form class="row g-2 mb-3" method="get">
  <div class="col-auto"><label class="form-label small">Desde</label><input type="date" name="desde" class="form-control" value="<?= e($desde) ?>"></div>
  <div class="col-auto"><label class="form-label small">Hasta</label><input type="date" name="hasta" class="form-control" value="<?= e($hasta) ?>"></div>
  <div class="col-auto"><label class="form-label small">Estado</label>
    <select name="estado" class="form-select">
      <option value="0">Todos</option>
      <?php foreach ($estados as $es): ?><option value="<?= $es['id_estado'] ?>" <?= $estado == $es['id_estado'] ? 'selected' : '' ?>><?= e($es['nombre']) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-auto align-self-end"><button class="btn btn-glowup">Filtrar</button></div>
</form>

<table class="table table-sm bg-white align-middle">
  <thead><tr><th>Folio</th><th>Fecha</th><th>Clienta</th><th class="text-end">Total</th><th class="text-end">Anticipo</th><th>Estado</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pedidos as $p): $bloqueado = $p['id_venta'] || (int) $p['id_estado'] === EDO_CANCELADO; ?>
    <tr>
      <td><a href="pedido_detalle.php?id=<?= $p['id_pedido'] ?>"><?= folio((int) $p['id_pedido']) ?></a></td>
      <td><?= e(date('d/m/Y H:i', strtotime($p['fecha']))) ?></td>
      <td><?= e($p['clienta']) ?></td>
      <td class="text-end"><?= dinero($p['total']) ?></td>
      <td class="text-end"><?= dinero($p['anticipo']) ?></td>
      <td>
        <?php if ($bloqueado): ?>
          <?= e($p['estado']) ?><?= $p['id_venta'] ? ' <span class="badge bg-success">Cobrado</span>' : '' ?>
        <?php else: ?>
          <form method="post" class="d-flex gap-1">
            <?= csrf_field() ?>
            <input type="hidden" name="id_pedido" value="<?= $p['id_pedido'] ?>">
            <select name="id_estado" class="form-select form-select-sm">
              <?php foreach ([EDO_PENDIENTE => 'Pendiente', EDO_ENVIADO => 'Enviado', EDO_CANCELADO => 'Cancelado'] as $id => $nom): ?>
                <option value="<?= $id ?>" <?= (int) $p['id_estado'] === $id ? 'selected' : '' ?>><?= $nom ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-secondary" onclick="return this.form.id_estado.value != <?= EDO_CANCELADO ?> || confirm('¿Cancelar el pedido? El stock se regresará al inventario.')">Guardar</button>
          </form>
        <?php endif; ?>
      </td>
      <td><?php if (!$bloqueado): ?><a class="btn btn-sm btn-glowup" href="../vendedor/cobrar_pedido.php?id=<?= $p['id_pedido'] ?>">Cobrar</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$pedidos): ?><tr><td colspan="7">No hay pedidos con esos filtros.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
