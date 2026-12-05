<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'desparasitaciones', 'title' => 'Desparasitación', 'single' => 'Desparasitación', 'icon' => 'bi-bug-fill', 'new_label' => 'Nueva aplicación',
  'sql' => "SELECT d.*, m.nombre AS mascota, m.especie, m.foto, cl.nombres AS cliente, cl.telefono
            FROM desparasitaciones d JOIN mascotas m ON m.id=d.mascota_id JOIN clientes cl ON cl.id=m.cliente_id",
  'search' => ['m.nombre', 'cl.nombres', 'd.producto'], 'search_placeholder' => 'Buscar por paciente, cliente o producto…',
  'order' => "(d.proxima_dosis IS NULL), d.proxima_dosis ASC",
  'stats' => [
    ['label' => 'Aplicaciones (mes)', 'sql' => "SELECT COUNT(*) FROM desparasitaciones WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-bug-fill', 'color' => 'k-violet'],
    ['label' => 'Vencidas', 'sql' => "SELECT COUNT(*) FROM desparasitaciones WHERE proxima_dosis < CURDATE()", 'icon' => 'bi-exclamation-octagon-fill', 'color' => 'k-pink'],
    ['label' => 'Próximos 15 días', 'sql' => "SELECT COUNT(*) FROM desparasitaciones WHERE proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)", 'icon' => 'bi-bell-fill', 'color' => 'k-orange'],
  ],
  'filters' => [['name' => 'tipo', 'label' => 'Tipo', 'column' => 'd.tipo', 'options' => ['Interna', 'Externa', 'Ambas']]],
  'columns' => [
    ['key' => 'mascota', 'label' => 'Paciente', 'render' => fn($r) => pet_cell($r)],
    ['key' => 'tipo', 'label' => 'Tipo', 'type' => 'badge', 'map' => ['Interna' => 'info', 'Externa' => 'violet', 'Ambas' => 'primary']],
    ['key' => 'producto', 'label' => 'Producto', 'type' => 'strong'],
    ['key' => 'fecha', 'label' => 'Aplicada', 'type' => 'date'],
    ['key' => 'peso', 'label' => 'Peso', 'render' => fn($r) => $r['peso'] !== null ? num($r['peso'], 1) . ' kg' : '—'],
    ['key' => 'proxima_dosis', 'label' => 'Próxima dosis', 'render' => fn($r) => due_badge($r['proxima_dosis'])],
  ],
  'fields' => [
    ['name' => 'mascota_id', 'label' => 'Paciente', 'type' => 'fk', 'sql' => pet_options_sql(), 'required' => true, 'col' => 12],
    ['name' => 'tipo', 'label' => 'Tipo', 'type' => 'select', 'options' => ['Interna', 'Externa', 'Ambas'], 'required' => true, 'col' => 4],
    ['name' => 'producto', 'label' => 'Producto utilizado', 'required' => true, 'col' => 8],
    ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'proxima_dosis', 'label' => 'Próxima dosis', 'type' => 'date', 'col' => 4],
    ['name' => 'peso', 'label' => 'Peso (kg)', 'type' => 'number', 'step' => '0.01', 'col' => 4],
    ['name' => 'veterinario_id', 'label' => 'Veterinario', 'type' => 'fk', 'sql' => "SELECT id, nombre AS label FROM usuarios WHERE activo=1 AND rol IN ('admin','veterinario') ORDER BY nombre", 'col' => 12],
    ['name' => 'observaciones', 'label' => 'Observaciones', 'col' => 12],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

