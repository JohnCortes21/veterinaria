<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/crud.php';

$dias = max(1, min(90, (int)($_GET['dias'] ?? setting('dias_alerta_vacunas', 15))));
$tipo = $_GET['tipo'] ?? '';
$sql = "
 SELECT 'Vacuna' tipo, v.vacuna detalle, v.proxima_dosis fecha, m.id mid, m.nombre mascota, m.especie, cl.nombres cliente, cl.telefono
   FROM vacunas v JOIN mascotas m ON m.id=v.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
   WHERE v.proxima_dosis IS NOT NULL AND v.proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL $dias DAY) AND m.activo=1
     AND NOT EXISTS (SELECT 1 FROM vacunas v2 WHERE v2.mascota_id=v.mascota_id AND v2.vacuna=v.vacuna AND v2.fecha_aplicacion > v.fecha_aplicacion)
 UNION ALL
 SELECT 'Desparasitación', d.producto, d.proxima_dosis, m.id, m.nombre, m.especie, cl.nombres, cl.telefono
   FROM desparasitaciones d JOIN mascotas m ON m.id=d.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
   WHERE d.proxima_dosis IS NOT NULL AND d.proxima_dosis <= DATE_ADD(CURDATE(), INTERVAL $dias DAY) AND m.activo=1
     AND NOT EXISTS (SELECT 1 FROM desparasitaciones d2 WHERE d2.mascota_id=d.mascota_id AND d2.fecha > d.fecha)
 UNION ALL
 SELECT 'Control', c.motivo, c.proximo_control, m.id, m.nombre, m.especie, cl.nombres, cl.telefono
   FROM consultas c JOIN mascotas m ON m.id=c.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
   WHERE c.proximo_control IS NOT NULL AND c.proximo_control BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL $dias DAY) AND m.activo=1
 UNION ALL
 SELECT 'Cita', CONCAT(ci.tipo, ' a las ', TIME_FORMAT(ci.hora,'%H:%i')), ci.fecha, m.id, m.nombre, m.especie, cl.nombres, cl.telefono
   FROM citas ci JOIN mascotas m ON m.id=ci.mascota_id JOIN clientes cl ON cl.id=m.cliente_id
   WHERE ci.fecha BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL LEAST($dias, 7) DAY) AND ci.estado IN ('Programada','Confirmada')
 ORDER BY fecha";
$rows = qall($sql);
$cnt = ['Vacuna' => 0, 'Desparasitación' => 0, 'Control' => 0, 'Cita' => 0, 'venc' => 0];
foreach ($rows as $r) { $cnt[$r['tipo']]++; if (strtotime($r['fecha']) < strtotime('today')) $cnt['venc']++; }
if ($tipo) $rows = array_values(array_filter($rows, fn($r) => $r['tipo'] === $tipo));

function rec_msg(array $r): string {
    $f = fdate($r['fecha']);
    $vencida = strtotime($r['fecha']) < strtotime('today');
    switch ($r['tipo']) {
        case 'Vacuna': $d = ($vencida ? 'su vacuna ' : 'le corresponde la vacuna ') . $r['detalle'] . ' (' . ($vencida ? 'venció el ' : 'fecha: ') . $f . ')'; break;
        case 'Desparasitación': $d = 'toca la desparasitación con ' . $r['detalle'] . ' (' . $f . ')'; break;
        case 'Control': $d = 'tiene su control programado para el ' . $f; break;
        default: $d = 'tiene una cita el ' . $f . ' (' . $r['detalle'] . ')';
    }
    return wa_msg($d, $r['cliente'], $r['mascota']);
}

$pageTitle = 'Recordatorios';
$pageSubtitle = 'Contacte a sus clientes por WhatsApp con un clic';
include __DIR__ . '/includes/header.php';
?>
<div class="mod-hero" style="--a:#4ade80;--b:#15803d"><div class="mh-ico"><i class="bi bi-whatsapp"></i></div>
  <div class="mh-txt"><h2>Recordatorios a clientes</h2><p>Vacunas, desparasitaciones, controles y citas próximas. El mensaje se prepara solo; usted solo lo envía.</p></div>
  <div class="mh-act"><span class="mh-count"><b><?= count($rows) ?></b> pendientes</span><a href="empresa.php#sistema" class="btn btn-light fw-bold"><i class="bi bi-pencil-square me-1"></i> Editar plantilla</a></div></div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><a href="?tipo=Vacuna&dias=<?= $dias ?>" class="text-decoration-none"><div class="vc-card kpi kpi-sm k-blue"><div class="kpi-ico"><i class="bi bi-shield-plus"></i></div><div><div class="lbl">Vacunas</div><div class="val"><?= $cnt['Vacuna'] ?></div></div></div></a></div>
  <div class="col-6 col-xl-3"><a href="?tipo=Desparasitación&dias=<?= $dias ?>" class="text-decoration-none"><div class="vc-card kpi kpi-sm k-violet"><div class="kpi-ico"><i class="bi bi-bug-fill"></i></div><div><div class="lbl">Desparasitaciones</div><div class="val"><?= $cnt['Desparasitación'] ?></div></div></div></a></div>
  <div class="col-6 col-xl-3"><a href="?tipo=Control&dias=<?= $dias ?>" class="text-decoration-none"><div class="vc-card kpi kpi-sm k-teal"><div class="kpi-ico"><i class="bi bi-clipboard2-pulse-fill"></i></div><div><div class="lbl">Controles</div><div class="val"><?= $cnt['Control'] ?></div></div></div></a></div>
  <div class="col-6 col-xl-3"><a href="?tipo=Cita&dias=<?= $dias ?>" class="text-decoration-none"><div class="vc-card kpi kpi-sm k-orange"><div class="kpi-ico"><i class="bi bi-calendar-check-fill"></i></div><div><div class="lbl">Citas (próx. 7 días)</div><div class="val"><?= $cnt['Cita'] ?></div></div></div></a></div>
</div>

<div class="vc-card">
  <form class="toolbar" method="get">
    <b><i class="bi bi-funnel text-primary"></i> Ventana de días</b>
    <select name="dias" class="form-select w-auto" onchange="this.form.submit()"><?php foreach ([7, 15, 30, 60, 90] as $d): ?><option value="<?= $d ?>" <?= $dias == $d ? 'selected' : '' ?>>Próximos <?= $d ?> días</option><?php endforeach; ?></select>
    <select name="tipo" class="form-select w-auto" onchange="this.form.submit()"><option value="">Todos los tipos</option><?php foreach (['Vacuna', 'Desparasitación', 'Control', 'Cita'] as $t): ?><option <?= $tipo === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
    <?php if ($cnt['venc']): ?><span class="badge-soft bs-danger ms-auto"><?= $cnt['venc'] ?> vencidos</span><?php endif; ?>
  </form>
  <div class="table-responsive"><table class="table table-vc">
    <thead><tr><th>Tipo</th><th>Paciente</th><th>Detalle</th><th>Fecha</th><th>Cliente</th><th class="text-end">Contactar</th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-emoji-smile"></i>¡Todo al día! No hay recordatorios pendientes.</div></td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $wa = wa_link($r['telefono'], rec_msg($r)); ?>
      <tr>
        <td><?= crud_badge($r['tipo'], ['Vacuna' => 'info', 'Desparasitación' => 'violet', 'Control' => 'primary', 'Cita' => 'warning']) ?></td>
        <td><?= pet_cell(['mascota' => $r['mascota'], 'especie' => $r['especie'], 'mascota_id' => $r['mid']], 'mascota', '') ?></td>
        <td><?= e($r['detalle']) ?></td>
        <td><?= due_badge($r['fecha']) ?></td>
        <td><b><?= e($r['cliente']) ?></b><br><small class="text-muted"><?= e($r['telefono'] ?: 'Sin teléfono') ?></small></td>
        <td class="text-end text-nowrap">
          <?php if ($wa): ?><a target="_blank" href="<?= e($wa) ?>" class="btn btn-sm" style="background:#22c55e;color:#fff;border-radius:10px"><i class="bi bi-whatsapp"></i> WhatsApp</a>
          <a href="tel:<?= e(preg_replace('/\D+/', '', $r['telefono'])) ?>" class="act-btn act-view ms-1" title="Llamar"><i class="bi bi-telephone-fill"></i></a>
          <?php else: ?><span class="text-muted small">Sin teléfono</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
</div>
<?php
include __DIR__ . '/includes/footer.php';
