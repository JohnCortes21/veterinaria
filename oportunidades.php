<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/crm.php';
$etapas = crm_etapas();
$origenes = ['Referido', 'Redes sociales', 'WhatsApp', 'Pasó por la clínica', 'Campaña', 'Página web', 'Otro'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $cid = (int)($_POST['cliente_id'] ?? 0);
            $titulo = trim((string)($_POST['titulo'] ?? ''));
            $etapa = $_POST['etapa'] ?? 'Nuevo';
            if (!$cid || $titulo === '' || !isset($etapas[$etapa])) throw new RuntimeException('Complete cliente, título y etapa.');
            $valor = round((float)str_replace(',', '.', (string)($_POST['valor'] ?? 0)), 2);
            $prob = max(0, min(100, (int)($_POST['probabilidad'] ?? $etapas[$etapa][0])));
            if (in_array($etapa, ['Ganado', 'Perdido'], true)) $prob = $etapas[$etapa][0];
            $fc = trim((string)($_POST['fecha_cierre'] ?? '')) ?: null;
            $resp = (int)($_POST['responsable_id'] ?? 0) ?: null;
            $orig = in_array($_POST['origen'] ?? '', $origenes, true) ? $_POST['origen'] : null;
            $notas = trim((string)($_POST['notas'] ?? '')) ?: null;
            $mp = $etapa === 'Perdido' ? (mb_substr(trim((string)($_POST['motivo_perdida'] ?? '')), 0, 150) ?: null) : null;
            if ($id) {
                q('UPDATE crm_oportunidades SET cliente_id=?, titulo=?, valor=?, etapa=?, probabilidad=?, fecha_cierre=?, origen=?, responsable_id=?, notas=?, motivo_perdida=? WHERE id=?',
                  [$cid, $titulo, $valor, $etapa, $prob, $fc, $orig, $resp, $notas, $mp, $id]);
            } else {
                q('INSERT INTO crm_oportunidades (cliente_id, titulo, valor, etapa, probabilidad, fecha_cierre, origen, responsable_id, notas, motivo_perdida) VALUES (?,?,?,?,?,?,?,?,?,?)',
                  [$cid, $titulo, $valor, $etapa, $prob, $fc, $orig, $resp ?: ($_SESSION['user']['id'] ?? null), $notas, $mp]);
            }
            audit($id ? 'Editó' : 'Creó', 'CRM · Oportunidades', $titulo);
            flash('success', $id ? 'Oportunidad actualizada.' : 'Oportunidad creada.');
        } elseif ($a === 'delete') {
            q('DELETE FROM crm_oportunidades WHERE id=?', [(int)$_POST['id']]);
            audit('Eliminó', 'CRM · Oportunidades', 'ID ' . (int)$_POST['id']);
            flash('success', 'Oportunidad eliminada.');
        }
    } catch (Throwable $e) { flash('danger', e($e->getMessage())); }
    redirect(crm_safe_back($_POST['back'] ?? '', 'oportunidades.php'));
}

$resp = (int)($_GET['resp'] ?? 0); $q = trim($_GET['q'] ?? '');
$w = ['1=1']; $par = [];
if ($resp) { $w[] = 'o.responsable_id=?'; $par[] = $resp; }
if ($q !== '') { $w[] = '(o.titulo LIKE ? OR c.nombres LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; }
$ops = qall("SELECT o.*, c.nombres cliente, u.nombre resp FROM crm_oportunidades o JOIN clientes c ON c.id=o.cliente_id LEFT JOIN usuarios u ON u.id=o.responsable_id WHERE " . implode(' AND ', $w) . " ORDER BY o.updated_at DESC", $par);
$por = array_fill_keys(array_keys($etapas), []);
foreach ($ops as $o) $por[$o['etapa']][] = $o;
$abiertas = array_merge($por['Nuevo'], $por['Contactado'], $por['Propuesta'], $por['Negociación']);
$vPipe = array_sum(array_column($abiertas, 'valor'));
$vPond = array_sum(array_map(fn($o) => $o['valor'] * $o['probabilidad'] / 100, $abiertas));
$nG = count($por['Ganado']); $nP = count($por['Perdido']);
$conv = ($nG + $nP) ? round($nG / ($nG + $nP) * 100) : null;
$clientes = qall('SELECT id, nombres FROM clientes WHERE activo=1 ORDER BY nombres');
$vets = qall("SELECT id, nombre FROM usuarios WHERE activo=1 ORDER BY nombre");

$pageTitle = 'Oportunidades';
$pageSubtitle = 'Pipeline comercial · arrastre las tarjetas entre etapas';
include __DIR__ . '/includes/header.php';
?>
<div class="mod-hero" style="--a:#a78bfa;--b:#6d28d9"><div class="mh-ico"><i class="bi bi-kanban-fill"></i></div>
  <div class="mh-txt"><h2>Pipeline de oportunidades</h2><p>Planes de salud, paquetes de vacunación, cirugías programadas, membresías… gestione cada negocio desde el primer contacto hasta el cierre.</p></div>
  <div class="mh-act"><button class="btn btn-light fw-bold" onclick="opNueva()"><i class="bi bi-plus-lg me-1"></i> Nueva oportunidad</button></div></div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-violet"><div class="kpi-ico"><i class="bi bi-funnel-fill"></i></div><div><div class="lbl">En el pipeline</div><div class="val"><?= money($vPipe) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-blue"><div class="kpi-ico"><i class="bi bi-graph-up-arrow"></i></div><div><div class="lbl">Valor ponderado</div><div class="val"><?= money($vPond) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-green"><div class="kpi-ico"><i class="bi bi-trophy-fill"></i></div><div><div class="lbl">Ganado</div><div class="val"><?= money(array_sum(array_column($por['Ganado'], 'valor'))) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-orange"><div class="kpi-ico"><i class="bi bi-percent"></i></div><div><div class="lbl">Tasa de conversión</div><div class="val"><?= $conv === null ? '—' : $conv . '%' ?></div></div></div></div>
</div>

<form method="get" class="vc-card toolbar mb-3">
  <div class="search-box flex-grow-1"><i class="bi bi-search"></i><input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Buscar oportunidad o cliente…"></div>
  <select name="resp" class="form-select w-auto" onchange="this.form.submit()"><option value="">Responsable: todos</option><?php foreach ($vets as $v) echo '<option value="' . $v['id'] . '"' . ($resp == $v['id'] ? ' selected' : '') . '>' . e($v['nombre']) . '</option>'; ?></select>
  <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button>
</form>

<div class="kanban" id="kanban">
<?php foreach ($etapas as $et => [$pr, $col, $ico, $bs]): $lista = $por[$et]; ?>
  <div class="kcol" data-etapa="<?= e($et) ?>" style="--c:<?= $col ?>">
    <div class="kcol-h"><b><i class="bi <?= $ico ?> me-1" style="color:<?= $col ?>"></i><?= e($et) ?> <span class="badge-soft <?= $bs ?>"><?= count($lista) ?></span></b><span class="kv"><?= money(array_sum(array_column($lista, 'valor'))) ?></span></div>
    <?php foreach ($lista as $o): $late = $o['fecha_cierre'] && $o['fecha_cierre'] < date('Y-m-d') && !in_array($et, ['Ganado', 'Perdido'], true); ?>
      <div class="kcard" draggable="true" data-id="<?= (int)$o['id'] ?>" style="--c:<?= $col ?>" ondblclick='opEditar(<?= e(json_encode($o, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)) ?>)'>
        <div class="d-flex justify-content-between align-items-start gap-2"><div class="kt"><?= e($o['titulo']) ?></div>
          <button class="act-btn act-edit" style="width:28px;height:28px" title="Editar" onclick='opEditar(<?= e(json_encode($o, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS)) ?>)'><i class="bi bi-pencil-fill"></i></button></div>
        <a href="cliente_ver.php?id=<?= (int)$o['cliente_id'] ?>" class="kc text-decoration-none"><i class="bi bi-person-fill"></i> <?= e($o['cliente']) ?></a>
        <div class="d-flex justify-content-between align-items-center mt-2"><span class="kval"><?= money($o['valor']) ?></span><span class="small text-muted"><?= (int)$o['probabilidad'] ?>%</span></div>
        <div class="prob mt-1"><i style="width:<?= (int)$o['probabilidad'] ?>%"></i></div>
        <div class="d-flex justify-content-between mt-2 small text-muted">
          <span class="<?= $late ? 'text-danger fw-bold' : '' ?>"><?= $o['fecha_cierre'] ? '<i class="bi bi-calendar-event"></i> ' . fdate($o['fecha_cierre']) : '' ?></span>
          <span><?= $o['resp'] ? '<i class="bi bi-person-badge"></i> ' . e(explode(' ', $o['resp'])[0]) : '' ?></span></div>
        <?php if ($et === 'Perdido' && $o['motivo_perdida']): ?><div class="small text-muted mt-1"><i class="bi bi-info-circle"></i> <?= e($o['motivo_perdida']) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
</div>

<div class="modal fade" id="mOp" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="op_id" value="0">
  <div class="modal-header"><h5 class="modal-title"><i class="bi bi-kanban-fill text-primary me-2"></i><span id="op_t">Nueva oportunidad</span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-md-6"><label class="form-label">Cliente *</label><select class="form-select" name="cliente_id" id="op_cliente" required><option value="">— Seleccione —</option><?php foreach ($clientes as $c) echo '<option value="' . $c['id'] . '">' . e($c['nombres']) . '</option>'; ?></select></div>
    <div class="col-md-6"><label class="form-label">Título *</label><input class="form-control" name="titulo" id="op_titulo" maxlength="150" required placeholder="Ej.: Plan anual de vacunación"></div>
    <div class="col-md-4"><label class="form-label">Valor estimado</label><div class="input-group"><span class="input-group-text"><?= e(setting('moneda_simbolo')) ?></span><input type="number" step="0.01" min="0" class="form-control" name="valor" id="op_valor" value="0"></div></div>
    <div class="col-md-4"><label class="form-label">Etapa</label><select class="form-select" name="etapa" id="op_etapa" onchange="opEtapa()"><?php foreach ($etapas as $k => $v) echo "<option>$k</option>"; ?></select></div>
    <div class="col-md-4"><label class="form-label">Probabilidad (%)</label><input type="number" min="0" max="100" class="form-control" name="probabilidad" id="op_prob" value="10"></div>
    <div class="col-md-4"><label class="form-label">Cierre estimado</label><input type="date" class="form-control" name="fecha_cierre" id="op_fecha"></div>
    <div class="col-md-4"><label class="form-label">Origen</label><select class="form-select" name="origen" id="op_origen"><option value="">—</option><?php foreach ($origenes as $o) echo "<option>$o</option>"; ?></select></div>
    <div class="col-md-4"><label class="form-label">Responsable</label><select class="form-select" name="responsable_id" id="op_resp"><option value="">—</option><?php foreach ($vets as $v) echo '<option value="' . $v['id'] . '">' . e($v['nombre']) . '</option>'; ?></select></div>
    <div class="col-12" id="op_mp_box" style="display:none"><label class="form-label">Motivo de pérdida</label><input class="form-control" name="motivo_perdida" id="op_mp" maxlength="150" placeholder="Precio, eligió otra clínica, sin respuesta…"></div>
    <div class="col-12"><label class="form-label">Notas</label><textarea class="form-control" name="notas" id="op_notas" rows="2"></textarea></div>
  </div></div>
  <div class="modal-footer justify-content-between"><button type="button" class="btn btn-outline-danger" id="op_del" style="display:none" onclick="opEliminar()"><i class="bi bi-trash3"></i> Eliminar</button>
    <div><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button> <button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Guardar</button></div></div>
</form>
<form method="post" id="op_delform" class="d-none"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" id="op_delid"></form>
</div></div>
<?php
$probs = json_encode(array_map(fn($v) => $v[0], $etapas));
$GLOBALS['extraScripts'] = ($GLOBALS['extraScripts'] ?? '') . '<script>const PROBS=' . $probs . ';</script><script src="' . url('assets/js/crm.js') . '?v=' . APP_VERSION . '"></script>';
include __DIR__ . '/includes/footer.php';
