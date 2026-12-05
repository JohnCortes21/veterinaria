<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/menu.php';
require_once __DIR__ . '/includes/crm.php';
if (!is_logged()) redirect('login.php');
if (!item_visible(page_roles('clientes.php'))) { flash('danger', 'No tiene permisos.'); redirect('dashboard.php'); }

$esAuxiliar = user()['rol'] === 'auxiliar';
$id = (int)($_GET['id'] ?? 0);
$c = qrow('SELECT * FROM clientes WHERE id=?', [$id]);
if (!$c) { flash('danger', 'Cliente no encontrado.'); redirect('clientes.php'); }

$mascotas = qall('SELECT * FROM mascotas WHERE cliente_id=? ORDER BY nombre', [$id]);
$ventas   = $esAuxiliar ? [] : qall("SELECT * FROM ventas WHERE cliente_id=? ORDER BY fecha DESC LIMIT 30", [$id]);
$pagos    = $esAuxiliar ? [] : qall("SELECT p.*, v.numero FROM pagos_cliente p JOIN ventas v ON v.id=p.venta_id WHERE v.cliente_id=? ORDER BY p.fecha DESC LIMIT 15", [$id]);
$citas    = qall("SELECT ci.*, m.nombre mascota FROM citas ci JOIN mascotas m ON m.id=ci.mascota_id WHERE m.cliente_id=? ORDER BY ci.fecha DESC, ci.hora DESC LIMIT 8", [$id]);
$totalComp = $esAuxiliar ? 0 : (float)qval("SELECT IFNULL(SUM(total),0) FROM ventas WHERE cliente_id=? AND estado='Pagada'", [$id]);
$nComp     = $esAuxiliar ? 0 : (int)qval("SELECT COUNT(*) FROM ventas WHERE cliente_id=? AND estado='Pagada'", [$id]);
$saldo     = $esAuxiliar ? 0 : (float)qval("SELECT IFNULL(SUM(saldo),0) FROM ventas WHERE cliente_id=? AND estado='Pagada'", [$id]);
$ultima    = $esAuxiliar ? null : qval("SELECT MAX(fecha) FROM ventas WHERE cliente_id=? AND estado='Pagada'", [$id]);
$wa = wa_link($c['telefono']);
$seg = $esAuxiliar ? '' : crm_segmento_de($id);
$crmOn = item_visible(page_roles('seguimientos.php'));
$ints = $crmOn ? qall("SELECT i.*, u.nombre usuario FROM crm_interacciones i LEFT JOIN usuarios u ON u.id=i.usuario_id WHERE i.cliente_id=? ORDER BY i.fecha DESC, i.id DESC LIMIT 12", [$id]) : [];
$opps = $crmOn ? qall("SELECT * FROM crm_oportunidades WHERE cliente_id=? ORDER BY updated_at DESC LIMIT 6", [$id]) : [];
$etapasC = crm_etapas();
$waDeuda = !$esAuxiliar && $saldo > 0 ? wa_link($c['telefono'], 'Hola ' . $c['nombres'] . ', le recordamos que tiene un saldo pendiente de ' . money($saldo) . ' en ' . setting('empresa_nombre') . '. ¡Gracias!') : '';

$pageTitle = 'Cliente: ' . $c['nombres'];
$pageSubtitle = $esAuxiliar ? 'Datos de contacto, mascotas y citas' : 'Ficha, mascotas y estado de cuenta';
include __DIR__ . '/includes/header.php';
?>
<div class="vc-card p-4 mb-4">
  <div class="pet-hero">
    <div class="pet-photo" style="font-size:2.2rem;font-weight:800;color:#2563eb"><?= e(mb_strtoupper(mb_substr($c['nombres'], 0, 1))) ?></div>
    <div class="flex-grow-1">
      <h3 class="fw-bold mb-1"><?= e($c['nombres']) ?> <?php if (!$esAuxiliar): ?><span class="fs-6 align-middle"><?= crm_seg_badge($seg) ?></span><?php endif; ?> <?php if (!$c['activo']): ?><span class="badge-soft bs-secondary fs-6">Inactivo</span><?php endif; ?></h3>
      <div class="text-muted"><?= e($c['tipo_doc']) ?> <?= e($c['num_doc'] ?: '—') ?></div>
      <div class="mt-2 small">
        <?php if ($c['telefono']): ?><i class="bi bi-telephone"></i> <?= e($c['telefono']) ?> &nbsp;<?php endif; ?>
        <?php if ($c['email']): ?><i class="bi bi-envelope"></i> <?= e($c['email']) ?> &nbsp;<?php endif; ?>
        <?php if ($c['direccion']): ?><i class="bi bi-geo-alt"></i> <?= e($c['direccion']) ?><?php endif; ?>
      </div>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
      <?php if ($wa): ?><a class="btn btn-success" target="_blank" rel="noopener" href="<?= e($wa) ?>"><i class="bi bi-whatsapp"></i> WhatsApp</a><?php endif; ?>
      <a href="mascotas.php?nuevo=1&cliente_id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Mascota</a>
      <button class="btn btn-light border" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
    </div>
  </div>
  <?php if (!$esAuxiliar && $c['notas']): ?><div class="mt-3 small text-muted"><i class="bi bi-sticky"></i> <?= e($c['notas']) ?></div><?php endif; ?>
</div>

<?php if (!$esAuxiliar): ?>
<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-green"><div class="kpi-ico"><i class="bi bi-cash-coin"></i></div><div><div class="lbl">Total comprado</div><div class="val"><?= money($totalComp) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-blue"><div class="kpi-ico"><i class="bi bi-receipt"></i></div><div><div class="lbl">Compras</div><div class="val"><?= $nComp ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm <?= $saldo > 0 ? 'k-orange' : 'k-teal' ?>"><div class="kpi-ico"><i class="bi bi-hourglass-split"></i></div><div><div class="lbl">Saldo pendiente</div><div class="val"><?= money($saldo) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-violet"><div class="kpi-ico"><i class="bi bi-calendar-check"></i></div><div><div class="lbl">Última compra</div><div class="val" style="font-size:1.2rem"><?= $ultima ? fdate($ultima) : '—' ?></div></div></div></div>
</div>
<?php endif; ?>

<?php if ($crmOn): ?>
<div class="vc-card mb-3 no-print"><div class="vc-card-h"><h5><span class="h-ico hi-blue"><i class="bi bi-bullseye"></i></span>CRM · Seguimiento del cliente</h5>
  <div class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="oportunidades.php?q=<?= urlencode($c['nombres']) ?>"><i class="bi bi-kanban-fill"></i> Oportunidades</a>
  <button class="btn btn-sm btn-primary" onclick="nuevoSeg(<?= $id ?>)"><i class="bi bi-plus-lg"></i> Interacción</button></div></div>
  <div class="vc-card-b"><div class="row g-3">
    <div class="col-lg-7"><?php if (!$ints): ?><div class="empty-state py-3"><i class="bi bi-chat-dots"></i>Sin interacciones registradas</div><?php endif; ?>
      <?php foreach ($ints as $i): [$ic, $cl] = crm_tipo_icon($i['tipo']); ?>
        <div class="d-flex gap-2 mb-2"><span class="int-ico" style="background:<?= $cl ?>"><i class="bi <?= $ic ?>"></i></span>
          <div class="lh-sm"><b><?= e($i['asunto']) ?></b><br><small class="text-muted"><?= e($i['tipo']) ?> · <?= fdatetime($i['fecha']) ?><?= $i['usuario'] ? ' · ' . e($i['usuario']) : '' ?></small>
            <?php if ($i['detalle']): ?><div class="small"><?= e(mb_strimwidth($i['detalle'], 0, 160, '…')) ?></div><?php endif; ?>
            <?php if ($i['proxima_fecha'] && !$i['completada']): ?><span class="badge-soft bs-warning"><i class="bi bi-arrow-return-right"></i> <?= fdate($i['proxima_fecha']) ?> · <?= e($i['proxima_nota']) ?></span><?php endif; ?></div></div>
      <?php endforeach; ?></div>
    <div class="col-lg-5"><div class="fw-bold mb-2">Oportunidades</div>
      <?php if (!$opps): ?><div class="text-muted small">Sin oportunidades. Cree una desde el pipeline.</div><?php endif; ?>
      <?php foreach ($opps as $o): $e = $etapasC[$o['etapa']]; ?>
        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 mb-2" style="background:#f4fafb;border-left:4px solid <?= $e[1] ?>"><div class="lh-sm"><b><?= e($o['titulo']) ?></b><br><span class="badge-soft <?= $e[3] ?>"><?= e($o['etapa']) ?></span></div><b class="text-success"><?= money($o['valor']) ?></b></div>
      <?php endforeach; ?></div>
  </div></div></div>
<?php endif; ?>

<div class="row g-3">
  <div class="<?= $esAuxiliar ? 'col-12' : 'col-xl-5' ?>">
    <div class="vc-card mb-3"><div class="vc-card-h"><h5><span class="h-ico hi-orange"><i class="bi bi-suit-heart-fill"></i></span>Mascotas (<?= count($mascotas) ?>)</h5></div>
      <div class="p-2">
      <?php if (!$mascotas): ?><div class="empty-state py-4"><i class="bi bi-suit-heart"></i>Sin mascotas registradas</div><?php endif; ?>
      <?php foreach ($mascotas as $m): ?>
        <a class="sr-item" href="<?= $esAuxiliar ? 'mascotas.php?cliente=' . (int)$id : 'mascota_ver.php?id=' . (int)$m['id'] ?>"><?= pet_ava($m) ?>
          <div class="lh-sm"><b><?= e($m['nombre']) ?></b><br><small class="text-muted"><?= e($m['especie']) ?><?= $m['raza'] ? ' · ' . e($m['raza']) : '' ?> · <?= e(edad_texto($m['fecha_nacimiento'])) ?></small></div>
          <?php if (!$esAuxiliar): ?><i class="bi bi-chevron-right ms-auto text-muted"></i><?php endif; ?></a>
      <?php endforeach; ?></div></div>
    <div class="vc-card"><div class="vc-card-h"><h5><span class="h-ico hi-teal"><i class="bi bi-calendar-check-fill"></i></span>Citas recientes</h5></div>
      <div class="table-responsive"><table class="table table-vc"><tbody>
        <?php if (!$citas): ?><tr><td class="text-center text-muted py-3">Sin citas</td></tr><?php endif; ?>
        <?php foreach ($citas as $ci): ?><tr><td><b><?= fdate($ci['fecha']) ?></b> <?= ftime($ci['hora']) ?></td><td><?= e($ci['mascota']) ?></td><td><?= e($ci['tipo']) ?></td><td><?= estado_badge($ci['estado']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div></div>
  </div>
  <?php if (!$esAuxiliar): ?><div class="col-xl-7">
    <div class="vc-card mb-3"><div class="vc-card-h"><h5><span class="h-ico hi-green"><i class="bi bi-receipt"></i></span>Estado de cuenta · compras</h5>
      <?php if ($waDeuda): ?><a href="<?= e($waDeuda) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success no-print"><i class="bi bi-whatsapp"></i> Recordar deuda</a><?php endif; ?></div>
      <div class="table-responsive"><table class="table table-vc text-nowrap"><thead><tr><th>N°</th><th>Fecha</th><th>Pago</th><th class="text-end">Total</th><th class="text-end">Saldo</th><th>Estado</th><th></th></tr></thead><tbody>
        <?php if (!$ventas): ?><tr><td colspan="7" class="text-center text-muted py-4">Sin compras registradas</td></tr><?php endif; ?>
        <?php foreach ($ventas as $v): ?>
          <tr class="<?= $v['estado'] === 'Anulada' ? 'text-decoration-line-through text-muted' : '' ?>"><td><b class="text-primary"><?= e($v['numero']) ?></b></td><td><?= fdate($v['fecha']) ?></td><td><?= e($v['metodo_pago']) ?></td>
            <td class="text-end"><?= money($v['total']) ?></td><td class="text-end"><?= (float)$v['saldo'] > 0 ? '<b class="text-danger">' . money($v['saldo']) . '</b>' : '—' ?></td>
            <td><?= $v['estado'] === 'Anulada' ? '<span class="badge-soft bs-danger">Anulada</span>' : ((float)$v['saldo'] > 0 ? '<span class="badge-soft bs-warning">Por cobrar</span>' : '<span class="badge-soft bs-success">Pagada</span>') ?></td>
            <td class="text-end no-print"><a href="ticket.php?id=<?= (int)$v['id'] ?>" target="_blank" class="act-btn act-print"><i class="bi bi-printer-fill"></i></a></td></tr>
        <?php endforeach; ?>
      </tbody></table></div></div>
    <?php if ($pagos): ?>
    <div class="vc-card"><div class="vc-card-h"><h5><span class="h-ico hi-pink"><i class="bi bi-clock-history"></i></span>Abonos registrados</h5></div>
      <div class="table-responsive"><table class="table table-vc"><tbody>
        <?php foreach ($pagos as $p): ?><tr><td><?= fdatetime($p['fecha']) ?></td><td><b><?= e($p['numero']) ?></b></td><td><?= e($p['metodo_pago']) ?></td><td class="text-end"><b class="text-success"><?= money($p['monto']) ?></b></td></tr><?php endforeach; ?>
      </tbody></table></div></div>
    <?php endif; ?>
  </div><?php endif; ?>
</div>
<?php if ($crmOn) { $clientes = [['id' => $id, 'nombres' => $c['nombres']]]; $segClienteId = $id; $segBack = 'cliente_ver.php?id=' . $id; include __DIR__ . '/includes/crm_modal_seg.php'; } ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
