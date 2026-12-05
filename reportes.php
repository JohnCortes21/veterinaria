<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) $desde = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) $hasta = date('Y-m-d');
$p = [$desde, $hasta];

/* Exportar CSV */
if (($_GET['export'] ?? '') === 'ventas') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ventas_' . $desde . '_' . $hasta . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['N° venta', 'Fecha', 'Cliente', 'Método de pago', 'Subtotal', 'Descuento', 'Impuesto', 'Total', 'Estado'], ';');
    foreach (qall("SELECT v.*, c.nombres FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id WHERE DATE(v.fecha) BETWEEN ? AND ? ORDER BY v.fecha", $p) as $r)
        fputcsv($o, [$r['numero'], $r['fecha'], $r['nombres'] ?: 'Público general', $r['metodo_pago'], $r['subtotal'], $r['descuento'], $r['impuesto'], $r['total'], $r['estado']], ';');
    exit;
}

$tot = qrow("SELECT COUNT(*) n, IFNULL(SUM(total),0) t, IFNULL(AVG(total),0) a FROM ventas WHERE estado='Pagada' AND DATE(fecha) BETWEEN ? AND ?", $p);
$porDia = qall("SELECT DATE(fecha) d, COUNT(*) n, SUM(total) t FROM ventas WHERE estado='Pagada' AND DATE(fecha) BETWEEN ? AND ? GROUP BY d ORDER BY d", $p);
$porMetodo = qall("SELECT metodo_pago m, COUNT(*) n, SUM(total) t FROM ventas WHERE estado='Pagada' AND DATE(fecha) BETWEEN ? AND ? GROUP BY m ORDER BY t DESC", $p);
$top = qall("SELECT d.descripcion, SUM(d.cantidad) c, SUM(d.subtotal) t FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id WHERE v.estado='Pagada' AND DATE(v.fecha) BETWEEN ? AND ? GROUP BY d.descripcion ORDER BY t DESC LIMIT 10", $p);
$porVend = qall("SELECT u.nombre, COUNT(*) n, SUM(v.total) t FROM ventas v LEFT JOIN usuarios u ON u.id=v.usuario_id WHERE v.estado='Pagada' AND DATE(v.fecha) BETWEEN ? AND ? GROUP BY u.nombre ORDER BY t DESC", $p);
$citasEst = qall("SELECT estado, COUNT(*) n FROM citas WHERE fecha BETWEEN ? AND ? GROUP BY estado", $p);
$consVet = qall("SELECT IFNULL(u.nombre,'Sin asignar') v, COUNT(*) n, SUM(c.costo) t FROM consultas c LEFT JOIN usuarios u ON u.id=c.veterinario_id WHERE c.fecha BETWEEN ? AND ? GROUP BY u.nombre ORDER BY n DESC", $p);
$compras = (float)qval("SELECT IFNULL(SUM(total),0) FROM compras WHERE fecha BETWEEN ? AND ?", $p);
$gastos = (float)qval("SELECT IFNULL(SUM(monto),0) FROM gastos WHERE fecha BETWEEN ? AND ?", $p);
$utilidad = (float)$tot['t'] - $compras - $gastos;
$nCons = (int)qval("SELECT COUNT(*) FROM consultas WHERE fecha BETWEEN ? AND ?", $p);
$nuevos = (int)qval("SELECT COUNT(*) FROM clientes WHERE DATE(created_at) BETWEEN ? AND ?", $p);

$pageTitle = 'Reportes';
$pageSubtitle = 'Análisis del negocio por rango de fechas';
$useCharts = true;
include __DIR__ . '/includes/header.php';
?>
<form class="vc-card toolbar mb-3 no-print" method="get">
  <b class="me-2"><i class="bi bi-calendar-range text-primary"></i> Periodo</b>
  <input type="date" name="desde" value="<?= e($desde) ?>" class="form-control w-auto"> <span>a</span>
  <input type="date" name="hasta" value="<?= e($hasta) ?>" class="form-control w-auto">
  <button class="btn btn-primary"><i class="bi bi-funnel"></i> Aplicar</button>
  <div class="ms-auto d-flex gap-2">
    <a class="btn btn-outline-primary" target="_blank" href="imprimir.php?r=ventas&desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>"><i class="bi bi-printer"></i> Imprimir / PDF</a>
    <div class="dropdown d-inline-block"><button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-file-earmark-pdf"></i> Otros reportes</button><ul class="dropdown-menu"><li><a class="dropdown-item" target="_blank" href="imprimir.php?r=inventario">Inventario valorizado</a></li><li><a class="dropdown-item" target="_blank" href="imprimir.php?r=vencimientos">Productos por vencer</a></li><li><a class="dropdown-item" target="_blank" href="imprimir.php?r=cobrar">Cuentas por cobrar</a></li><li><a class="dropdown-item" target="_blank" href="imprimir.php?r=vacunas">Vacunas pendientes</a></li></ul></div>
    <a class="btn btn-outline-primary" href="?desde=<?= e($desde) ?>&hasta=<?= e($hasta) ?>&export=ventas"><i class="bi bi-file-earmark-spreadsheet"></i> Exportar ventas (CSV)</a>
    <button type="button" class="btn btn-light border" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
  </div>
</form>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-green"><div class="kpi-ico"><i class="bi bi-cash-coin"></i></div><div><div class="lbl">Ventas</div><div class="val"><?= money($tot['t']) ?></div><div class="sub"><?= (int)$tot['n'] ?> tickets · prom. <?= money($tot['a']) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-violet"><div class="kpi-ico"><i class="bi bi-bag-check-fill"></i></div><div><div class="lbl">Compras</div><div class="val"><?= money($compras) ?></div><div class="sub">Reposición de inventario</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-teal"><div class="kpi-ico"><i class="bi bi-clipboard2-pulse-fill"></i></div><div><div class="lbl">Consultas</div><div class="val"><?= $nCons ?></div><div class="sub">En el periodo</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi k-blue"><div class="kpi-ico"><i class="bi bi-person-plus-fill"></i></div><div><div class="lbl">Clientes nuevos</div><div class="val"><?= $nuevos ?></div><div class="sub">Registrados</div></div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="vc-card kpi kpi-sm k-pink"><div class="kpi-ico"><i class="bi bi-wallet2"></i></div><div><div class="lbl">Gastos operativos</div><div class="val"><?= money($gastos) ?></div></div></div></div>
  <div class="col-md-4"><div class="vc-card kpi kpi-sm <?= $utilidad >= 0 ? 'k-green' : 'k-orange' ?>"><div class="kpi-ico"><i class="bi bi-graph-up-arrow"></i></div><div><div class="lbl">Utilidad (ventas − compras − gastos)</div><div class="val"><?= money($utilidad) ?></div></div></div></div>
  <div class="col-md-4"><div class="vc-card kpi kpi-sm k-blue"><div class="kpi-ico"><i class="bi bi-percent"></i></div><div><div class="lbl">Margen</div><div class="val"><?= $tot['t'] > 0 ? num($utilidad / $tot['t'] * 100, 1) : '0' ?>%</div></div></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-xl-8"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-teal"><i class="bi bi-graph-up-arrow"></i></span><span>Ventas por día</span></h5></div>
    <div class="vc-card-b"><div class="chart-box"><canvas id="chDia"></canvas></div></div></div></div>
  <div class="col-xl-4"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-orange"><i class="bi bi-wallet2"></i></span><span>Método de pago</span></h5></div>
    <div class="vc-card-b"><div class="chart-box"><canvas id="chMet"></canvas></div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-violet"><i class="bi bi-trophy-fill"></i></span><span>Top 10 productos y servicios</span></h5></div>
    <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Ítem</th><th class="text-end">Cant.</th><th class="text-end">Total</th></tr></thead><tbody>
    <?php foreach ($top as $r): ?><tr><td><?= e($r['descripcion']) ?></td><td class="text-end"><?= num($r['c'], 0) ?></td><td class="text-end"><b><?= money($r['t']) ?></b></td></tr><?php endforeach; ?>
    <?php if (!$top): ?><tr><td colspan="3" class="text-center text-muted py-4">Sin datos</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-blue"><i class="bi bi-people-fill"></i></span><span>Ventas por vendedor</span></h5></div>
    <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Vendedor</th><th class="text-end">Tickets</th><th class="text-end">Total</th></tr></thead><tbody>
    <?php foreach ($porVend as $r): ?><tr><td><?= e($r['nombre'] ?: '—') ?></td><td class="text-end"><?= (int)$r['n'] ?></td><td class="text-end"><b><?= money($r['t']) ?></b></td></tr><?php endforeach; ?>
    <?php if (!$porVend): ?><tr><td colspan="3" class="text-center text-muted py-4">Sin datos</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-green"><i class="bi bi-clipboard2-pulse-fill"></i></span><span>Consultas por veterinario</span></h5></div>
    <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Veterinario</th><th class="text-end">Consultas</th><th class="text-end">Ingresos</th></tr></thead><tbody>
    <?php foreach ($consVet as $r): ?><tr><td><?= e($r['v']) ?></td><td class="text-end"><?= (int)$r['n'] ?></td><td class="text-end"><b><?= money($r['t']) ?></b></td></tr><?php endforeach; ?>
    <?php if (!$consVet): ?><tr><td colspan="3" class="text-center text-muted py-4">Sin datos</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-pink"><i class="bi bi-calendar-check-fill"></i></span><span>Citas por estado</span></h5></div>
    <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Estado</th><th class="text-end">Cantidad</th></tr></thead><tbody>
    <?php foreach ($citasEst as $r): ?><tr><td><?= estado_badge($r['estado']) ?></td><td class="text-end"><b><?= (int)$r['n'] ?></b></td></tr><?php endforeach; ?>
    <?php if (!$citasEst): ?><tr><td colspan="2" class="text-center text-muted py-4">Sin datos</td></tr><?php endif; ?></tbody></table></div></div></div>
</div>

<?php
$D = ['dia' => ['l' => array_map(fn($r) => date('d/m', strtotime($r['d'])), $porDia), 'v' => array_map(fn($r) => (float)$r['t'], $porDia)],
      'met' => ['l' => array_column($porMetodo, 'm'), 'v' => array_map(fn($r) => (float)$r['t'], $porMetodo)]];
$extraScripts = '<script>const D=' . json_encode($D, JSON_UNESCAPED_UNICODE) . ';
(function(){
 Chart.defaults.font.family="Nunito,sans-serif";Chart.defaults.color="#7b8ba0";
 const pal=["#14b8a6","#fb923c","#60a5fa","#f472b6","#a78bfa","#fbbf24"];
 const e=(id,d)=>{ if(d.v.length) return false; document.getElementById(id).parentNode.innerHTML=\'<div class="empty-state"><i class="bi bi-bar-chart"></i>Sin datos en el periodo</div>\'; return true; };
 if(!e("chDia",D.dia)) new Chart("chDia",{type:"bar",data:{labels:D.dia.l,datasets:[{data:D.dia.v,backgroundColor:"#5eead4",borderRadius:8,maxBarThickness:40}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>" "+fmtMoney(c.parsed.y)}}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,grid:{color:"#eef3f8"},ticks:{callback:v=>fmtNum(v,0)}}}}});
 if(!e("chMet",D.met)) new Chart("chMet",{type:"doughnut",data:{labels:D.met.l,datasets:[{data:D.met.v,backgroundColor:pal,borderWidth:4,borderColor:"#fff"}]},options:{maintainAspectRatio:false,cutout:"64%",plugins:{legend:{position:"bottom",labels:{usePointStyle:true}},tooltip:{callbacks:{label:c=>" "+c.label+": "+fmtMoney(c.parsed)}}}}});
})();</script>';
include __DIR__ . '/includes/footer.php';
