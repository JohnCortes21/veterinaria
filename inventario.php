<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

/* Ajuste manual de stock (mermas, conteo físico, correcciones) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajuste') {
    csrf_check();
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $p = qrow("SELECT * FROM productos WHERE id=? AND tipo='Producto' FOR UPDATE", [(int)$_POST['producto_id']]);
        if (!$p) throw new RuntimeException('Producto no encontrado.');
        $nuevo = round((float)str_replace(',', '.', (string)($_POST['stock_nuevo'] ?? '')), 2);
        if ($_POST['stock_nuevo'] === '' || $nuevo < 0) throw new RuntimeException('Ingrese el stock real (mayor o igual a cero).');
        $motivo = trim((string)($_POST['motivo'] ?? '')) ?: 'Ajuste manual';
        $dif = round($nuevo - (float)$p['stock'], 2);
        if ($dif == 0) throw new RuntimeException('El stock indicado es igual al actual; no hay nada que ajustar.');
        q('UPDATE productos SET stock=? WHERE id=?', [$nuevo, $p['id']]);
        stock_move((int)$p['id'], 'Ajuste', $dif, $motivo);
        $pdo->commit();
        audit('Ajustó stock', 'Inventario', $p['nombre'] . ': ' . num($p['stock'], 2) . ' → ' . num($nuevo, 2) . ' · ' . $motivo);
        flash('success', 'Stock de <b>' . e($p['nombre']) . '</b> ajustado a ' . num($nuevo, 2) . '.');
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', e($e->getMessage())); }
    redirect('inventario.php' . (!empty($_POST['back_tab']) ? '?ver=' . urlencode($_POST['back_tab']) : ''));
}

$ver = ($_GET['ver'] ?? '') === 'kardex' ? 'kardex' : 'stock';
$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);
$est = $_GET['est'] ?? '';

$w = ["p.tipo='Producto'", 'p.activo=1']; $par = [];
if ($q !== '') { $w[] = '(p.nombre LIKE ? OR p.codigo LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; }
if ($cat) { $w[] = 'p.categoria_id = ?'; $par[] = $cat; }
if ($est === 'bajo') $w[] = 'p.stock <= p.stock_minimo';
if ($est === 'agotado') $w[] = 'p.stock <= 0';
if ($est === 'venc') $w[] = 'p.vencimiento IS NOT NULL AND p.vencimiento <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
$cond = implode(' AND ', $w);
$items = qall("SELECT p.*, c.nombre categoria FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id WHERE $cond ORDER BY p.nombre", $par);

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="inventario_' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Código', 'Producto', 'Categoría', 'Unidad', 'Stock', 'Stock mínimo', 'Costo', 'Precio venta', 'Valor costo', 'Valor venta', 'Vencimiento']);
    foreach ($items as $r) fputcsv($o, [$r['codigo'], $r['nombre'], $r['categoria'], $r['unidad'], $r['stock'], $r['stock_minimo'], $r['precio_compra'], $r['precio_venta'], round($r['stock'] * $r['precio_compra'], 2), round($r['stock'] * $r['precio_venta'], 2), $r['vencimiento']]);
    exit;
}

$vCosto = array_sum(array_map(fn($r) => $r['stock'] * $r['precio_compra'], $items));
$vVenta = array_sum(array_map(fn($r) => $r['stock'] * $r['precio_venta'], $items));
$nBajo = count(array_filter($items, fn($r) => $r['stock'] <= $r['stock_minimo']));
$cats = qall("SELECT id, nombre FROM categorias WHERE activo=1 ORDER BY nombre");

$movs = [];
if ($ver === 'kardex') {
    $pid = (int)($_GET['producto'] ?? 0);
    $d1 = $_GET['desde'] ?? date('Y-m-01'); $d2 = $_GET['hasta'] ?? date('Y-m-d');
    $mw = 'DATE(m.fecha) BETWEEN ? AND ?'; $mp = [$d1, $d2];
    if ($pid) { $mw .= ' AND m.producto_id=?'; $mp[] = $pid; }
    $movs = qall("SELECT m.*, p.nombre producto, p.unidad, u.nombre usuario FROM movimientos_stock m JOIN productos p ON p.id=m.producto_id LEFT JOIN usuarios u ON u.id=m.usuario_id WHERE $mw ORDER BY m.id DESC LIMIT 300", $mp);
    $prods = qall("SELECT id, nombre FROM productos WHERE tipo='Producto' ORDER BY nombre");
}

$pageTitle = 'Inventario y kardex';
$pageSubtitle = 'Existencias valorizadas y movimientos de stock';
include __DIR__ . '/includes/header.php';
$tipoCls = ['Compra' => 'bs-success', 'Venta' => 'bs-info', 'Anulación' => 'bs-warning', 'Ajuste' => 'bs-primary', 'Eliminación compra' => 'bs-danger'];
?>
<div class="mod-hero" style="--a:#34d399;--b:#047857"><div class="mh-ico"><i class="bi bi-clipboard-data-fill"></i></div>
  <div class="mh-txt"><h2>Inventario y kardex</h2><p>Valorización de existencias, ajustes por conteo físico y trazabilidad de cada entrada y salida.</p></div>
  <div class="mh-act no-print"><a class="btn btn-light fw-bold" href="?<?= e(http_build_query(array_merge($_GET, ['csv' => 1]))) ?>"><i class="bi bi-filetype-csv me-1"></i> Exportar CSV</a>
  <button class="btn btn-light fw-bold" onclick="window.print()"><i class="bi bi-printer me-1"></i> Imprimir</button></div></div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-blue"><div class="kpi-ico"><i class="bi bi-box-seam-fill"></i></div><div><div class="lbl">Productos</div><div class="val"><?= count($items) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-green"><div class="kpi-ico"><i class="bi bi-currency-exchange"></i></div><div><div class="lbl">Valor a costo</div><div class="val"><?= money($vCosto) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-teal"><div class="kpi-ico"><i class="bi bi-tag-fill"></i></div><div><div class="lbl">Valor a precio de venta</div><div class="val"><?= money($vVenta) ?></div></div></div></div>
  <div class="col-6 col-xl-3"><div class="vc-card kpi kpi-sm k-orange"><div class="kpi-ico"><i class="bi bi-exclamation-triangle-fill"></i></div><div><div class="lbl">Stock bajo / agotado</div><div class="val"><?= $nBajo ?></div></div></div></div>
</div>

<ul class="nav nav-pills mb-3 no-print">
  <li class="nav-item"><a class="nav-link <?= $ver === 'stock' ? 'active' : '' ?>" href="inventario.php"><i class="bi bi-boxes me-1"></i> Existencias</a></li>
  <li class="nav-item"><a class="nav-link <?= $ver === 'kardex' ? 'active' : '' ?>" href="?ver=kardex"><i class="bi bi-arrow-left-right me-1"></i> Kardex (movimientos)</a></li>
</ul>

<?php if ($ver === 'stock'): ?>
<div class="vc-card">
  <form method="get" class="toolbar no-print">
    <div class="search-box flex-grow-1"><i class="bi bi-search"></i><input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Buscar producto o código…"></div>
    <select name="cat" class="form-select w-auto" onchange="this.form.submit()"><option value="">Categoría: todas</option><?php foreach ($cats as $c) echo '<option value="' . $c['id'] . '"' . ($cat == $c['id'] ? ' selected' : '') . '>' . e($c['nombre']) . '</option>'; ?></select>
    <select name="est" class="form-select w-auto" onchange="this.form.submit()"><option value="">Estado: todos</option>
      <?php foreach (['bajo' => 'Stock bajo', 'agotado' => 'Agotados', 'venc' => 'Por vencer (30 d)'] as $k => $l) echo '<option value="' . $k . '"' . ($est === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select>
    <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button>
  </form>
  <div class="table-responsive"><table class="table table-vc">
    <thead><tr><th>Producto</th><th>Categoría</th><th class="text-end">Stock</th><th class="text-end">Mínimo</th><th class="text-end">Costo</th><th class="text-end">Valor costo</th><th class="text-end">Valor venta</th><th>Vence</th><th class="text-end no-print">Ajuste</th></tr></thead>
    <tbody>
    <?php if (!$items): ?><tr><td colspan="9"><div class="empty-state"><i class="bi bi-box-seam"></i>Sin productos</div></td></tr><?php endif; ?>
    <?php foreach ($items as $r): $low = $r['stock'] <= $r['stock_minimo']; ?>
      <tr>
        <td><b><?= e($r['nombre']) ?></b><?= $r['codigo'] ? '<br><small class="text-muted">' . e($r['codigo']) . '</small>' : '' ?></td>
        <td class="text-muted"><?= e($r['categoria'] ?: '—') ?></td>
        <td class="text-end"><span class="badge-soft <?= $r['stock'] <= 0 ? 'bs-danger' : ($low ? 'bs-warning' : 'bs-success') ?>"><?= num($r['stock'], 0) ?> <?= e($r['unidad']) ?></span></td>
        <td class="text-end text-muted"><?= num($r['stock_minimo'], 0) ?></td>
        <td class="text-end"><?= money($r['precio_compra']) ?></td>
        <td class="text-end"><b><?= money($r['stock'] * $r['precio_compra']) ?></b></td>
        <td class="text-end"><?= money($r['stock'] * $r['precio_venta']) ?></td>
        <td><?= $r['vencimiento'] ? due_badge($r['vencimiento']) : '—' ?></td>
        <td class="text-end no-print"><button class="act-btn act-edit" title="Ajustar stock" onclick='ajustar(<?= json_encode(['id' => (int)$r['id'], 'n' => $r['nombre'], 's' => (float)$r['stock']], JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) ?>)'><i class="bi bi-sliders"></i></button>
          <a class="act-btn act-view" title="Ver kardex" href="?ver=kardex&producto=<?= (int)$r['id'] ?>&desde=2000-01-01"><i class="bi bi-arrow-left-right"></i></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($items): ?><tfoot><tr style="background:#eaf8f6"><td colspan="5"><b>TOTAL</b></td><td class="text-end"><b><?= money($vCosto) ?></b></td><td class="text-end"><b><?= money($vVenta) ?></b></td><td colspan="2"></td></tr></tfoot><?php endif; ?>
  </table></div>
</div>
<?php else: ?>
<div class="vc-card">
  <form method="get" class="toolbar no-print"><input type="hidden" name="ver" value="kardex">
    <select name="producto" class="form-select w-auto" style="max-width:280px" onchange="this.form.submit()"><option value="">Todos los productos</option><?php foreach ($prods as $p) echo '<option value="' . $p['id'] . '"' . ($pid == $p['id'] ? ' selected' : '') . '>' . e($p['nombre']) . '</option>'; ?></select>
    <label class="small fw-bold">Desde</label><input type="date" name="desde" value="<?= e($d1) ?>" class="form-control w-auto">
    <label class="small fw-bold">Hasta</label><input type="date" name="hasta" value="<?= e($d2) ?>" class="form-control w-auto">
    <button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button>
  </form>
  <div class="table-responsive"><table class="table table-vc">
    <thead><tr><th>Fecha</th><th>Producto</th><th>Movimiento</th><th>Referencia</th><th class="text-end">Cantidad</th><th class="text-end">Stock final</th><th>Usuario</th></tr></thead>
    <tbody>
    <?php if (!$movs): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-arrow-left-right"></i>Sin movimientos en el período (se registran desde que se activó el kardex)</div></td></tr><?php endif; ?>
    <?php foreach ($movs as $m): ?>
      <tr><td><?= fdatetime($m['fecha']) ?></td><td><b><?= e($m['producto']) ?></b></td>
        <td><span class="badge-soft <?= $tipoCls[$m['tipo']] ?? 'bs-secondary' ?>"><?= e($m['tipo']) ?></span></td>
        <td class="text-muted"><?= e($m['referencia'] ?: '—') ?></td>
        <td class="text-end"><b class="<?= $m['cantidad'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= ($m['cantidad'] > 0 ? '+' : '') . num($m['cantidad'], 2) ?></b></td>
        <td class="text-end"><?= num($m['stock_final'], 2) ?></td><td class="text-muted"><?= e($m['usuario'] ?: '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php endif; ?>

<div class="modal fade" id="mAjuste" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="ajuste"><input type="hidden" name="producto_id" id="aj_id"><input type="hidden" name="back_tab" value="<?= e($ver === 'kardex' ? 'kardex' : '') ?>">
  <div class="modal-header"><h5 class="modal-title"><i class="bi bi-sliders text-primary me-2"></i>Ajustar stock</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-12"><div class="p-3 rounded-4" style="background:#eefaf8"><b id="aj_n"></b><div class="text-muted small">Stock actual en sistema: <b id="aj_s"></b></div></div></div>
    <div class="col-6"><label class="form-label">Stock real (conteo físico)</label><input type="number" step="0.01" min="0" class="form-control" name="stock_nuevo" id="aj_m" required></div>
    <div class="col-6"><label class="form-label">Motivo</label><select class="form-select" name="motivo"><option>Conteo físico</option><option>Merma / pérdida</option><option>Producto vencido</option><option>Producto dañado</option><option>Corrección de registro</option></select></div>
  </div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Guardar ajuste</button></div>
</form></div></div>
<?php
$GLOBALS['extraScripts'] = ($GLOBALS['extraScripts'] ?? '') . '<script>function ajustar(d){document.getElementById("aj_id").value=d.id;document.getElementById("aj_n").textContent=d.n;document.getElementById("aj_s").textContent=d.s;var m=document.getElementById("aj_m");m.value=d.s;new bootstrap.Modal(document.getElementById("mAjuste")).show();}</script>';
include __DIR__ . '/includes/footer.php';
