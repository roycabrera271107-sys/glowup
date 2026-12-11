<?php
// admin/reportes.php — HU7: ventas por semana/mes, más vendidos, pedidos y gráfica
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/reportes.php';
requiere_rol([ROL_ADMIN]);

[$desde, $hasta, $agrupar] = filtros_reporte();
$periodos = ventas_por_periodo($pdo, $desde, $hasta, $agrupar);
$top      = mas_vendidos($pdo, $desde, $hasta);
$pedidos  = pedidos_por_estado($pdo, $desde, $hasta);
$ganancia = ganancia_estimada($pdo, $desde, $hasta);
$total    = array_sum(array_column($periodos, 'total'));
$num      = array_sum(array_column($periodos, 'num_ventas'));
$qs       = http_build_query(['desde' => $desde, 'hasta' => $hasta, 'agrupar' => $agrupar]);

$etiquetas = array_map(fn($p) => $agrupar === 'mes' ? $p['periodo'] : 'Sem. ' . date('d/m', strtotime($p['inicio'])), $periodos);
$valores   = array_map(fn($p) => (float) $p['total'], $periodos);

$titulo = 'Reportes';
require __DIR__ . '/../includes/header.php';
?>
<style>
  @media print { nav, footer, .navbar, .no-print, .alert { display: none !important; } }
</style>

<h2>Reportes de ventas</h2>
<form class="row g-2 mb-4 no-print" method="get">
  <div class="col-auto"><label class="form-label small">Desde</label><input type="date" name="desde" class="form-control" value="<?= e($desde) ?>"></div>
  <div class="col-auto"><label class="form-label small">Hasta</label><input type="date" name="hasta" class="form-control" value="<?= e($hasta) ?>"></div>
  <div class="col-auto"><label class="form-label small">Agrupar</label>
    <select name="agrupar" class="form-select">
      <option value="semana">Por semana</option>
      <option value="mes" <?= $agrupar === 'mes' ? 'selected' : '' ?>>Por mes</option>
    </select>
  </div>
  <div class="col-auto align-self-end"><button class="btn btn-glowup">Ver</button></div>
  <div class="col-auto align-self-end ms-auto">
    <a class="btn btn-outline-success" href="exportar.php?<?= e($qs) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
    <button type="button" class="btn btn-outline-danger" onclick="window.print()"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
  </div>
</form>

<p class="text-muted">Periodo: <?= e(date('d/m/Y', strtotime($desde))) ?> al <?= e(date('d/m/Y', strtotime($hasta))) ?></p>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card p-3"><small>Ventas totales</small><span class="fs-3 fw-bold"><?= dinero($total) ?></span></div></div>
  <div class="col-md-4"><div class="card p-3"><small>Número de ventas</small><span class="fs-3 fw-bold"><?= $num ?></span></div></div>
  <div class="col-md-4"><div class="card p-3"><small>Ganancia bruta estimada</small><span class="fs-3 fw-bold"><?= dinero($ganancia) ?></span></div></div>
</div>

<div class="card p-3 mb-4"><canvas id="grafica" height="90"></canvas></div>

<div class="row g-4">
  <div class="col-lg-6">
    <h5>Ventas por <?= $agrupar ?></h5>
    <table class="table table-sm bg-white">
      <thead><tr><th>Periodo</th><th class="text-end">Ventas</th><th class="text-end">Total</th></tr></thead>
      <?php foreach ($periodos as $i => $p): ?>
        <tr><td><?= e($etiquetas[$i]) ?></td><td class="text-end"><?= (int) $p['num_ventas'] ?></td><td class="text-end"><?= dinero($p['total']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$periodos): ?><tr><td colspan="3">Sin ventas en el periodo.</td></tr><?php endif; ?>
    </table>

    <h5>Pedidos del periodo</h5>
    <table class="table table-sm bg-white">
      <?php foreach ($pedidos as $p): ?>
        <tr><td><?= e($p['estado']) ?></td><td class="text-end"><?= (int) $p['pedidos'] ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="col-lg-6">
    <h5>Productos más vendidos</h5>
    <table class="table table-sm bg-white">
      <thead><tr><th>#</th><th>Producto</th><th class="text-end">Piezas</th><th class="text-end">Importe</th></tr></thead>
      <?php foreach ($top as $i => $t): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e($t['nombre']) ?></td><td class="text-end"><?= (int) $t['piezas'] ?></td><td class="text-end"><?= dinero($t['importe']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$top): ?><tr><td colspan="4">Sin ventas en el periodo.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('grafica'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($etiquetas) ?>,
    datasets: [{ label: 'Ventas ($)', data: <?= json_encode($valores) ?>,
                 backgroundColor: '#E5A0B5', borderColor: '#8E3A66', borderWidth: 1 }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>