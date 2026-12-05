<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

$metodos = ['Efectivo', 'Tarjeta', 'Yape/Plin', 'Transferencia', 'Otro'];

/* Registrar abono */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pagar') {
    csrf_check();
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $v = qrow("SELECT * FROM ventas WHERE id=? AND estado='Pagada' FOR UPDATE", [(int)$_POST['venta_id']]);
        $monto = round((float)str_replace(',', '.', (string)($_POST['monto'] ?? 0)), 2);
        $met = in_array($_POST['metodo'] ?? '', $metodos, true) ? $_POST['metodo'] : 'Efectivo';
        if (!$v || (float)$v['saldo'] <= 0) throw new RuntimeException('La venta no tiene saldo pendiente.');
        if ($monto <= 0) throw new RuntimeException('Ingrese un monto mayor a cero.');
        if ($monto > (float)$v['saldo'] + 0.001) throw new RuntimeException('El monto supera el saldo pendiente (' . money($v['saldo']) . ').');
        q('INSERT INTO pagos_cliente (venta_id, fecha, monto, metodo_pago, observaciones, usuario_id) VALUES (?,NOW(),?,?,?,?)',
          [$v['id'], $monto, $met, mb_substr(trim((string)($_POST['obs'] ?? '')), 0, 250), user()['id']]);
        q('UPDATE ventas SET saldo = ROUND(saldo - ?, 2) WHERE id=?', [$monto, $v['id']]);
        $pdo->commit();
        audit('Cobró', 'Cuentas por cobrar', 'Venta ' . $v['numero'] . ' · abono ' . $monto . ' · ' . $met);
        flash('success', 'Abono de <b>' . money($monto) . '</b> registrado en la venta ' . e($v['numero']) . '.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('danger', e($e->getMessage()));
    }
    redirect('cobranzas.php');
}

$q = trim($_GET['q'] ?? '');
$params = []; $w = '';
if ($q !== '') { $w = ' AND (c.nombres LIKE ? OR v.numero LIKE ?)'; $params = ["%$q%", "%$q%"]; }
$deudas = qall("SELECT v.id, v.numero, v.fecha, v.total, v.saldo, c.nombres cliente, c.telefono, DATEDIFF(CURDATE(), DATE(v.fecha)) dias
                FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id
                WHERE v.estado='Pagada' AND v.saldo>0$w ORDER BY v.fecha", $params);
$totalPend = array_sum(array_column($deudas, 'saldo'));
$nClientes = count(array_unique(array_column($deudas, 'cliente')));
$venc30 = array_sum(array_map(fn($d) => $d['dias'] > 30 ? $d['saldo'] : 0, $deudas));
$cobHoy = (float)qval("SELECT IFNULL(SUM(monto),0) FROM pagos_cliente WHERE DATE(fecha)=CURDATE()");
$pagos = qall("SELECT p.*, v.numero, c.nombres cliente, u.nombre usuario FROM pagos_cliente p JOIN ventas v ON v.id=p.venta_id LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=p.usuario_id ORDER BY p.id DESC LIMIT 8");

$pageTitle = 'Cuentas por cobrar';
$pageSubtitle = 'Ventas a crédito y abonos de clientes';
include __DIR__ . '/includes/header.php';
?>
<div class="mod-hero" style="--a:#fbbf24;--b:#d97706"><div class="mh-ico"><i class="bi bi-hourglass-split"></i></div>
  <div class="mh-txt"><h2>Cuentas por cobrar</h2><p>Controle los saldos pendientes de sus clientes. Para vender a crédito elija «Crédito» en el Punto de venta.</p></div>
  <div class="mh-act"><span class="mh-count"><b><?= count($deudas) ?></b> pendiente<?= count($deudas) == 1 ? '' : 's' ?></span></div></div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-orange"><div class="kpi-ico"><i class="bi bi-hourglass-split"></i></div><div><div class="lbl">Total por cobrar</div><div class="val"><?= money($totalPend) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-blue"><div class="kpi-ico"><i class="bi bi-people-fill"></i></div><div><div class="lbl">Clientes con deuda</div><div class="val"><?= $nClientes ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-pink"><div class="kpi-ico"><i class="bi bi-exclamation-octagon-fill"></i></div><div><div class="lbl">Con más de 30 días</div><div class="val"><?= money($venc30) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-green"><div class="kpi-ico"><i class="bi bi-cash-coin"></i></div><div><div class="lbl">Cobrado hoy</div><div class="val"><?= money($cobHoy) ?></div></div></div></div>
</div>

<div class="vc-card mb-3">
  <form method="get" class="toolbar"><div class="search-box flex-grow-1"><i class="bi bi-search"></i><input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Buscar por cliente o N° de venta…"></div><button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button></form>
  <div class="table-responsive"><table class="table table-vc">
    <thead><tr><th>N° venta</th><th>Fecha</th><th>Cliente</th><th class="text-end">Total</th><th class="text-end">Abonado</th><th class="text-end">Saldo</th><th>Antigüedad</th><th class="text-end">Acciones</th></tr></thead>
    <tbody>
    <?php if (!$deudas): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-emoji-smile"></i>No hay cuentas pendientes</div></td></tr><?php endif; ?>
    <?php foreach ($deudas as $d):
        $wa = wa_link($d['telefono'], 'Hola ' . $d['cliente'] . ', le recordamos que tiene un saldo pendiente de ' . money($d['saldo']) . ' en ' . setting('empresa_nombre') . ' (venta ' . $d['numero'] . '). ¡Gracias!'); ?>
      <tr>
        <td><b class="text-primary"><?= e($d['numero']) ?></b></td>
        <td><?= fdate($d['fecha']) ?></td>
        <td><b><?= e($d['cliente'] ?: '—') ?></b><?= $d['telefono'] ? '<br><small class="text-muted">' . e($d['telefono']) . '</small>' : '' ?></td>
        <td class="text-end"><?= money($d['total']) ?></td>
        <td class="text-end text-success"><?= money($d['total'] - $d['saldo']) ?></td>
        <td class="text-end"><b class="text-danger"><?= money($d['saldo']) ?></b></td>
        <td><span class="badge-soft <?= $d['dias'] > 30 ? 'bs-danger' : ($d['dias'] > 15 ? 'bs-warning' : 'bs-success') ?>"><?= (int)$d['dias'] ?> día<?= $d['dias'] == 1 ? '' : 's' ?></span></td>
        <td class="text-end text-nowrap">
          <?php if ($wa): ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success" title="Recordar por WhatsApp"><i class="bi bi-whatsapp"></i></a><?php endif; ?>
          <a href="ticket.php?id=<?= (int)$d['id'] ?>" target="_blank" class="act-btn act-print" title="Ver ticket"><i class="bi bi-printer-fill"></i></a>
          <button class="btn btn-sm btn-primary" onclick='cobrar(<?= json_encode(['id' => (int)$d['id'], 'n' => $d['numero'], 'c' => $d['cliente'], 's' => (float)$d['saldo']], JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) ?>)'><i class="bi bi-cash-coin"></i> Cobrar</button>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<?php if ($pagos): ?>
<div class="vc-card"><div class="vc-card-h"><h5><span class="h-ico hi-green"><i class="bi bi-clock-history"></i></span>Últimos abonos</h5></div>
  <div class="table-responsive"><table class="table table-vc"><thead><tr><th>Fecha</th><th>Venta</th><th>Cliente</th><th>Método</th><th>Registró</th><th class="text-end">Monto</th></tr></thead><tbody>
  <?php foreach ($pagos as $p): ?><tr><td><?= fdatetime($p['fecha']) ?></td><td><b><?= e($p['numero']) ?></b></td><td><?= e($p['cliente'] ?: '—') ?></td><td><?= e($p['metodo_pago']) ?></td><td class="text-muted"><?= e($p['usuario'] ?: '—') ?></td><td class="text-end"><b class="text-success"><?= money($p['monto']) ?></b></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php endif; ?>

<div class="modal fade" id="mCobro" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="pagar"><input type="hidden" name="venta_id" id="cb_id">
  <div class="modal-header"><h5 class="modal-title"><i class="bi bi-cash-coin text-primary me-2"></i>Registrar abono</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-12"><div class="p-3 rounded-4" style="background:#eefaf8"><b id="cb_t"></b><div class="text-muted small">Saldo pendiente: <b class="text-danger" id="cb_s"></b></div></div></div>
    <div class="col-6"><label class="form-label">Monto a cobrar</label><div class="input-group"><span class="input-group-text"><?= e(setting('moneda_simbolo')) ?></span><input type="number" step="0.01" min="0.01" class="form-control" name="monto" id="cb_m" required></div></div>
    <div class="col-6"><label class="form-label">Método de pago</label><select class="form-select" name="metodo"><?php foreach ($metodos as $m) echo '<option>' . e($m) . '</option>'; ?></select></div>
    <div class="col-12"><label class="form-label">Observaciones</label><input class="form-control" name="obs" maxlength="250"></div>
  </div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Registrar abono</button></div>
</form></div></div>
<?php
$GLOBALS['extraScripts'] = ($GLOBALS['extraScripts'] ?? '') . '<script>function cobrar(d){document.getElementById("cb_id").value=d.id;document.getElementById("cb_t").textContent=d.n+" · "+(d.c||"");document.getElementById("cb_s").textContent=fmtMoney(d.s);var m=document.getElementById("cb_m");m.value=d.s.toFixed(2);m.max=d.s;new bootstrap.Modal(document.getElementById("mCobro")).show();}</script>';
include __DIR__ . '/includes/footer.php';
