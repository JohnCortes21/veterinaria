<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_logged()) redirect('login.php');
if (!has_role(['recepcion', 'cajero'])) { flash('danger', 'No tiene permisos para acceder a ese módulo.'); redirect('dashboard.php'); }

$r = $_GET['r'] ?? 'ventas';
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-01');
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
$dias = max(1, min(365, (int)($_GET['dias'] ?? 60)));
$cols = []; $rows = []; $totales = []; $titulo = ''; $sub = '';
$M = fn($v) => money($v);

switch ($r) {
case 'inventario':
    $titulo = 'Inventario valorizado'; $sub = 'Stock actual al ' . fdate(date('Y-m-d'));
    $cols = [['Código'], ['Producto'], ['Categoría'], ['Stock', 'r'], ['Costo', 'r'], ['Valor costo', 'r'], ['P. venta', 'r'], ['Valor venta', 'r']];
    $tc = $tv = 0;
    foreach (qall("SELECT p.*, IFNULL(c.nombre,'—') cat FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id WHERE p.tipo='Producto' AND p.activo=1 ORDER BY c.nombre, p.nombre") as $p) {
        $vc = $p['stock'] * $p['precio_compra']; $vv = $p['stock'] * $p['precio_venta']; $tc += $vc; $tv += $vv;
        $rows[] = [e($p['codigo']), e($p['nombre']), e($p['cat']), num($p['stock'], 2) . ' ' . e($p['unidad']), $M($p['precio_compra']), $M($vc), $M($p['precio_venta']), $M($vv)];
    }
    $totales = ['Productos' => count($rows), 'Valor a costo' => $M($tc), 'Valor a precio de venta' => $M($tv), 'Utilidad potencial' => $M($tv - $tc)]; break;
case 'vencimientos':
    $titulo = 'Productos por vencer'; $sub = 'Vencidos y que vencen en los próximos ' . $dias . ' días';
    $cols = [['Producto'], ['Lote'], ['Vence'], ['Situación'], ['Cantidad', 'r'], ['Costo en riesgo', 'r']]; $tot = 0;
    $lim = date('Y-m-d', strtotime("+$dias days"));
    $q = qall("SELECT p.nombre, l.lote, l.vencimiento v, l.cantidad, p.unidad, l.cantidad*p.precio_compra riesgo FROM lotes l JOIN productos p ON p.id=l.producto_id WHERE l.cantidad>0 AND l.vencimiento IS NOT NULL AND l.vencimiento<=?
        UNION ALL SELECT p.nombre, '—', p.vencimiento, p.stock, p.unidad, p.stock*p.precio_compra FROM productos p WHERE p.activo=1 AND p.tipo='Producto' AND p.stock>0 AND p.vencimiento IS NOT NULL AND p.vencimiento<=? AND NOT EXISTS (SELECT 1 FROM lotes l WHERE l.producto_id=p.id) ORDER BY v", [$lim, $lim]);
    foreach ($q as $x) { $tot += $x['riesgo']; $rows[] = [e($x['nombre']), e($x['lote']), fdate($x['v']), $x['v'] < date('Y-m-d') ? '<b style="color:#dc2626">Vencido</b>' : 'Por vencer', num($x['cantidad'], 2) . ' ' . e($x['unidad']), $M($x['riesgo'])]; }
    $totales = ['Registros' => count($rows), 'Costo en riesgo' => $M($tot)]; break;
case 'cobrar':
    $titulo = 'Cuentas por cobrar'; $sub = 'Saldos pendientes de clientes al ' . fdate(date('Y-m-d'));
    $cols = [['Cliente'], ['Teléfono'], ['Ventas a crédito', 'r'], ['Saldo pendiente', 'r'], ['Última venta']]; $tot = 0;
    foreach (qall("SELECT c.nombres, c.telefono, COUNT(*) n, SUM(v.saldo) s, MAX(v.fecha) f FROM ventas v JOIN clientes c ON c.id=v.cliente_id WHERE v.estado='Pagada' AND v.saldo>0 GROUP BY c.id ORDER BY s DESC") as $x) { $tot += $x['s']; $rows[] = [e($x['nombres']), e($x['telefono']), $x['n'], $M($x['s']), fdate($x['f'])]; }
    $totales = ['Clientes con deuda' => count($rows), 'Total por cobrar' => $M($tot)]; break;
case 'vacunas':
    $titulo = 'Vacunas y desparasitaciones pendientes'; $sub = 'Próximas dosis hasta los próximos ' . $dias . ' días (incluye vencidas)';
    $cols = [['Paciente'], ['Propietario'], ['Teléfono'], ['Tipo'], ['Detalle'], ['Próxima dosis']];
    $lim = date('Y-m-d', strtotime("+$dias days"));
    foreach (qall("SELECT m.nombre mascota, c.nombres, c.telefono, 'Vacuna' t, v.vacuna d, v.proxima_dosis f FROM vacunas v JOIN mascotas m ON m.id=v.mascota_id JOIN clientes c ON c.id=m.cliente_id WHERE m.activo=1 AND v.proxima_dosis IS NOT NULL AND v.proxima_dosis<=?
        UNION ALL SELECT m.nombre, c.nombres, c.telefono, 'Desparasitación', CONCAT(d.tipo, IFNULL(CONCAT(' · ', d.producto), '')), d.proxima_dosis FROM desparasitaciones d JOIN mascotas m ON m.id=d.mascota_id JOIN clientes c ON c.id=m.cliente_id WHERE m.activo=1 AND d.proxima_dosis IS NOT NULL AND d.proxima_dosis<=? ORDER BY f", [$lim, $lim]) as $x)
        $rows[] = [e($x['mascota']), e($x['nombres']), e($x['telefono']), $x['t'], e($x['d']), ($x['f'] < date('Y-m-d') ? '<b style="color:#dc2626">' . fdate($x['f']) . '</b>' : fdate($x['f']))];
    $totales = ['Pendientes' => count($rows)]; break;
default:
    $r = 'ventas'; $titulo = 'Ventas del período'; $sub = 'Del ' . fdate($desde) . ' al ' . fdate($hasta);
    $cols = [['N° venta'], ['Fecha'], ['Cliente'], ['Pago'], ['Descuento', 'r'], ['Total', 'r'], ['Estado']]; $tot = 0; $n = 0;
    foreach (qall("SELECT v.*, c.nombres FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id WHERE DATE(v.fecha) BETWEEN ? AND ? ORDER BY v.fecha", [$desde, $hasta]) as $x) {
        if ($x['estado'] === 'Pagada') { $tot += $x['total']; $n++; }
        $rows[] = [e($x['numero']), fdatetime($x['fecha']), e($x['nombres'] ?: 'Público general'), e($x['metodo_pago']), $M($x['descuento']), $M($x['total']), $x['estado'] === 'Pagada' ? 'Pagada' : '<span style="color:#dc2626">Anulada</span>'];
    }
    $totales = ['Ventas pagadas' => $n, 'Total vendido' => $M($tot), 'Ticket promedio' => $M($n ? $tot / $n : 0)];
}
audit('Imprimió', 'Reportes', $titulo);
$emp = setting('empresa_nombre', APP_NAME); $logo = logo_url();
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · <?= e($emp) ?></title>
<style>
*{box-sizing:border-box}body{font-family:'Segoe UI',Arial,sans-serif;color:#1f2d3d;margin:0;background:#eef3f6;font-size:12.5px}
.bar{position:sticky;top:0;background:#0d9488;color:#fff;padding:10px 20px;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.bar a,.bar button,.bar select,.bar input{background:#fff;color:#0d9488;border:0;border-radius:8px;padding:6px 12px;font-weight:700;text-decoration:none;cursor:pointer;font-size:12.5px}
.bar label{font-size:12px}.bar .sp{flex:1}
.page{max-width:1000px;margin:18px auto;background:#fff;padding:30px 36px;border-radius:12px;box-shadow:0 6px 24px rgba(40,80,120,.1)}
.head{display:flex;align-items:center;gap:16px;border-bottom:3px solid #14b8a6;padding-bottom:12px;margin-bottom:16px}
.head img{height:56px;max-width:140px;object-fit:contain}.head .t{flex:1}.head h1{margin:0;font-size:20px;color:#0f3d46}.head p{margin:2px 0 0;color:#6b7c90}
.head .d{text-align:right;color:#6b7c90;font-size:11.5px}
h2{font-size:16px;margin:0 0 2px;color:#0d9488}.sub{color:#6b7c90;margin-bottom:12px}
table{width:100%;border-collapse:collapse}th{background:#0d9488;color:#fff;text-align:left;padding:7px 8px;font-size:11.5px}td{padding:6px 8px;border-bottom:1px solid #e6edf4}
tr:nth-child(even) td{background:#f5fbfa}.r{text-align:right}th.r{text-align:right}
.tot{display:flex;gap:12px;flex-wrap:wrap;margin-top:16px}.tot div{flex:1;min-width:150px;background:#e6f8f5;border-radius:10px;padding:10px 14px}.tot b{display:block;font-size:16px;color:#0f3d46}.tot span{color:#6b7c90;font-size:11px}
.sign{display:flex;gap:40px;margin-top:60px;text-align:center;color:#6b7c90}.sign div{flex:1;border-top:1px solid #9fb0c0;padding-top:4px}
.empty{text-align:center;color:#6b7c90;padding:30px}
@media print{body{background:#fff}.bar{display:none}.page{box-shadow:none;margin:0;max-width:none;padding:0;border-radius:0}tr{page-break-inside:avoid}th{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head><body>
<form class="bar" method="get"><a href="<?= url('reportes.php') ?>">&larr; Volver</a>
  <select name="r" onchange="this.form.submit()"><?php foreach (['ventas' => 'Ventas del período', 'inventario' => 'Inventario valorizado', 'vencimientos' => 'Productos por vencer', 'cobrar' => 'Cuentas por cobrar', 'vacunas' => 'Vacunas pendientes'] as $k => $v): ?><option value="<?= $k ?>" <?= $k === $r ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
  <?php if ($r === 'ventas'): ?><label>Del <input type="date" name="desde" value="<?= e($desde) ?>"></label><label>al <input type="date" name="hasta" value="<?= e($hasta) ?>"></label><button>Aplicar</button><?php endif; ?>
  <?php if (in_array($r, ['vencimientos', 'vacunas'], true)): ?><label>Días <input type="number" name="dias" value="<?= $dias ?>" min="1" max="365" style="width:70px"></label><button>Aplicar</button><?php endif; ?>
  <span class="sp"></span><button type="button" onclick="window.print()">Imprimir / Guardar PDF</button></form>
<div class="page">
  <div class="head"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php endif; ?><div class="t"><h1><?= e($emp) ?></h1><p><?= e(setting('empresa_direccion', '')) ?> <?= setting('empresa_telefono') ? ' · Tel. ' . e(setting('empresa_telefono')) : '' ?></p></div><div class="d">Emitido: <?= fdatetime(date('Y-m-d H:i:s')) ?><br>Por: <?= e(user()['nombre']) ?></div></div>
  <h2><?= e($titulo) ?></h2><div class="sub"><?= e($sub) ?></div>
  <?php if (!$rows): ?><div class="empty">No hay registros para mostrar.</div><?php else: ?>
  <table><thead><tr><?php foreach ($cols as $c): ?><th class="<?= $c[1] ?? '' ?>"><?= e($c[0]) ?></th><?php endforeach; ?></tr></thead><tbody>
  <?php foreach ($rows as $row): ?><tr><?php foreach ($row as $i => $v): ?><td class="<?= $cols[$i][1] ?? '' ?>"><?= $v ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table><?php endif; ?>
  <div class="tot"><?php foreach ($totales as $k => $v): ?><div><span><?= e($k) ?></span><b><?= $v ?></b></div><?php endforeach; ?></div>
  <div class="sign"><div>Elaborado por</div><div>Revisado por</div></div>
</div></body></html>
