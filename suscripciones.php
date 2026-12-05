<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";
$cfg = [
  'table' => 'suscripciones', 'title' => 'Membresías', 'single' => 'Membresía', 'icon' => 'bi-award-fill', 'new_label' => 'Nueva membresía', 'modal_size' => '',
  'desc' => 'Pacientes afiliados a un plan de salud. Vea las que vencen pronto para renovarlas.',
  'sql' => "SELECT s.*, p.nombre AS plan, m.nombre AS mascota, c.nombres AS cliente, c.telefono, IF(s.estado='Cancelada','Cancelada',IF(s.fecha_fin<CURDATE(),'Vencida',IF(s.fecha_fin<=DATE_ADD(CURDATE(),INTERVAL 30 DAY),'Por vencer','Vigente'))) AS situacion FROM suscripciones s JOIN planes_salud p ON p.id=s.plan_id JOIN mascotas m ON m.id=s.mascota_id JOIN clientes c ON c.id=m.cliente_id",
  'search' => ['m.nombre', 'c.nombres', 'p.nombre'], 'order' => 's.fecha_fin',
  'delete_roles' => [],
  'stats' => [
    ['label' => 'Vigentes', 'sql' => "SELECT COUNT(*) FROM suscripciones WHERE estado='Activa' AND fecha_fin>=CURDATE()", 'icon' => 'bi-award-fill', 'color' => 'k-green', 'format' => 'int'],
    ['label' => 'Por vencer (30 días)', 'sql' => "SELECT COUNT(*) FROM suscripciones WHERE estado='Activa' AND fecha_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)", 'icon' => 'bi-hourglass-split', 'color' => 'k-orange', 'format' => 'int'],
    ['label' => 'Ingresos del año', 'sql' => "SELECT IFNULL(SUM(monto),0) FROM suscripciones WHERE estado<>'Cancelada' AND YEAR(fecha_inicio)=YEAR(CURDATE())", 'icon' => 'bi-cash-coin', 'color' => 'k-teal', 'format' => 'money'],
  ],
  'filters' => [['name' => 'est', 'label' => 'Estado', 'column' => 's.estado', 'options' => ['Activa', 'Cancelada']]],
  'columns' => [
    ['key' => 'mascota', 'label' => 'Paciente', 'type' => 'strong'],
    ['key' => 'cliente', 'label' => 'Propietario', 'type' => 'muted'],
    ['key' => 'plan', 'label' => 'Plan', 'type' => 'text'],
    ['key' => 'fecha_inicio', 'label' => 'Inicio', 'type' => 'date'],
    ['key' => 'fecha_fin', 'label' => 'Vence', 'type' => 'date'],
    ['key' => 'monto', 'label' => 'Monto', 'type' => 'money'],
    ['key' => 'situacion', 'label' => 'Situación', 'type' => 'badge', 'map' => ['Vigente' => 'success', 'Por vencer' => 'warning', 'Vencida' => 'danger', 'Cancelada' => 'secondary']],
  ],
  'fields' => [
    ['name' => 'mascota_id', 'label' => 'Paciente', 'type' => 'fk', 'sql' => pet_options_sql(), 'required' => true, 'col' => 12],
    ['name' => 'plan_id', 'label' => 'Plan', 'type' => 'fk', 'sql' => "SELECT id, CONCAT(nombre, ' · ', duracion_meses, ' meses') AS label FROM planes_salud WHERE activo=1 ORDER BY precio", 'required' => true, 'col' => 12],
    ['name' => 'fecha_inicio', 'label' => 'Inicio', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'fecha_fin', 'label' => 'Vence (auto si se deja igual al inicio)', 'type' => 'date', 'col' => 4],
    ['name' => 'monto', 'label' => 'Monto cobrado', 'type' => 'money', 'col' => 4],
    ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'options' => ['Activa', 'Cancelada'], 'default' => 'Activa', 'col' => 12],
    ['name' => 'observaciones', 'label' => 'Observaciones', 'col' => 12],
  ],
  'extra_insert' => fn() => ['usuario_id' => user()['id']],
];
/* Completa vencimiento y monto desde el plan si no se indicaron */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['plan_id']) && !empty($_POST['fecha_inicio'])) {
    $pl = qrow('SELECT * FROM planes_salud WHERE id=?', [(int)$_POST['plan_id']]);
    if ($pl) {
        if (empty($_POST['fecha_fin']) || $_POST['fecha_fin'] <= $_POST['fecha_inicio']) $_POST['fecha_fin'] = date('Y-m-d', strtotime($_POST['fecha_inicio'] . ' +' . (int)$pl['duracion_meses'] . ' months'));
        if (!isset($_POST['monto']) || $_POST['monto'] === '' || (float)$_POST['monto'] == 0) $_POST['monto'] = $pl['precio'];
    }
}
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";
