<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";
$cfg = [
  'table' => 'planes_salud', 'title' => 'Planes de salud', 'single' => 'Plan', 'icon' => 'bi-shield-plus', 'new_label' => 'Nuevo plan', 'modal_size' => '',
  'desc' => 'Planes de bienestar anual con beneficios y descuentos para fidelizar a sus pacientes.',
  'sql' => "SELECT p.*, (SELECT COUNT(*) FROM suscripciones s WHERE s.plan_id=p.id AND s.estado='Activa' AND s.fecha_fin>=CURDATE()) AS vigentes FROM planes_salud p",
  'search' => ['p.nombre', 'p.beneficios'], 'order' => 'p.precio',
  'delete_roles' => [],
  'stats' => [
    ['label' => 'Planes activos', 'sql' => "SELECT COUNT(*) FROM planes_salud WHERE activo=1", 'icon' => 'bi-shield-plus', 'color' => 'k-teal', 'format' => 'int'],
    ['label' => 'Membresías vigentes', 'sql' => "SELECT COUNT(*) FROM suscripciones WHERE estado='Activa' AND fecha_fin>=CURDATE()", 'icon' => 'bi-award-fill', 'color' => 'k-violet', 'format' => 'int'],
  ],
  'columns' => [
    ['key' => 'nombre', 'label' => 'Plan', 'type' => 'strong'],
    ['key' => 'precio', 'label' => 'Precio', 'type' => 'money'],
    ['key' => 'duracion_meses', 'label' => 'Meses', 'type' => 'muted'],
    ['key' => 'descuento', 'label' => '% Dscto.', 'type' => 'muted'],
    ['key' => 'vigentes', 'label' => 'Vigentes', 'type' => 'muted'],
    ['key' => 'activo', 'label' => 'Estado', 'type' => 'bool'],
  ],
  'fields' => [
    ['name' => 'nombre', 'label' => 'Nombre del plan', 'required' => true, 'col' => 12],
    ['name' => 'precio', 'label' => 'Precio', 'type' => 'money', 'required' => true, 'col' => 4],
    ['name' => 'duracion_meses', 'label' => 'Duración (meses)', 'type' => 'number', 'required' => true, 'default' => 12, 'col' => 4],
    ['name' => 'descuento', 'label' => '% descuento en servicios', 'type' => 'number', 'default' => 0, 'col' => 4],
    ['name' => 'beneficios', 'label' => 'Beneficios incluidos', 'type' => 'textarea', 'rows' => 4, 'col' => 12],
    ['name' => 'activo', 'label' => 'Plan activo', 'type' => 'checkbox', 'default' => 1, 'col' => 12],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";
