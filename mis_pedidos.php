<?php
// mis_pedidos.php — Historial de pedidos de la clienta
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requiere_rol([ROL_CLIENTE]);

$stmt = $pdo->prepare(
    'SELECT pe.id_pedido, pe.fecha, e.nombre AS estado, t.total, pe.anticipo
     FROM pedido pe
     JOIN estadopedido e   ON e.id_estado = pe.id_estado
     JOIN v_total_pedido t ON t.id_pedido = pe.id_pedido
     WHERE pe.id_usuario = ?
     ORDER BY pe.fecha DESC'
);
$stmt->execute([usuario_actual()['id_usuario']]);
$pedidos = $stmt->fetchAll();

$titulo = 'Mis pedidos';
require __DIR__ . '/includes/header.php';
?>
<h2>Mis pedidos</h2>
<table class="table bg-white">
  <thead><tr><th>Folio</th><th>Fecha</th><th>Estado</th><th class="text-end">Total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pedidos as $p): ?>
    <tr>
      <td><?= folio((int) $p['id_pedido']) ?></td>
      <td><?= e(date('d/m/Y H:i', strtotime($p['fecha']))) ?></td>
      <td><?= e($p['estado']) ?></td>
      <td class="text-end"><?= dinero($p['total']) ?></td>
      <td><a href="mi_pedido.php?id=<?= $p['id_pedido'] ?>">Ver</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$pedidos): ?><tr><td colspan="5">Todavía no tienes pedidos.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
