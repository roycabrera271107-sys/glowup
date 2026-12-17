<?php
// vendedor/venta_nueva.php — Venta directa en el local, sin pedido (HU5)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/stock.php';
requiere_rol([ROL_ADMIN, ROL_VENDEDOR]);

$_SESSION['venta_local'] ??= ['p' => [], 's' => []];
$venta = &$_SESSION['venta_local'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $accion = $_POST['accion'] ?? '';
    $tipo   = ($_POST['tipo'] ?? 'p') === 's' ? 's' : 'p';
    $id     = (int) ($_POST['id'] ?? 0);
    $cant   = (int) ($_POST['cantidad'] ?? 1);

    if ($accion === 'agregar' && $id > 0 && $cant > 0) {
        $nueva = ($venta[$tipo][$id] ?? 0) + $cant;
        if ($tipo === 'p' && $nueva > stock_disponible($pdo, $id)) {
            flash('warning', 'No hay stock suficiente de ese producto.');
        } else {
            $venta[$tipo][$id] = $nueva;
        }
    } elseif ($accion === 'quitar') {
        unset($venta[$tipo][$id]);
    } elseif ($accion === 'cancelar') {
        $venta = ['p' => [], 's' => []];
    } elseif ($accion === 'cobrar') {
        $id_metodo = (int) ($_POST['id_metodo_pago'] ?? 0);
        try {
            if (!$venta['p'] && !$venta['s']) throw new RuntimeException('La venta está vacía.');
            $ok = $pdo->prepare('SELECT 1 FROM metodopago WHERE id_metodo_pago = ?');
            $ok->execute([$id_metodo]);
            if (!$ok->fetch()) throw new RuntimeException('Elige un método de pago.');

            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO venta (id_pedido, id_vendedor, fecha, id_metodo_pago) VALUES (NULL, ?, NOW(), ?)')
                ->execute([usuario_actual()['id_usuario'], $id_metodo]);
            $id_venta = (int) $pdo->lastInsertId();

            $precio = $pdo->prepare('SELECT precio_venta FROM producto WHERE id_producto = ?');
            $ins    = $pdo->prepare('INSERT INTO detalleventaproducto (id_venta, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
            foreach ($venta['p'] as $id_producto => $cantidad) {
                $precio->execute([$id_producto]);
                $pu = $precio->fetchColumn();
                if ($pu === false) throw new RuntimeException('Un producto de la venta ya no existe. Quítalo e intenta de nuevo.');
                descontar_stock($pdo, (int) $id_producto, (int) $cantidad);   // aquí SÍ se descuenta
                $ins->execute([$id_venta, $id_producto, $cantidad, $pu]);
            }
            $precioS = $pdo->prepare('SELECT precio FROM servicio WHERE id_servicio = ?');
            $insS    = $pdo->prepare('INSERT INTO detalleventaservicio (id_venta, id_servicio, cantidad, precio_unitario) VALUES (?, ?, ?, ?)');
            foreach ($venta['s'] as $id_servicio => $cantidad) {
                $precioS->execute([$id_servicio]);
                $puS = $precioS->fetchColumn();
                if ($puS === false) throw new RuntimeException('Un servicio de la venta ya no existe. Quítalo e intenta de nuevo.');
                $insS->execute([$id_venta, $id_servicio, $cantidad, $puS]);
            }
            $pdo->commit();
            $venta = ['p' => [], 's' => []];
            flash('success', 'Venta #' . $id_venta . ' registrada.');
            redirigir('ventas.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // Ojo: PDOException también es RuntimeException; sus mensajes técnicos no se muestran
            if ($ex instanceof PDOException || !$ex instanceof RuntimeException) {
                error_log($ex->getMessage());
                flash('danger', 'No se pudo registrar la venta.');
            } else {
                flash('danger', $ex->getMessage());
            }
        }
    }
    redirigir('venta_nueva.php' . (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
}

// Búsqueda de productos para agregar (máx. 20 resultados)
$q = trim($_GET['q'] ?? '');
$encontrados = [];
if ($q !== '') {
    $stmt = $pdo->prepare('SELECT p.id_producto, p.nombre, p.precio_venta, s.stock
                           FROM producto p JOIN v_stock_producto s ON s.id_producto = p.id_producto
                           WHERE p.nombre LIKE ? ORDER BY p.nombre LIMIT 20');
    $stmt->execute(['%' . $q . '%']);
    $encontrados = $stmt->fetchAll();
}
$servicios = $pdo->query('SELECT id_servicio, nombre, precio FROM servicio ORDER BY nombre')->fetchAll();
$metodos   = $pdo->query('SELECT id_metodo_pago, nombre FROM metodopago ORDER BY id_metodo_pago')->fetchAll();

// Renglones de la venta actual con precios desde la BD
$renglones = [];
$total = 0;
foreach (['p' => 'SELECT nombre, precio_venta AS precio FROM producto WHERE id_producto = ?',
          's' => 'SELECT nombre, precio FROM servicio WHERE id_servicio = ?'] as $tipo => $sql) {
    $stmt = $pdo->prepare($sql);
    foreach ($venta[$tipo] as $id => $cant) {
        $stmt->execute([$id]);
        if ($fila = $stmt->fetch()) {
            $renglones[] = ['tipo' => $tipo, 'id' => $id, 'nombre' => $fila['nombre'], 'cantidad' => $cant,
                            'precio' => $fila['precio'], 'importe' => $fila['precio'] * $cant];
            $total += $fila['precio'] * $cant;
        }
    }
}

$titulo = 'Nueva venta';
require __DIR__ . '/../includes/header.php';
?>
<h2>Nueva venta en el local</h2>
<div class="row g-4">
  <div class="col-lg-6">
    <form method="get" class="d-flex gap-2 mb-2">
      <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Buscar producto" autofocus>
      <button class="btn btn-glowup">Buscar</button>
    </form>
    <table class="table table-sm bg-white align-middle">
      <?php foreach ($encontrados as $p): ?>
        <tr>
          <td><?= e($p['nombre']) ?><br><small class="text-muted"><?= dinero($p['precio_venta']) ?> · stock <?= (int) $p['stock'] ?></small></td>
          <td style="width:170px">
            <?php if ((int) $p['stock'] > 0): ?>
            <form method="post" class="d-flex gap-1">
              <?= csrf_field() ?>
              <input type="hidden" name="accion" value="agregar"><input type="hidden" name="tipo" value="p">
              <input type="hidden" name="id" value="<?= $p['id_producto'] ?>">
              <input type="number" name="cantidad" value="1" min="1" max="<?= (int) $p['stock'] ?>" class="form-control form-control-sm">
              <button class="btn btn-sm btn-outline-secondary">+</button>
            </form>
            <?php else: ?><span class="badge badge-agotado">Agotado</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    <?php if ($servicios): ?>
      <h6>Servicios</h6>
      <?php foreach ($servicios as $s): ?>
        <form method="post" class="d-inline">
          <?= csrf_field() ?>
          <input type="hidden" name="accion" value="agregar"><input type="hidden" name="tipo" value="s">
          <input type="hidden" name="id" value="<?= $s['id_servicio'] ?>"><input type="hidden" name="cantidad" value="1">
          <button class="btn btn-sm btn-outline-secondary mb-1"><?= e($s['nombre']) ?> (<?= dinero($s['precio']) ?>)</button>
        </form>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="col-lg-6">
    <div class="card p-3">
      <h5>Venta actual</h5>
      <table class="table table-sm">
        <?php foreach ($renglones as $r): ?>
          <tr>
            <td><?= e($r['nombre']) ?> × <?= (int) $r['cantidad'] ?></td>
            <td class="text-end"><?= dinero($r['importe']) ?></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="quitar">
                <input type="hidden" name="tipo" value="<?= $r['tipo'] ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-x-lg"></i></button></form></td>
          </tr>
        <?php endforeach; ?>
        <tr><th>Total</th><th class="text-end"><?= dinero($total) ?></th><th></th></tr>
      </table>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="cobrar">
        <select name="id_metodo_pago" class="form-select mb-2">
          <?php foreach ($metodos as $m): ?><option value="<?= $m['id_metodo_pago'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-glowup w-100" <?= $renglones ? '' : 'disabled' ?>>Cobrar <?= dinero($total) ?></button>
      </form>
      <form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="accion" value="cancelar">
        <button class="btn btn-sm btn-outline-danger w-100">Vaciar venta</button></form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
