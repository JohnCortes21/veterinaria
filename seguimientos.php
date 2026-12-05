<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/crm.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    $back = crm_safe_back($_POST['back'] ?? '', 'seguimientos.php');
    try {
        if ($a === 'add') {
            $cid = (int)($_POST['cliente_id'] ?? 0);
            if (!qval('SELECT COUNT(*) FROM clientes WHERE id=?', [$cid])) throw new RuntimeException('Seleccione un cliente.');
            $asunto = trim((string)($_POST['asunto'] ?? ''));
            if ($asunto === '') throw new RuntimeException('Escriba el asunto de la interacción.');
            $f = trim((string)($_POST['fecha'] ?? ''));
            $fecha = $f !== '' ? date('Y-m-d H:i:s', strtotime($f)) : null;
            $pf = trim((string)($_POST['proxima_fecha'] ?? ''));
            crm_add_interaccion($cid, $_POST['tipo'] ?? 'Nota', $asunto, trim((string)($_POST['detalle'] ?? '')), $pf !== '' ? $pf : null, trim((string)($_POST['proxima_nota'] ?? '')), (int)($_POST['oportunidad_id'] ?? 0) ?: null, $fecha);
            audit('Creó', 'CRM · Seguimiento', $asunto);
            flash('success', 'Interacción registrada' . ($pf !== '' ? ' y seguimiento programado para ' . fdate($pf) : '') . '.');
        } elseif ($a === 'done' || $a === 'reopen') {
            q('UPDATE crm_interacciones SET completada=? WHERE id=?', [$a === 'done' ? 1 : 0, (int)$_POST['id']]);
            flash('success', $a === 'done' ? 'Seguimiento completado.' : 'Seguimiento reabierto.');
        } elseif ($a === 'delete') {
            if (!has_role(['admin'])) throw new RuntimeException('Solo el administrador puede eliminar.');
            q('DELETE FROM crm_interacciones WHERE id=?', [(int)$_POST['id']]);
            audit('Eliminó', 'CRM · Seguimiento', 'ID ' . (int)$_POST['id']);
            flash('success', 'Registro eliminado.');
        }
    } catch (Throwable $e) { flash('danger', e($e->getMessage())); }
    redirect($back);
}

$tab = $_GET['tab'] ?? 'pend';
$cond = ['pend' => 'i.completada=0 AND i.proxima_fecha IS NOT NULL',
         'hoy'  => 'i.completada=0 AND i.proxima_fecha = CURDATE()',
         'venc' => 'i.completada=0 AND i.proxima_fecha < CURDATE()',
         'hist' => '1=1'][$tab] ?? '1=1';
$order = $tab === 'hist' ? 'i.fecha DESC, i.id DESC' : 'i.proxima_fecha, i.id';
$rows = qall("SELECT i.*, c.nombres cliente, c.telefono, u.nombre usuario FROM crm_interacciones i JOIN clientes c ON c.id=i.cliente_id LEFT JOIN usuarios u ON u.id=i.usuario_id WHERE $cond ORDER BY $order LIMIT 150");
$cnt = fn($w) => (int)qval("SELECT COUNT(*) FROM crm_interacciones i WHERE $w");
$nPend = $cnt($cond = 'i.completada=0 AND i.proxima_fecha IS NOT NULL'); $nHoy = $cnt('i.completada=0 AND i.proxima_fecha = CURDATE()');
$nVenc = $cnt('i.completada=0 AND i.proxima_fecha < CURDATE()'); $nHechos = $cnt('i.completada=1');
$clientes = qall('SELECT id, nombres FROM clientes WHERE activo=1 ORDER BY nombres');

$pageTitle = 'Seguimientos';
$pageSubtitle = 'Tareas e historial de contacto con clientes';
include __DIR__ . '/includes/header.php';
?>
<div class="mod-hero" style="--a:#38bdf8;--b:#4f46e5"><div class="mh-ico"><i class="bi bi-telephone-forward-fill"></i></div>
  <div class="mh-txt"><h2>Seguimientos</h2><p>Registre llamadas, mensajes y visitas, y programe la próxima acción para no perder ninguna oportunidad.</p></div>
  <div class="mh-act"><button class="btn btn-light fw-bold" onclick="nuevoSeg()"><i class="bi bi-plus-lg me-1"></i> Nueva interacción</button></div></div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-blue"><div class="kpi-ico"><i class="bi bi-list-task"></i></div><div><div class="lbl">Pendientes</div><div class="val"><?= $nPend ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-yellow"><div class="kpi-ico"><i class="bi bi-calendar-event"></i></div><div><div class="lbl">Para hoy</div><div class="val"><?= $nHoy ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-pink"><div class="kpi-ico"><i class="bi bi-alarm-fill"></i></div><div><div class="lbl">Vencidos</div><div class="val"><?= $nVenc ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-green"><div class="kpi-ico"><i class="bi bi-check2-circle"></i></div><div><div class="lbl">Completados</div><div class="val"><?= $nHechos ?></div></div></div></div>
</div>

<ul class="nav nav-pills mb-3">
  <?php foreach (['pend' => ['Pendientes', 'bi-list-task'], 'hoy' => ['Hoy', 'bi-calendar-event'], 'venc' => ['Vencidos', 'bi-alarm'], 'hist' => ['Historial', 'bi-clock-history']] as $k => [$l, $ic]): ?>
    <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="?tab=<?= $k ?>"><i class="bi <?= $ic ?> me-1"></i> <?= $l ?></a></li>
  <?php endforeach; ?>
</ul>

<?php if (!$rows): ?><div class="vc-card"><div class="empty-state"><i class="bi bi-emoji-smile"></i>No hay registros en esta vista</div></div><?php endif; ?>
<?php foreach ($rows as $r):
    [$ico, $col] = crm_tipo_icon($r['tipo']);
    $pend = $r['proxima_fecha'] && !$r['completada'];
    $cls = !$pend ? '' : ($r['proxima_fecha'] < date('Y-m-d') ? 'late' : ($r['proxima_fecha'] === date('Y-m-d') ? 'today' : 'future'));
    $wa = wa_link($r['telefono'], 'Hola ' . $r['cliente'] . ', le escribimos de ' . setting('empresa_nombre') . '. ' . ($r['proxima_nota'] ?: $r['asunto'])); ?>
  <div class="task-row <?= $cls ?>">
    <span class="int-ico" style="background:<?= $col ?>"><i class="bi <?= $ico ?>"></i></span>
    <div class="flex-grow-1 lh-sm">
      <a href="cliente_ver.php?id=<?= (int)$r['cliente_id'] ?>" class="fw-bold text-decoration-none"><?= e($r['cliente']) ?></a>
      <span class="text-muted small"> · <?= e($r['tipo']) ?> · <?= fdatetime($r['fecha']) ?><?= $r['usuario'] ? ' · ' . e($r['usuario']) : '' ?></span><br>
      <span><?= e($r['asunto']) ?></span><?php if ($r['detalle']): ?><div class="small text-muted"><?= e(mb_strimwidth($r['detalle'], 0, 140, '…')) ?></div><?php endif; ?>
      <?php if ($r['proxima_fecha']): ?><div class="mt-1"><span class="badge-soft <?= $r['completada'] ? 'bs-success' : ($cls === 'late' ? 'bs-danger' : ($cls === 'today' ? 'bs-warning' : 'bs-primary')) ?>"><i class="bi bi-arrow-return-right"></i> <?= $r['completada'] ? 'Completado' : 'Próxima acción' ?> · <?= fdate($r['proxima_fecha']) ?></span> <span class="small"><?= e($r['proxima_nota']) ?></span></div><?php endif; ?>
    </div>
    <div class="text-nowrap">
      <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success"><i class="bi bi-whatsapp"></i></a><?php endif; ?>
      <?php if ($r['proxima_fecha']): ?>
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $r['completada'] ? 'reopen' : 'done' ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="seguimientos.php?tab=<?= e($tab) ?>">
          <button class="btn btn-sm <?= $r['completada'] ? 'btn-light border' : 'btn-primary' ?>"><i class="bi bi-<?= $r['completada'] ? 'arrow-counterclockwise' : 'check2' ?>"></i> <?= $r['completada'] ? 'Reabrir' : 'Completar' ?></button></form>
      <?php endif; ?>
      <?php if (has_role(['admin'])): ?><form method="post" class="d-inline" data-confirm="¿Eliminar este registro?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="seguimientos.php?tab=<?= e($tab) ?>"><button class="act-btn act-del"><i class="bi bi-trash3-fill"></i></button></form><?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/crm_modal_seg.php'; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
