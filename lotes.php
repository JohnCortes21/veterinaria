<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";
$cfg = [
  'table' => 'lotes', 'title' => 'Lotes y vencimientos', 'single' => 'Lote', 'icon' => 'bi-calendar2-x', 'new_label' => 'Registrar lote', 'modal_size' => '',
  'desc' => 'Detalle del stock por lote y fecha de vencimiento. Las ventas descuentan primero el lote que vence antes (FEFO). Los lotes detallan el stock existente: no lo modifican.',
  'sql' => "SELECT l.*, p.nombre AS producto, p.codigo, p.unidad, IF(l.cantidad<=0,'Agotado',IF(l.vencimiento IS NULL,'Sin fecha',IF(l.vencimiento<CURDATE(),'Vencido',IF(l.vencimiento<=DATE_ADD(CURDATE(),INTERVAL 30 DAY),'Por vencer','Vigente')))) AS situacion FROM lotes l JOIN productos p ON p.id=l.producto_id",
  'search' => ['p.nombre', 'l.lote', 'p.codigo'], 'order' => '(l.cantidad<=0), (l.vencimiento IS NULL), l.vencimiento',
  'delete_roles' => [],
  'stats' => [
    ['label' => 'Lotes con existencias', 'sql' => "SELECT COUNT(*) FROM lotes WHERE cantidad>0", 'icon' => 'bi-boxes', 'color' => 'k-teal'],
    ['label' => 'Por vencer (30 días)', 'sql' => "SELECT COUNT(*) FROM lotes WHERE cantidad>0 AND vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)", 'icon' => 'bi-hourglass-split', 'color' => 'k-orange'],
    ['label' => 'Vencidos con stock', 'sql' => "SELECT COUNT(*) FROM lotes WHERE cantidad>0 AND vencimiento<CURDATE()", 'icon' => 'bi-exclamation-octagon-fill', 'color' => 'k-pink'],
    ['label' => 'Costo en riesgo (vencido/por vencer)', 'sql' => "SELECT IFNULL(SUM(l.cantidad*p.precio_compra),0) FROM lotes l JOIN productos p ON p.id=l.producto_id WHERE l.cantidad>0 AND l.vencimiento<=DATE_ADD(CURDATE(),INTERVAL 30 DAY)", 'icon' => 'bi-cash-stack', 'color' => 'k-violet', 'format' => 'money'],
  ],
  'filters' => [['name' => 'sit', 'label' => 'Situación', 'column' => 'l.id', 'options' => ['venc' => 'Vencidos', 'prox' => 'Por vencer (30 días)', 'vig' => 'Con existencias'], 'custom' => ['venc' => "l.cantidad>0 AND l.vencimiento<CURDATE()", 'prox' => "l.cantidad>0 AND l.vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)", 'vig' => "l.cantidad>0"]]],
  'columns' => [
    ['key' => 'producto', 'label' => 'Producto', 'type' => 'strong'],
    ['key' => 'lote', 'label' => 'Lote', 'type' => 'text'],
    ['key' => 'vencimiento', 'label' => 'Vence', 'render' => fn($r) => $r['vencimiento'] ? due_badge($r['vencimiento']) : '—'],
    ['key' => 'cantidad', 'label' => 'Disponible', 'render' => fn($r) => '<b>' . num($r['cantidad'], 2) . '</b> <span class="text-muted small">' . e($r['unidad']) . '</span>'],
    ['key' => 'cantidad_inicial', 'label' => 'Ingresó', 'type' => 'muted'],
    ['key' => 'situacion', 'label' => 'Situación', 'type' => 'badge', 'map' => ['Vigente' => 'success', 'Por vencer' => 'warning', 'Vencido' => 'danger', 'Agotado' => 'secondary', 'Sin fecha' => 'secondary']],
  ],
  'fields' => [
    ['name' => 'producto_id', 'label' => 'Producto', 'type' => 'fk', 'sql' => "SELECT id, CONCAT(nombre, IF(codigo IS NULL OR codigo='','',CONCAT(' · ',codigo))) AS label FROM productos WHERE tipo='Producto' AND activo=1 ORDER BY nombre", 'required' => true, 'col' => 12],
    ['name' => 'lote', 'label' => 'N° de lote', 'required' => true, 'col' => 4],
    ['name' => 'vencimiento', 'label' => 'Fecha de vencimiento', 'type' => 'date', 'col' => 4],
    ['name' => 'cantidad', 'label' => 'Cantidad disponible', 'type' => 'number', 'required' => true, 'col' => 4],
    ['name' => 'notas', 'label' => 'Notas', 'col' => 12],
  ],
  'before_save' => function (&$d, $id) { if (!$id) $d['cantidad_inicial'] = $d['cantidad'] ?? 0; return null; },
  'after_save' => function ($id, $d) { lotes_sync((int)qval('SELECT producto_id FROM lotes WHERE id=?', [$id])); },
  'before_delete' => function ($id) { $pid = (int)qval('SELECT producto_id FROM lotes WHERE id=?', [$id]); register_shutdown_function(fn() => lotes_sync($pid, true)); return null; },
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";
