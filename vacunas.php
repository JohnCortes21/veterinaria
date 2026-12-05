<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'vacunas', 'title' => 'Vacunación', 'single' => 'Vacuna', 'icon' => 'bi-shield-plus', 'new_label' => 'Aplicar vacuna',
  'sql' => "SELECT v.*, m.nombre AS mascota, m.especie, m.foto, cl.nombres AS cliente, cl.telefono, u.nombre AS vet
            FROM vacunas v JOIN mascotas m ON m.id=v.mascota_id JOIN clientes cl ON cl.id=m.cliente_id LEFT JOIN usuarios u ON u.id=v.veterinario_id",
  'search' => ['m.nombre', 'cl.nombres', 'v.vacuna', 'v.lote'], 'search_placeholder' => 'Buscar por paciente, cliente o vacuna…',
  'order' => "(v.proxima_dosis IS NULL), v.proxima_dosis ASC",
  'stats' => [
    ['label' => 'Vacunas aplicadas (mes)', 'sql' => "SELECT COUNT(*) FROM vacunas WHERE YEAR(fecha_aplicacion)=YEAR(CURDATE()) AND MONTH(fecha_aplicacion)=MONTH(CURDATE())", 'icon' => 'bi-shield-check', 'color' => 'k-teal'],
    ['label' => 'Dosis vencidas', 'sql' => "SELECT COUNT(*) FROM vacunas WHERE proxima_dosis < CURDATE()", 'icon' => 'bi-exclamation-octagon-fill', 'color' => 'k-pink'],
    ['label' => 'Vencen en 15 días', 'sql' => "SELECT COUNT(*) FROM vacunas WHERE proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)", 'icon' => 'bi-bell-fill', 'color' => 'k-orange'],
  ],
  'filters' => [['name' => 'estado', 'label' => 'Próxima dosis', 'column' => 'v.id', 'options' => ['vencidas' => 'Vencidas', 'proximas' => 'Próximos 15 días'],
      'custom' => ['vencidas' => 'v.proxima_dosis < CURDATE()', 'proximas' => 'v.proxima_dosis BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 15 DAY)']]],
  'columns' => [
    ['key' => 'mascota', 'label' => 'Paciente', 'render' => fn($r) => pet_cell($r)],
    ['key' => 'vacuna', 'label' => 'Vacuna', 'type' => 'strong'],
    ['key' => 'fecha_aplicacion', 'label' => 'Aplicada', 'type' => 'date'],
    ['key' => 'proxima_dosis', 'label' => 'Próxima dosis', 'render' => fn($r) => due_badge($r['proxima_dosis'])],
    ['key' => 'lote', 'label' => 'Lote', 'type' => 'muted'],
    ['key' => 'telefono', 'label' => 'Contacto', 'render' => fn($r) => $r['telefono'] ? '<i class="bi bi-telephone text-primary"></i> ' . e($r['telefono']) : '—'],
  ],
  'fields' => [
    ['name' => 'mascota_id', 'label' => 'Paciente', 'type' => 'fk', 'sql' => pet_options_sql(), 'required' => true, 'col' => 12],
    ['name' => 'vacuna', 'label' => 'Vacuna aplicada', 'required' => true, 'col' => 6, 'placeholder' => 'Ej. Quíntuple, Antirrábica, Triple felina'],
    ['name' => 'veterinario_id', 'label' => 'Veterinario', 'type' => 'fk', 'sql' => "SELECT id, nombre AS label FROM usuarios WHERE activo=1 AND rol IN ('admin','veterinario') ORDER BY nombre", 'col' => 6],
    ['name' => 'fecha_aplicacion', 'label' => 'Fecha de aplicación', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'proxima_dosis', 'label' => 'Próxima dosis (refuerzo)', 'type' => 'date', 'col' => 4],
    ['name' => 'lote', 'label' => 'Lote', 'col' => 4],
    ['name' => 'observaciones', 'label' => 'Observaciones', 'col' => 12],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

