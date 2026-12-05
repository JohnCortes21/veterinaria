<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

if (user()['rol'] === 'auxiliar') {
    $citasHoyAux = qall("SELECT c.fecha, c.hora, c.tipo, c.estado, m.nombre mascota, m.especie, cl.nombres cliente
        FROM citas c JOIN mascotas m ON m.id=c.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
        WHERE c.fecha=CURDATE() AND c.estado<>'Cancelada' ORDER BY c.hora");
    $citasPendAux = count(array_filter($citasHoyAux, fn($c) => in_array($c['estado'], ['Programada', 'Confirmada'], true)));
    $pageTitle = 'Dashboard';
    $pageSubtitle = 'Agenda, clientes y pacientes';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="row g-3 mb-4">
      <div class="col-sm-6"><a href="<?= url('citas.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-teal">
        <div class="kpi-ico"><i class="bi bi-calendar2-check-fill"></i></div><div><div class="lbl">Citas de hoy</div><div class="val"><?= count($citasHoyAux) ?></div><div class="sub"><?= $citasPendAux ?> por atender</div></div></div></a></div>
      <div class="col-sm-6"><a href="<?= url('calendario.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-blue">
        <div class="kpi-ico"><i class="bi bi-calendar3"></i></div><div><div class="lbl">Agenda</div><div class="val">Ver calendario</div><div class="sub">Consultar y programar citas</div></div></div></a></div>
    </div>
    <div class="vc-card">
      <div class="vc-card-h"><h5><span class="h-ico hi-teal"><i class="bi bi-calendar2-day-fill"></i></span>Agenda de hoy</h5><a href="<?= url('citas.php') ?>" class="btn btn-sm btn-outline-primary">Ver citas</a></div>
      <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Hora</th><th>Paciente</th><th>Cliente</th><th>Tipo</th><th>Estado</th></tr></thead><tbody>
        <?php if (!$citasHoyAux): ?><tr><td colspan="5" class="text-center text-muted py-4">No hay citas para hoy</td></tr><?php endif; ?>
        <?php foreach ($citasHoyAux as $c): ?><tr><td><b><?= ftime($c['hora']) ?></b></td><td><?= especie_icon($c['especie']) ?> <?= e($c['mascota']) ?></td><td><?= e($c['cliente']) ?></td><td><?= e($c['tipo']) ?></td><td><?= estado_badge($c['estado']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
    <div class="d-flex gap-2 mt-3">
      <a class="btn btn-outline-primary" href="<?= url('clientes.php') ?>"><i class="bi bi-people-fill me-1"></i>Clientes</a>
      <a class="btn btn-outline-primary" href="<?= url('mascotas.php') ?>"><i class="bi bi-suit-heart-fill me-1"></i>Mascotas</a>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$mesesES = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$diasES  = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

/* ---- KPIs ---- */
$kClientes  = (int)qval("SELECT COUNT(*) FROM clientes WHERE activo=1");
$kMascotas  = (int)qval("SELECT COUNT(*) FROM mascotas WHERE activo=1");
$kCitasHoy  = (int)qval("SELECT COUNT(*) FROM citas WHERE fecha=CURDATE() AND estado<>'Cancelada'");
$kCitasPend = (int)qval("SELECT COUNT(*) FROM citas WHERE fecha=CURDATE() AND estado IN ('Programada','Confirmada')");
$kVentaMes  = (float)qval("SELECT IFNULL(SUM(total),0) FROM ventas WHERE estado='Pagada' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");
$kVentaHoy  = (float)qval("SELECT IFNULL(SUM(total),0) FROM ventas WHERE estado='Pagada' AND DATE(fecha)=CURDATE()");
$kVentaPrev = (float)qval("SELECT IFNULL(SUM(total),0) FROM ventas WHERE estado='Pagada' AND YEAR(fecha)=YEAR(DATE_SUB(CURDATE(),INTERVAL 1 MONTH)) AND MONTH(fecha)=MONTH(DATE_SUB(CURDATE(),INTERVAL 1 MONTH))");
$varVenta   = $kVentaPrev > 0 ? round(($kVentaMes - $kVentaPrev) / $kVentaPrev * 100) : null;
$kStock     = (int)qval("SELECT COUNT(*) FROM productos WHERE activo=1 AND tipo='Producto' AND stock <= stock_minimo");
$kHosp      = (int)qval("SELECT COUNT(*) FROM hospitalizaciones WHERE estado='Internado'");
$diasAlerta = (int)setting('dias_alerta_vacunas', 15);
$kVac       = (int)qval("SELECT COUNT(*) FROM vacunas WHERE proxima_dosis IS NOT NULL AND proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL ? DAY)", [$diasAlerta]);
$kPorCobrar = (float)qval("SELECT IFNULL(SUM(saldo),0) FROM ventas WHERE estado='Pagada' AND saldo>0");
$nPorCobrar = (int)qval("SELECT COUNT(*) FROM ventas WHERE estado='Pagada' AND saldo>0");
$kVenc      = (int)qval("SELECT COUNT(*) FROM productos WHERE activo=1 AND tipo='Producto' AND stock>0 AND vencimiento IS NOT NULL AND vencimiento <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$kGastoMes  = (float)qval("SELECT IFNULL(SUM(monto),0) FROM gastos WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");
$kInvent    = (float)qval("SELECT IFNULL(SUM(stock*precio_compra),0) FROM productos WHERE tipo='Producto'");
$kConsMes   = (int)qval("SELECT COUNT(*) FROM consultas WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");

/* ---- Gráficos ---- */
// Ventas últimos 6 meses
$vm = [];
for ($i = 5; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i month")); $vm[$k] = 0; }
foreach (qall("SELECT DATE_FORMAT(fecha,'%Y-%m') ym, SUM(total) t FROM ventas WHERE estado='Pagada' AND fecha >= DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym") as $r)
    if (isset($vm[$r['ym']])) $vm[$r['ym']] = (float)$r['t'];
$chMesLbl = array_map(fn($k) => $mesesES[(int)substr($k, 5)] . ' ' . substr($k, 2, 2), array_keys($vm));
$chMesVal = array_values($vm);

// Ventas últimos 7 días
$v7 = [];
for ($i = 6; $i >= 0; $i--) $v7[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach (qall("SELECT DATE(fecha) d, SUM(total) t FROM ventas WHERE estado='Pagada' AND fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY d") as $r) $v7[$r['d']] = (float)$r['t'];
$ch7Lbl = array_map(fn($d) => $diasES[(int)date('w', strtotime($d))] . ' ' . date('d', strtotime($d)), array_keys($v7));
$ch7Val = array_values($v7);

// Especies
$esp = qall("SELECT especie, COUNT(*) n FROM mascotas WHERE activo=1 GROUP BY especie ORDER BY n DESC");
// Citas por estado del mes
$cest = qall("SELECT estado, COUNT(*) n FROM citas WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE()) GROUP BY estado");
// Top ventas
$top = qall("SELECT d.descripcion, SUM(d.cantidad) c, SUM(d.subtotal) t FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id WHERE v.estado='Pagada' AND v.fecha >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) GROUP BY d.descripcion ORDER BY t DESC LIMIT 6");
// Métodos de pago (mes)
$mp = qall("SELECT metodo_pago, SUM(total) t FROM ventas WHERE estado='Pagada' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE()) GROUP BY metodo_pago");

/* ---- Listas ---- */
$citasHoy = qall("SELECT c.*, m.nombre mascota, m.especie, cl.nombres cliente, u.nombre vet
    FROM citas c JOIN mascotas m ON m.id=c.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
    LEFT JOIN usuarios u ON u.id=c.veterinario_id WHERE c.fecha=CURDATE() AND c.estado<>'Cancelada' ORDER BY c.hora LIMIT 8");
$recordatorios = qall("(SELECT 'Vacuna' tipo, v.vacuna detalle, v.proxima_dosis fecha, m.nombre mascota, m.especie, cl.nombres cliente, cl.telefono
      FROM vacunas v JOIN mascotas m ON m.id=v.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
      WHERE v.proxima_dosis IS NOT NULL AND v.proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL ? DAY))
    UNION ALL
    (SELECT 'Desparasitación', d.producto, d.proxima_dosis, m.nombre, m.especie, cl.nombres, cl.telefono
      FROM desparasitaciones d JOIN mascotas m ON m.id=d.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
      WHERE d.proxima_dosis IS NOT NULL AND d.proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL ? DAY))
    ORDER BY fecha LIMIT 6", [$diasAlerta, $diasAlerta]);
$stockBajo = qall("SELECT nombre, stock, stock_minimo, unidad FROM productos WHERE activo=1 AND tipo='Producto' AND stock <= stock_minimo ORDER BY stock ASC LIMIT 5");
$hospital = qall("SELECT h.*, m.nombre mascota, m.especie FROM hospitalizaciones h JOIN mascotas m ON m.id=h.mascota_id WHERE h.estado='Internado' ORDER BY h.fecha_ingreso LIMIT 4");

$hora = (int)date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
$pageTitle = 'Dashboard';
$pageSubtitle = 'Resumen general de la clínica';
$useCharts = true;
include __DIR__ . '/includes/header.php';
?>

<!-- Bienvenida -->
<div class="vc-card welcome p-4 mb-4">
  <div class="welcome-art d-none d-md-block"><span>🐶</span><span>🐱</span></div>
  <div class="row align-items-center position-relative">
    <div class="col-lg-8">
      <h2 class="mb-1"><?= $saludo ?>, <?= e(explode(' ', user()['nombre'])[0]) ?> 👋</h2>
      <p class="mb-3 text-secondary">Hoy tiene <b><?= $kCitasPend ?></b> cita<?= $kCitasPend == 1 ? '' : 's' ?> pendiente<?= $kCitasPend == 1 ? '' : 's' ?>,
        <b><?= $kHosp ?></b> paciente<?= $kHosp == 1 ? '' : 's' ?> hospitalizado<?= $kHosp == 1 ? '' : 's' ?> y ventas por <b><?= money($kVentaHoy) ?></b>.</p>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= url('citas.php?nuevo=1') ?>" class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i> Agendar cita</a>
        <a href="<?= url('pos.php') ?>" class="btn btn-light border"><i class="bi bi-cart-check me-1"></i> Nueva venta</a>
        <a href="<?= url('mascotas.php?nuevo=1') ?>" class="btn btn-light border"><i class="bi bi-plus-circle me-1"></i> Registrar mascota</a>
      </div>
    </div>
  </div>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><a href="<?= url('citas.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-teal">
    <div class="kpi-ico"><i class="bi bi-calendar2-check-fill"></i></div>
    <div><div class="lbl">Citas de hoy</div><div class="val"><?= $kCitasHoy ?></div><div class="sub"><?= $kCitasPend ?> por atender</div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('ventas.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-green">
    <div class="kpi-ico"><i class="bi bi-cash-coin"></i></div>
    <div><div class="lbl">Ventas del mes</div><div class="val"><?= money($kVentaMes) ?></div>
      <div class="sub"><?php if ($varVenta !== null): ?><span class="<?= $varVenta >= 0 ? 'text-success' : 'text-danger' ?> fw-bold"><i class="bi bi-arrow-<?= $varVenta >= 0 ? 'up' : 'down' ?>-short"></i><?= abs($varVenta) ?>%</span> vs mes anterior<?php else: ?>Hoy: <?= money($kVentaHoy) ?><?php endif; ?></div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('mascotas.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-blue">
    <div class="kpi-ico"><i class="bi bi-suit-heart-fill"></i></div>
    <div><div class="lbl">Mascotas</div><div class="val"><?= $kMascotas ?></div><div class="sub"><?= $kClientes ?> clientes registrados</div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('hospitalizacion.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-violet">
    <div class="kpi-ico"><i class="bi bi-hospital-fill"></i></div>
    <div><div class="lbl">Hospitalizados</div><div class="val"><?= $kHosp ?></div><div class="sub"><?= $kConsMes ?> consultas este mes</div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('vacunas.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-violet">
    <div class="kpi-ico"><i class="bi bi-shield-plus"></i></div>
    <div><div class="lbl">Vacunas por vencer</div><div class="val"><?= $kVac ?></div><div class="sub">Próximos <?= $diasAlerta ?> días</div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('productos.php?stock=bajo') ?>" class="text-decoration-none"><div class="vc-card kpi k-yellow">
    <div class="kpi-ico"><i class="bi bi-exclamation-triangle-fill"></i></div>
    <div><div class="lbl">Stock bajo</div><div class="val"><?= $kStock ?></div><div class="sub">Productos a reponer</div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><div class="vc-card kpi k-green">
    <div class="kpi-ico"><i class="bi bi-receipt-cutoff"></i></div>
    <div><div class="lbl">Ventas de hoy</div><div class="val"><?= money($kVentaHoy) ?></div><div class="sub"><?= date('d/m/Y') ?></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="vc-card p-3 h-100 quick">
    <div class="row g-2 h-100">
      <div class="col-4"><a href="<?= url('clientes.php?nuevo=1') ?>"><i class="bi bi-person-plus-fill text-primary"></i>Cliente</a></div>
      <div class="col-4"><a href="<?= url('consultas.php?nuevo=1') ?>"><i class="bi bi-clipboard2-plus-fill" style="color:#0d9488"></i>Consulta</a></div>
      <div class="col-4"><a href="<?= url('vacunas.php?nuevo=1') ?>"><i class="bi bi-shield-check" style="color:#0e7490"></i>Vacuna</a></div>
    </div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><a href="<?= url('cobranzas.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-yellow">
    <div class="kpi-ico"><i class="bi bi-hourglass-split"></i></div>
    <div><div class="lbl">Por cobrar</div><div class="val"><?= money($kPorCobrar) ?></div><div class="sub"><?= $nPorCobrar ?> venta<?= $nPorCobrar == 1 ? '' : 's' ?> a crédito</div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('productos.php?venc=prox') ?>" class="text-decoration-none"><div class="vc-card kpi k-pink">
    <div class="kpi-ico"><i class="bi bi-hourglass-bottom"></i></div>
    <div><div class="lbl">Productos por vencer</div><div class="val"><?= $kVenc ?></div><div class="sub">Próximos 30 días</div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('gastos.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-blue">
    <div class="kpi-ico"><i class="bi bi-wallet2"></i></div>
    <div><div class="lbl">Gastos del mes</div><div class="val"><?= money($kGastoMes) ?></div><div class="sub">Utilidad aprox.: <?= money($kVentaMes - $kGastoMes) ?></div></div></div></a></div>
  <div class="col-sm-6 col-xl-3"><a href="<?= url('inventario.php') ?>" class="text-decoration-none"><div class="vc-card kpi k-teal">
    <div class="kpi-ico"><i class="bi bi-clipboard-data-fill"></i></div>
    <div><div class="lbl">Valor del inventario</div><div class="val"><?= money($kInvent) ?></div><div class="sub">A precio de costo</div></div></div></a></div>
</div>

<!-- Gráficos -->
<div class="row g-3 mb-4">
  <div class="col-xl-8">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-teal"><i class="bi bi-bar-chart-line-fill"></i></span><span>Ventas de los últimos 6 meses</span></h5><small>Ingresos por ventas pagadas</small></div>
        <span class="badge-soft bs-primary"><i class="bi bi-graph-up-arrow me-1"></i><?= money(array_sum($chMesVal)) ?></span></div>
      <div class="vc-card-b"><div class="chart-box"><canvas id="chMes"></canvas></div></div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-orange"><i class="bi bi-suit-heart-fill"></i></span><span>Pacientes por especie</span></h5><small>Mascotas activas</small></div></div>
      <div class="vc-card-b"><div class="chart-box doughnut-wrap"><canvas id="chEsp"></canvas><div class="doughnut-center"><b id="cEspN">0</b><small>mascotas</small></div></div></div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-blue"><i class="bi bi-calendar-check-fill"></i></span><span>Citas del mes</span></h5><small>Por estado</small></div></div>
      <div class="vc-card-b"><div class="chart-box sm doughnut-wrap"><canvas id="chCitas"></canvas><div class="doughnut-center"><b id="cCitN">0</b><small>citas</small></div></div></div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-pink"><i class="bi bi-graph-up-arrow"></i></span><span>Ventas últimos 7 días</span></h5><small>Tendencia diaria</small></div></div>
      <div class="vc-card-b"><div class="chart-box sm"><canvas id="ch7"></canvas></div></div>
    </div>
  </div>
  <div class="col-xl-4">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-violet"><i class="bi bi-trophy-fill"></i></span><span>Top ventas (90 días)</span></h5><small>Productos y servicios</small></div></div>
      <div class="vc-card-b"><div class="chart-box sm"><canvas id="chTop"></canvas></div></div>
    </div>
  </div>
</div>

<!-- Listas -->
<div class="row g-3 mb-4">
  <div class="col-xl-6">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-teal"><i class="bi bi-calendar2-day-fill"></i></span><span>Agenda de hoy</span></h5><small>Próximas citas del día</small></div><a href="<?= url('citas.php') ?>" class="btn btn-sm btn-outline-primary">Ver todas</a></div>
      <div class="vc-card-b pt-2 mini-list">
        <?php if (!$citasHoy): ?><div class="empty-state py-4"><i class="bi bi-calendar-heart"></i>No hay citas para hoy</div><?php endif; ?>
        <?php foreach ($citasHoy as $c): ?>
          <div class="item">
            <span class="time"><?= ftime($c['hora']) ?></span>
            <span class="pet-ava bg-primary-soft"><?= especie_icon($c['especie']) ?></span>
            <div class="flex-grow-1 lh-sm"><b><?= e($c['mascota']) ?></b> <small class="text-muted">· <?= e($c['cliente']) ?></small><br>
              <small class="text-muted"><?= e($c['tipo']) ?><?= $c['vet'] ? ' · ' . e($c['vet']) : '' ?></small></div>
            <?= estado_badge($c['estado']) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-orange"><i class="bi bi-bell-fill"></i></span><span>Recordatorios de vacunas y desparasitación</span></h5><small>Vencidos o próximos <?= $diasAlerta ?> días</small></div><a href="<?= url('vacunas.php') ?>" class="btn btn-sm btn-outline-primary">Gestionar</a></div>
      <div class="vc-card-b pt-2 mini-list">
        <?php if (!$recordatorios): ?><div class="empty-state py-4"><i class="bi bi-shield-check"></i>Todo al día</div><?php endif; ?>
        <?php foreach ($recordatorios as $r): $venc = strtotime($r['fecha']) < strtotime('today'); ?>
          <div class="item">
            <span class="pet-ava <?= $venc ? 'bg-danger-subtle' : 'bg-primary-soft' ?>"><?= especie_icon($r['especie']) ?></span>
            <div class="flex-grow-1 lh-sm"><b><?= e($r['mascota']) ?></b> <small class="text-muted">· <?= e($r['tipo']) ?>: <?= e($r['detalle']) ?></small><br>
              <small class="text-muted"><?= e($r['cliente']) ?><?= $r['telefono'] ? ' · <i class="bi bi-telephone"></i> ' . e($r['telefono']) : '' ?></small></div>
            <span class="badge-soft <?= $venc ? 'bs-danger' : 'bs-warning' ?>"><?= $venc ? 'Vencida ' : '' ?><?= fdate($r['fecha']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-pink"><i class="bi bi-hospital-fill"></i></span><span>Pacientes hospitalizados</span></h5><small>Actualmente internados</small></div><a href="<?= url('hospitalizacion.php') ?>" class="btn btn-sm btn-outline-primary">Ver</a></div>
      <div class="vc-card-b pt-2 mini-list">
        <?php if (!$hospital): ?><div class="empty-state py-4"><i class="bi bi-emoji-smile"></i>Sin pacientes internados</div><?php endif; ?>
        <?php foreach ($hospital as $h): $d = max(1, (new DateTime($h['fecha_ingreso']))->diff(new DateTime())->days + 1); ?>
          <div class="item">
            <span class="pet-ava bg-danger-subtle"><?= especie_icon($h['especie']) ?></span>
            <div class="flex-grow-1 lh-sm"><b><?= e($h['mascota']) ?></b> <small class="text-muted">· Jaula <?= e($h['jaula'] ?: '—') ?></small><br><small class="text-muted"><?= e($h['motivo']) ?></small></div>
            <span class="badge-soft bs-pink">Día <?= $d ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="col-xl-6">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5><span class="h-ico hi-green"><i class="bi bi-box-seam-fill"></i></span><span>Stock por reponer</span></h5><small>Productos bajo el mínimo</small></div><a href="<?= url('productos.php?stock=bajo') ?>" class="btn btn-sm btn-outline-primary">Inventario</a></div>
      <div class="vc-card-b pt-2 mini-list">
        <?php if (!$stockBajo): ?><div class="empty-state py-4"><i class="bi bi-box2-heart"></i>Inventario saludable</div><?php endif; ?>
        <?php foreach ($stockBajo as $s): $pct = $s['stock_minimo'] > 0 ? min(100, round($s['stock'] / $s['stock_minimo'] * 100)) : 0; ?>
          <div class="item">
            <div class="flex-grow-1"><div class="d-flex justify-content-between"><b><?= e($s['nombre']) ?></b><small class="text-muted">Stock <b class="text-danger"><?= num($s['stock'], 0) ?></b> / mín. <?= num($s['stock_minimo'], 0) ?></small></div>
              <div class="progress mt-1"><div class="progress-bar bg-warning" style="width:<?= $pct ?>%;background:linear-gradient(90deg,#fbbf24,#fb923c)"></div></div></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php
$js = [
  'mes'   => ['l' => $chMesLbl, 'v' => $chMesVal],
  'd7'    => ['l' => $ch7Lbl, 'v' => $ch7Val],
  'esp'   => ['l' => array_column($esp, 'especie'), 'v' => array_map('intval', array_column($esp, 'n'))],
  'citas' => ['l' => array_column($cest, 'estado'), 'v' => array_map('intval', array_column($cest, 'n'))],
  'top'   => ['l' => array_map(fn($r) => mb_strimwidth($r["descripcion"], 0, 17, '…'), $top), 'v' => array_map('floatval', array_column($top, 't'))],
];
$extraScripts = '<script>const D=' . json_encode($js, JSON_UNESCAPED_UNICODE) . ';</script><script src="' . url('assets/js/dashboard.js') . '?v=' . APP_VERSION . '"></script>';
include __DIR__ . '/includes/footer.php';
