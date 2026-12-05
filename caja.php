<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

$f = (isset($_GET['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha'])) ? $_GET['fecha'] : date('Y-m-d');
$metodos = ['Efectivo', 'Tarjeta', 'Yape/Plin', 'Transferencia', 'Otro'];
$ing = array_fill_keys($metodos, 0.0); $egr = array_fill_keys($metodos, 0.0);
foreach (qall("SELECT metodo_pago m, SUM(total) t, COUNT(*) n FROM ventas WHERE estado='Pagada' AND metodo_pago<>'Crédito' AND DATE(fecha)=? GROUP BY m", [$f]) as $r) $ing[$r['m']] = (float)$r['t'];
$cobr = 0.0;
foreach (qall("SELECT metodo_pago m, SUM(monto) t FROM pagos_cliente WHERE DATE(fecha)=? GROUP BY m", [$f]) as $r) { $ing[$r['m']] += (float)$r['t']; $cobr += (float)$r['t']; }
$credito = (float)qval("SELECT IFNULL(SUM(total),0) FROM ventas WHERE estado='Pagada' AND metodo_pago='Crédito' AND DATE(fecha)=?", [$f]);
foreach (qall("SELECT metodo_pago m, SUM(monto) t FROM gastos WHERE fecha=? GROUP BY m", [$f]) as $r) $egr[$r['m']] = (float)$r['t'];
$nVentas = (int)qval("SELECT COUNT(*) FROM ventas WHERE estado='Pagada' AND DATE(fecha)=?", [$f]);
$nAnul = (int)qval("SELECT COUNT(*) FROM ventas WHERE estado='Anulada' AND DATE(fecha)=?", [$f]);
$tIng = array_sum($ing); $tEgr = array_sum($egr);
$ventas = qall("SELECT v.*, c.nombres cliente FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id WHERE DATE(v.fecha)=? ORDER BY v.fecha", [$f]);
$gastos = qall("SELECT * FROM gastos WHERE fecha=? ORDER BY id", [$f]);
$efectivoCaja = $ing['Efectivo'] - $egr['Efectivo'];

$pageTitle = 'Cierre de caja';
$pageSubtitle = 'Resumen diario de ingresos y egresos';
include __DIR__ . '/includes/header.php';
?>
<form class="vc-card toolbar mb-3 no-print" method="get">
  <b><i class="bi bi-calendar-event text-primary"></i> Fecha</b>
  <input type="date" name="fecha" value="<?= e($f) ?>" class="form-control w-auto" onchange="this.form.submit()">
  <a class="btn btn-light border" href="?fecha=<?= date('Y-m-d') ?>">Hoy</a>
  <a class="btn btn-light border" href="?fecha=<?= date('Y-m-d', strtotime($f . ' -1 day')) ?>"><i class="bi bi-chevron-left"></i> Día anterior</a>
  <button type="button" class="btn btn-primary ms-auto" onclick="window.print()"><i class="bi bi-printer me-1"></i> Imprimir cierre</button>
</form>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-green"><div class="kpi-ico"><i class="bi bi-cash-coin"></i></div><div><div class="lbl">Ingresos del día</div><div class="val"><?= money($tIng) ?></div><div class="sub"><?= $nVentas ?> ventas<?= $nAnul ? ' · ' . $nAnul . ' anuladas' : '' ?><?= $cobr > 0 ? ' · cobranzas ' . money($cobr) : '' ?><?= $credito > 0 ? ' · a crédito ' . money($credito) . ' (no ingresa)' : '' ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-pink"><div class="kpi-ico"><i class="bi bi-wallet2"></i></div><div><div class="lbl">Egresos del día</div><div class="val"><?= money($tEgr) ?></div><div class="sub"><?= count($gastos) ?> gastos</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-blue"><div class="kpi-ico"><i class="bi bi-graph-up-arrow"></i></div><div><div class="lbl">Balance del día</div><div class="val"><?= money($tIng - $tEgr) ?></div><div class="sub">Ingresos − egresos</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-orange"><div class="kpi-ico"><i class="bi bi-cash-stack"></i></div><div><div class="lbl">Efectivo en caja</div><div class="val"><?= money($efectivoCaja) ?></div><div class="sub">Ventas efectivo − gastos efectivo</div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-5"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-teal"><i class="bi bi-credit-card-2-front"></i></span>Por método de pago</h5></div>
    <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Método</th><th class="text-end">Ingresos</th><th class="text-end">Egresos</th><th class="text-end">Neto</th></tr></thead><tbody>
      <?php foreach ($metodos as $m): ?><tr><td><b><?= $m ?></b></td><td class="text-end"><?= money($ing[$m]) ?></td><td class="text-end text-danger"><?= money($egr[$m]) ?></td><td class="text-end"><b><?= money($ing[$m] - $egr[$m]) ?></b></td></tr><?php endforeach; ?>
      <tr style="background:#eaf8f6"><td><b>TOTAL</b></td><td class="text-end"><b><?= money($tIng) ?></b></td><td class="text-end text-danger"><b><?= money($tEgr) ?></b></td><td class="text-end"><b><?= money($tIng - $tEgr) ?></b></td></tr>
    </tbody></table></div></div></div>
  <div class="col-lg-7"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-green"><i class="bi bi-receipt"></i></span>Ventas del día</h5></div>
    <div class="table-responsive"><table class="table table-vc"><thead><tr><th>N°</th><th>Hora</th><th>Cliente</th><th>Pago</th><th class="text-end">Total</th></tr></thead><tbody>
      <?php if (!$ventas): ?><tr><td colspan="5" class="text-center text-muted py-4">Sin ventas en esta fecha</td></tr><?php endif; ?>
      <?php foreach ($ventas as $v): ?><tr class="<?= $v['estado'] === 'Anulada' ? 'text-decoration-line-through text-muted' : '' ?>"><td><?= e($v['numero']) ?></td><td><?= date('H:i', strtotime($v['fecha'])) ?></td><td><?= e($v['cliente'] ?: 'Público general') ?></td><td><?= e($v['metodo_pago']) ?></td><td class="text-end"><b><?= money($v['total']) ?></b></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
  <?php if ($gastos): ?><div class="col-12"><div class="vc-card"><div class="vc-card-h"><h5><span class="h-ico hi-pink"><i class="bi bi-wallet2"></i></span>Gastos del día</h5></div>
    <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Concepto</th><th>Categoría</th><th>Pago</th><th class="text-end">Monto</th></tr></thead><tbody>
      <?php foreach ($gastos as $g): ?><tr><td><?= e($g['concepto']) ?></td><td><?= e($g['categoria']) ?></td><td><?= e($g['metodo_pago']) ?></td><td class="text-end"><b><?= money($g['monto']) ?></b></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div><?php endif; ?>
</div>
<div class="d-none d-print-block mt-5"><div class="row text-center"><div class="col-6">______________________<br>Cajero</div><div class="col-6">______________________<br>Administración</div></div></div>
<?php include __DIR__ . '/includes/footer.php';
