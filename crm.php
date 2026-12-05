<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/crm.php';

/* Ajustes de segmentación (solo admin) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajustes') {
    csrf_check();
    if (has_role(['admin'])) {
        setting_save('crm_vip_monto', (string)max(0, (float)$_POST['vip']));
        setting_save('crm_riesgo_dias', (string)max(1, (int)$_POST['riesgo']));
        setting_save('crm_inactivo_dias', (string)max(2, (int)$_POST['inactivo']));
        audit('Editó', 'CRM', 'Parámetros de segmentación');
        flash('success', 'Parámetros de segmentación actualizados.');
    }
    redirect('crm.php');
}

$meta = crm_segmentos_meta();
$cli = crm_clientes();
$porSeg = array_fill_keys(array_keys($meta), 0);
foreach ($cli as $c) $porSeg[$c['segmento']]++;
$nuevosMes = (int)qval("SELECT COUNT(*) FROM clientes WHERE activo=1 AND YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())");
$enRiesgo = $porSeg['En riesgo'] + $porSeg['Inactivo'];
$etapas = crm_etapas();
$pipe = []; foreach ($etapas as $k => $_) $pipe[$k] = ['n' => 0, 'v' => 0.0];
foreach (qall("SELECT etapa, COUNT(*) n, SUM(valor) v FROM crm_oportunidades GROUP BY etapa") as $r) $pipe[$r['etapa']] = ['n' => (int)$r['n'], 'v' => (float)$r['v']];
$vAbierto = $pipe['Nuevo']['v'] + $pipe['Contactado']['v'] + $pipe['Propuesta']['v'] + $pipe['Negociación']['v'];
$ganMes = (float)qval("SELECT IFNULL(SUM(valor),0) FROM crm_oportunidades WHERE etapa='Ganado' AND YEAR(updated_at)=YEAR(CURDATE()) AND MONTH(updated_at)=MONTH(CURDATE())");
$tareas = qall("SELECT i.*, c.nombres cliente, c.telefono FROM crm_interacciones i JOIN clientes c ON c.id=i.cliente_id WHERE i.completada=0 AND i.proxima_fecha IS NOT NULL AND i.proxima_fecha <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) ORDER BY i.proxima_fecha LIMIT 6");
$nTareasHoy = (int)qval("SELECT COUNT(*) FROM crm_interacciones WHERE completada=0 AND proxima_fecha IS NOT NULL AND proxima_fecha <= CURDATE()");
$vips = array_slice(array_values(array_filter($cli, fn($c) => $c['total'] > 0)), 0);
usort($vips, fn($a, $b) => $b['total'] <=> $a['total']); $vips = array_slice($vips, 0, 5);
$riesgo = array_values(array_filter($cli, fn($c) => in_array($c['segmento'], ['En riesgo', 'Inactivo'], true) && $c['n'] > 0));
usort($riesgo, fn($a, $b) => $b['total'] <=> $a['total']); $riesgo = array_slice($riesgo, 0, 5);
$cumples = qall("SELECT m.id, m.nombre, m.especie, m.foto, m.fecha_nacimiento, c.id cid, c.nombres cliente, c.telefono,
        TIMESTAMPDIFF(YEAR, m.fecha_nacimiento, CURDATE()) + 1 edad,
        DATEDIFF(DATE_ADD(m.fecha_nacimiento, INTERVAL TIMESTAMPDIFF(YEAR, m.fecha_nacimiento, CURDATE()) + 1 YEAR), CURDATE()) falta0,
        DATEDIFF(DATE_ADD(m.fecha_nacimiento, INTERVAL TIMESTAMPDIFF(YEAR, m.fecha_nacimiento, CURDATE()) YEAR), CURDATE()) falta1
    FROM mascotas m JOIN clientes c ON c.id=m.cliente_id WHERE m.activo=1 AND m.fecha_nacimiento IS NOT NULL");
$prox = [];
foreach ($cumples as $m) { $d = $m['falta1'] >= 0 ? $m['falta1'] : $m['falta0']; $age = $m['falta1'] >= 0 ? $m['edad'] - 1 : $m['edad']; if ($d <= 14 && $age > 0) $prox[] = $m + ['dias' => $d, 'anios' => $age]; }
usort($prox, fn($a, $b) => $a['dias'] <=> $b['dias']);
// Clientes nuevos por mes (6 meses)
$nm = []; $mesesES = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
for ($i = 5; $i >= 0; $i--) { $t = strtotime("first day of -$i month"); $nm[date('Y-m', $t)] = [$mesesES[(int)date('n', $t)] . ' ' . date('y', $t), 0]; }
foreach (qall("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) n FROM clientes WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL 5 MONTH) GROUP BY ym") as $r) if (isset($nm[$r['ym']])) $nm[$r['ym']][1] = (int)$r['n'];

$js = ['seg' => ['l' => array_keys($porSeg), 'v' => array_values($porSeg), 'c' => array_map(fn($m) => $m[0], array_values($meta))],
       'pipe' => ['l' => array_keys($pipe), 'v' => array_map(fn($p) => $p['v'], array_values($pipe)), 'c' => array_map(fn($e) => $e[1], array_values($etapas))],
       'nm' => ['l' => array_column($nm, 0), 'v' => array_column($nm, 1)]];
$useCharts = true;
$pageTitle = 'Panel CRM';
$pageSubtitle = 'Relación con clientes, oportunidades y fidelización';
include __DIR__ . '/includes/header.php';
?>
<div class="mod-hero" style="--a:#2dd4bf;--b:#4f46e5"><div class="mh-ico"><i class="bi bi-bullseye"></i></div>
  <div class="mh-txt"><h2>CRM · Relación con clientes</h2><p>Conozca a sus clientes, anticípese a lo que necesitan y recupere a quienes dejaron de visitarlo.</p></div>
  <div class="mh-act"><a href="seguimientos.php" class="btn btn-light fw-bold"><i class="bi bi-telephone-forward-fill me-1"></i> Seguimientos <?php if ($nTareasHoy): ?><span class="badge bg-danger"><?= $nTareasHoy ?></span><?php endif; ?></a>
    <a href="oportunidades.php" class="btn btn-light fw-bold"><i class="bi bi-kanban-fill me-1"></i> Pipeline</a>
    <?php if (has_role(['admin'])): ?><button class="btn btn-light" title="Parámetros de segmentación" data-bs-toggle="modal" data-bs-target="#mAj"><i class="bi bi-gear-fill"></i></button><?php endif; ?></div></div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><a href="campanas.php" class="text-decoration-none"><div class="vc-card kpi k-teal"><div class="kpi-ico"><i class="bi bi-people-fill"></i></div><div><div class="lbl">Clientes activos</div><div class="val"><?= count($cli) ?></div><div class="sub"><?= $nuevosMes ?> nuevos este mes</div></div></div></a></div>
  <div class="col-6 col-xl-3"><a href="campanas.php?seg=En+riesgo" class="text-decoration-none"><div class="vc-card kpi k-orange"><div class="kpi-ico"><i class="bi bi-exclamation-triangle-fill"></i></div><div><div class="lbl">En riesgo / inactivos</div><div class="val"><?= $enRiesgo ?></div><div class="sub">Oportunidad de reactivar</div></div></div></a></div>
  <div class="col-6 col-xl-3"><a href="oportunidades.php" class="text-decoration-none"><div class="vc-card kpi k-violet"><div class="kpi-ico"><i class="bi bi-funnel-fill"></i></div><div><div class="lbl">Pipeline abierto</div><div class="val"><?= money($vAbierto) ?></div><div class="sub">Ganado del mes: <?= money($ganMes) ?></div></div></div></a></div>
  <div class="col-6 col-xl-3"><a href="seguimientos.php?tab=venc" class="text-decoration-none"><div class="vc-card kpi k-pink"><div class="kpi-ico"><i class="bi bi-alarm-fill"></i></div><div><div class="lbl">Seguimientos hoy/vencidos</div><div class="val"><?= $nTareasHoy ?></div><div class="sub">Acciones por realizar</div></div></div></a></div>
</div>

<div class="row g-3 mb-3">
<?php foreach ($meta as $nombre => [$col, $ico, $desc]): ?>
  <div class="col-6 col-md-4 col-xl-2"><a class="seg-card" style="--c:<?= $col ?>" href="campanas.php?seg=<?= urlencode($nombre) ?>">
    <div class="d-flex justify-content-between align-items-start"><span class="si"><i class="bi <?= $ico ?>"></i></span><span class="sn"><?= $porSeg[$nombre] ?></span></div>
    <div class="fw-bold mt-2"><?= e($nombre) ?></div><div class="small text-muted lh-sm"><?= e($desc) ?></div></a></div>
<?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-4"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-violet"><i class="bi bi-pie-chart-fill"></i></span>Clientes por segmento</h5></div><div class="vc-card-b"><div class="chart-box" style="height:280px"><canvas id="chSeg"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-orange"><i class="bi bi-funnel-fill"></i></span>Pipeline por etapa</h5></div><div class="vc-card-b"><div class="chart-box" style="height:280px"><canvas id="chPipe"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-teal"><i class="bi bi-person-plus-fill"></i></span>Clientes nuevos por mes</h5></div><div class="vc-card-b"><div class="chart-box" style="height:280px"><canvas id="chNew"></canvas></div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-blue"><i class="bi bi-list-task"></i></span>Próximas acciones</h5><a href="seguimientos.php" class="small fw-bold text-decoration-none">Ver todas</a></div><div class="vc-card-b">
    <?php if (!$tareas): ?><div class="empty-state py-4"><i class="bi bi-emoji-smile"></i>Sin acciones pendientes</div><?php endif; ?>
    <?php foreach ($tareas as $t): [$ic, $cl] = crm_tipo_icon($t['tipo']); $late = $t['proxima_fecha'] < date('Y-m-d'); $hoy = $t['proxima_fecha'] === date('Y-m-d'); ?>
      <div class="task-row <?= $late ? 'late' : ($hoy ? 'today' : 'future') ?>"><span class="int-ico" style="background:<?= $cl ?>"><i class="bi <?= $ic ?>"></i></span>
        <div class="flex-grow-1 lh-sm"><a href="cliente_ver.php?id=<?= (int)$t['cliente_id'] ?>" class="fw-bold text-decoration-none"><?= e($t['cliente']) ?></a><br><small class="text-muted"><?= e($t['proxima_nota'] ?: $t['asunto']) ?></small></div>
        <span class="badge-soft <?= $late ? 'bs-danger' : ($hoy ? 'bs-warning' : 'bs-primary') ?>"><?= $late ? 'Vencida · ' : ($hoy ? 'Hoy' : '') ?><?= $hoy ? '' : fdate($t['proxima_fecha']) ?></span></div>
    <?php endforeach; ?></div></div></div>
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-pink"><i class="bi bi-gift-fill"></i></span>Cumpleaños de mascotas (14 días)</h5></div><div class="p-2">
    <?php if (!$prox): ?><div class="empty-state py-4"><i class="bi bi-balloon-heart"></i>No hay cumpleaños próximos</div><?php endif; ?>
    <?php foreach ($prox as $m):
        $msg = '¡Hola ' . $m['cliente'] . '! 🎂🐾 En ' . setting('empresa_nombre') . ' queremos saludar a ' . $m['nombre'] . ' por su cumpleaños ' . $m['anios'] . '. ¡Que lo celebren con mucha salud y cariño!';
        $wa = wa_link($m['telefono'], $msg); ?>
      <div class="sr-item"><?= pet_ava($m) ?><div class="lh-sm flex-grow-1"><b><?= e($m['nombre']) ?></b> <span class="badge-soft bs-pink"><?= (int)$m['anios'] ?> año<?= $m['anios'] == 1 ? '' : 's' ?></span><br><small class="text-muted"><?= e($m['cliente']) ?> · <?= $m['dias'] == 0 ? '<b class="text-danger">¡Hoy!</b>' : 'en ' . (int)$m['dias'] . ' día' . ($m['dias'] == 1 ? '' : 's') ?></small></div>
        <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success" onclick="crmLog(<?= (int)$m['cid'] ?>,'Saludo de cumpleaños: <?= e(addslashes($m['nombre'])) ?>')"><i class="bi bi-whatsapp"></i></a><?php endif; ?></div>
    <?php endforeach; ?></div></div></div>
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-green"><i class="bi bi-trophy-fill"></i></span>Mejores clientes</h5></div><div class="p-2">
    <?php foreach ($vips as $c): ?><a class="sr-item" href="cliente_ver.php?id=<?= (int)$c['id'] ?>"><span class="sr-ico" style="background:linear-gradient(135deg,#fbbf24,#f59e0b)"><i class="bi bi-person-fill"></i></span>
      <div class="lh-sm flex-grow-1"><b><?= e($c['nombres']) ?></b> <?= crm_seg_badge($c['segmento']) ?><br><small class="text-muted"><?= $c['n'] ?> compra<?= $c['n'] == 1 ? '' : 's' ?> · última hace <?= (int)$c['dias'] ?> d</small></div><b class="text-success"><?= money($c['total']) ?></b></a><?php endforeach; ?>
    <?php if (!$vips): ?><div class="empty-state py-4"><i class="bi bi-people"></i>Aún no hay compras de clientes</div><?php endif; ?></div></div></div>
  <div class="col-xl-6"><div class="vc-card h-100"><div class="vc-card-h"><h5><span class="h-ico hi-orange"><i class="bi bi-arrow-repeat"></i></span>Clientes por reactivar</h5><a href="campanas.php?seg=En+riesgo" class="small fw-bold text-decoration-none">Ver campaña</a></div><div class="p-2">
    <?php foreach ($riesgo as $c): $wa = wa_link($c['telefono'], strtr(crm_segmentos_meta()[$c['segmento']][3], ['{cliente}' => $c['nombres'], '{empresa}' => setting('empresa_nombre')])); ?>
      <div class="sr-item"><span class="sr-ico" style="background:linear-gradient(135deg,#fb923c,#ea580c)"><i class="bi bi-person-fill"></i></span>
        <div class="lh-sm flex-grow-1"><a class="fw-bold text-decoration-none" href="cliente_ver.php?id=<?= (int)$c['id'] ?>"><?= e($c['nombres']) ?></a> <?= crm_seg_badge($c['segmento']) ?><br><small class="text-muted">Última compra hace <?= (int)$c['dias'] ?> días · <?= money($c['total']) ?> históricos</small></div>
        <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success" onclick="crmLog(<?= (int)$c['id'] ?>,'Reactivación: cliente <?= e($c['segmento']) ?>')"><i class="bi bi-whatsapp"></i></a><?php endif; ?></div>
    <?php endforeach; ?>
    <?php if (!$riesgo): ?><div class="empty-state py-4"><i class="bi bi-emoji-smile"></i>No hay clientes por reactivar</div><?php endif; ?></div></div></div>
</div>

<?php if (has_role(['admin'])): ?>
<div class="modal fade" id="mAj" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="ajustes">
  <div class="modal-header"><h5 class="modal-title"><i class="bi bi-gear-fill text-primary me-2"></i>Parámetros de segmentación</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-12"><label class="form-label">Monto de compras para ser VIP</label><div class="input-group"><span class="input-group-text"><?= e(setting('moneda_simbolo')) ?></span><input type="number" min="0" step="1" name="vip" class="form-control" value="<?= e(setting('crm_vip_monto', 1500)) ?>"></div></div>
    <div class="col-6"><label class="form-label">Días para «En riesgo»</label><input type="number" min="1" name="riesgo" class="form-control" value="<?= (int)setting('crm_riesgo_dias', 60) ?>"></div>
    <div class="col-6"><label class="form-label">Días para «Inactivo»</label><input type="number" min="2" name="inactivo" class="form-control" value="<?= (int)setting('crm_inactivo_dias', 120) ?>"></div>
  </div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div></form></div></div>
<?php endif; ?>
<?php
$GLOBALS['extraScripts'] = ($GLOBALS['extraScripts'] ?? '') . '<script>const D=' . json_encode($js, JSON_UNESCAPED_UNICODE) . ';</script><script src="' . url('assets/js/crm_panel.js') . '?v=' . APP_VERSION . '"></script>';
include __DIR__ . '/includes/footer.php';
