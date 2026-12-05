<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cats = ['Servicios', 'Planilla', 'Alquiler', 'Insumos', 'Mantenimiento', 'Impuestos', 'Otros'];
$cfg = [
  'table' => 'gastos', 'title' => 'Gastos', 'single' => 'Gasto', 'icon' => 'bi-wallet2', 'new_label' => 'Registrar gasto', 'modal_size' => '',
  'desc' => 'Gastos operativos del negocio: servicios, planilla, alquiler, insumos y más.',
  'sql' => "SELECT g.*, u.nombre AS usuario FROM gastos g LEFT JOIN usuarios u ON u.id=g.usuario_id",
  'search' => ['g.concepto', 'g.categoria', 'g.observaciones'], 'order' => 'g.fecha DESC, g.id DESC',
  'delete_roles' => ['recepcion', 'cajero'],
  'stats' => [
    ['label' => 'Gastos de hoy', 'sql' => "SELECT IFNULL(SUM(monto),0) FROM gastos WHERE fecha=CURDATE()", 'icon' => 'bi-wallet2', 'color' => 'k-orange', 'format' => 'money'],
    ['label' => 'Gastos del mes', 'sql' => "SELECT IFNULL(SUM(monto),0) FROM gastos WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-calendar-month', 'color' => 'k-pink', 'format' => 'money'],
    ['label' => 'Utilidad del mes (ventas − gastos − compras)', 'sql' => "SELECT (SELECT IFNULL(SUM(total),0) FROM ventas WHERE estado='Pagada' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())) - (SELECT IFNULL(SUM(monto),0) FROM gastos WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())) - (SELECT IFNULL(SUM(total),0) FROM compras WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE()))", 'icon' => 'bi-graph-up-arrow', 'color' => 'k-green', 'format' => 'money'],
  ],
  'filters' => [['name' => 'cat', 'label' => 'Categoría', 'column' => 'g.categoria', 'options' => $cats]],
  'columns' => [
    ['key' => 'fecha', 'label' => 'Fecha', 'type' => 'date'],
    ['key' => 'concepto', 'label' => 'Concepto', 'type' => 'strong'],
    ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'badge', 'map' => ['Servicios' => 'info', 'Planilla' => 'violet', 'Alquiler' => 'warning', 'Insumos' => 'primary', 'Mantenimiento' => 'secondary', 'Impuestos' => 'danger', 'Otros' => 'secondary']],
    ['key' => 'metodo_pago', 'label' => 'Pago', 'type' => 'muted'],
    ['key' => 'monto', 'label' => 'Monto', 'type' => 'money'],
    ['key' => 'usuario', 'label' => 'Registró', 'type' => 'muted'],
  ],
  'fields' => [
    ['name' => 'concepto', 'label' => 'Concepto', 'required' => true, 'col' => 12],
    ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'categoria', 'label' => 'Categoría', 'type' => 'select', 'options' => $cats, 'required' => true, 'col' => 4],
    ['name' => 'monto', 'label' => 'Monto', 'type' => 'money', 'required' => true, 'col' => 4],
    ['name' => 'metodo_pago', 'label' => 'Método de pago', 'type' => 'select', 'options' => ['Efectivo', 'Tarjeta', 'Yape/Plin', 'Transferencia', 'Otro'], 'required' => true, 'col' => 12],
    ['name' => 'observaciones', 'label' => 'Observaciones', 'col' => 12],
  ],
  'extra_insert' => fn() => ['usuario_id' => user()['id']],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

