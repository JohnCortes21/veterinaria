<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'compras', 'title' => 'Compras', 'single' => 'Compra', 'icon' => 'bi-bag-plus-fill', 'new_label' => 'Registrar compra',
  'sql' => "SELECT c.*, p.razon_social AS proveedor, pr.nombre AS producto, pr.unidad FROM compras c LEFT JOIN proveedores p ON p.id=c.proveedor_id JOIN productos pr ON pr.id=c.producto_id",
  'search' => ['pr.nombre', 'p.razon_social', 'c.documento'], 'order' => 'c.fecha DESC, c.id DESC',
  'can_edit' => false, 'delete_roles' => ['recepcion'], 'modal_size' => '',
  'stats' => [
    ['label' => 'Compras del mes', 'sql' => "SELECT IFNULL(SUM(total),0) FROM compras WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-bag-check-fill', 'color' => 'k-violet', 'format' => 'money'],
    ['label' => 'Registros del mes', 'sql' => "SELECT COUNT(*) FROM compras WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-receipt', 'color' => 'k-blue'],
  ],
  'columns' => [
    ['key' => 'fecha', 'label' => 'Fecha', 'type' => 'date'],
    ['key' => 'producto', 'label' => 'Producto', 'type' => 'strong'],
    ['key' => 'proveedor', 'label' => 'Proveedor', 'type' => 'muted'],
    ['key' => 'documento', 'label' => 'Documento', 'type' => 'muted'],
    ['key' => 'cantidad', 'label' => 'Cantidad', 'render' => fn($r) => num($r['cantidad'], 0) . ' ' . e($r['unidad'])],
    ['key' => 'costo_unitario', 'label' => 'Costo unit.', 'type' => 'money'],
    ['key' => 'total', 'label' => 'Total', 'type' => 'money'],
  ],
  'fields' => [
    ['name' => 'producto_id', 'label' => 'Producto', 'type' => 'fk', 'sql' => "SELECT id, CONCAT(nombre, ' (stock ', stock, ')') AS label FROM productos WHERE tipo='Producto' AND activo=1 ORDER BY nombre", 'required' => true, 'col' => 12],
    ['name' => 'proveedor_id', 'label' => 'Proveedor', 'type' => 'fk', 'sql' => "SELECT id, razon_social AS label FROM proveedores WHERE activo=1 ORDER BY razon_social", 'col' => 12],
    ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 6],
    ['name' => 'documento', 'label' => 'N° de documento', 'col' => 6],
    ['name' => 'cantidad', 'label' => 'Cantidad', 'type' => 'number', 'step' => '0.01', 'min' => '0.01', 'required' => true, 'col' => 6],
    ['name' => 'costo_unitario', 'label' => 'Costo unitario', 'type' => 'money', 'required' => true, 'col' => 6],
    ['name' => 'lote', 'label' => 'N° de lote (opcional)', 'col' => 6],
    ['name' => 'vence', 'label' => 'Vencimiento del lote', 'type' => 'date', 'col' => 6],
    ['name' => 'observaciones', 'label' => 'Observaciones', 'col' => 12],
  ],
  'before_save' => function (&$d, $id) {
    if ((float)$d['cantidad'] <= 0) return 'La cantidad debe ser mayor a cero.';
    $d['total'] = round((float)$d['cantidad'] * (float)$d['costo_unitario'], 2);
    return null;
  },
  // La compra aumenta el stock y actualiza el precio de compra
  'after_save' => function ($id, $d, $isNew) {
    if ($isNew) q('UPDATE productos SET stock = stock + ?, precio_compra = ? WHERE id = ?', [$d['cantidad'], $d['costo_unitario'], $d['producto_id']]);
    if ($isNew) stock_move((int)$d['producto_id'], 'Compra', (float)$d['cantidad'], 'Compra ' . ($d['documento'] ?? ''));
    // Si indicó lote o vencimiento, se registra el lote automáticamente
    if ($isNew && (!empty($d['lote']) || !empty($d['vence']))) {
        q('INSERT INTO lotes (producto_id, lote, vencimiento, cantidad, cantidad_inicial, proveedor_id, compra_id) VALUES (?,?,?,?,?,?,?)',
          [$d['producto_id'], ($d['lote'] ?? '') !== '' ? $d['lote'] : 'S/N ' . date('dmy'), $d['vence'] ?: null, $d['cantidad'], $d['cantidad'], $d['proveedor_id'] ?: null, $id]);
        lotes_sync((int)$d['producto_id']);
    }
  },
  'before_delete' => function ($id) {
    $c = qrow('SELECT producto_id, cantidad FROM compras WHERE id=?', [$id]);
    if ($c) q('UPDATE productos SET stock = GREATEST(0, stock - ?) WHERE id=?', [$c['cantidad'], $c['producto_id']]);
    if ($c) { q('DELETE FROM lotes WHERE compra_id=?', [$id]); lotes_sync((int)$c['producto_id'], true); }
    if ($c) stock_move((int)$c['producto_id'], 'Eliminación compra', -(float)$c['cantidad'], 'Compra ID ' . $id);
    return null;
  },
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

