<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'consultas', 'title' => 'Consultas médicas', 'single' => 'Consulta', 'icon' => 'bi-clipboard2-pulse-fill', 'new_label' => 'Nueva consulta', 'modal_size' => 'modal-xl',
  'sql' => "SELECT c.*, m.nombre AS mascota, m.especie, m.foto, cl.nombres AS cliente, u.nombre AS vet
            FROM consultas c JOIN mascotas m ON m.id=c.mascota_id JOIN clientes cl ON cl.id=m.cliente_id LEFT JOIN usuarios u ON u.id=c.veterinario_id",
  'search' => ['m.nombre', 'cl.nombres', 'c.diagnostico', 'c.motivo'], 'search_placeholder' => 'Buscar por paciente, motivo o diagnóstico…',
  'order' => 'c.fecha DESC, c.id DESC',
  'stats' => [
    ['label' => 'Consultas hoy', 'sql' => "SELECT COUNT(*) FROM consultas WHERE fecha=CURDATE()", 'icon' => 'bi-clipboard2-pulse-fill', 'color' => 'k-teal'],
    ['label' => 'Este mes', 'sql' => "SELECT COUNT(*) FROM consultas WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-calendar-month', 'color' => 'k-blue'],
    ['label' => 'Ingresos del mes', 'sql' => "SELECT IFNULL(SUM(costo),0) FROM consultas WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-cash-stack', 'color' => 'k-green', 'format' => 'money'],
  ],
  'columns' => [
    ['key' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'class' => 'text-nowrap'],
    ['key' => 'mascota', 'label' => 'Paciente', 'render' => fn($r) => pet_cell($r)],
    ['key' => 'motivo', 'label' => 'Motivo', 'max' => 34],
    ['key' => 'diagnostico', 'label' => 'Diagnóstico', 'max' => 38],
    ['key' => 'vet', 'label' => 'Veterinario', 'type' => 'muted'],
    ['key' => 'proximo_control', 'label' => 'Próx. control', 'render' => fn($r) => $r['proximo_control'] ? due_badge($r['proximo_control']) : '—'],
    ['key' => 'costo', 'label' => 'Costo', 'type' => 'money'],
  ],
  'row_actions' => fn($r) => '<a href="receta.php?id=' . (int)$r['id'] . '" target="_blank" class="act-btn act-print me-1" title="Imprimir receta / historia"><i class="bi bi-file-earmark-medical-fill"></i></a>',
  'fields' => [
    ['name' => 'mascota_id', 'label' => 'Paciente', 'type' => 'fk', 'sql' => pet_options_sql(), 'required' => true, 'col' => 6],
    ['name' => 'veterinario_id', 'label' => 'Veterinario', 'type' => 'fk', 'sql' => "SELECT id, nombre AS label FROM usuarios WHERE activo=1 AND rol IN ('admin','veterinario') ORDER BY nombre", 'col' => 3],
    ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 3],
    ['name' => 'motivo', 'label' => 'Motivo de consulta', 'required' => true, 'col' => 12],
    ['name' => 'anamnesis', 'label' => 'Anamnesis (historia del problema)', 'type' => 'textarea', 'rows' => 2, 'col' => 12],
    ['name' => 'peso', 'label' => 'Peso (kg)', 'type' => 'number', 'step' => '0.01', 'col' => 3],
    ['name' => 'temperatura', 'label' => 'Temperatura (°C)', 'type' => 'number', 'step' => '0.1', 'col' => 3],
    ['name' => 'frecuencia_cardiaca', 'label' => 'Frec. cardiaca (lpm)', 'type' => 'number', 'col' => 3],
    ['name' => 'frecuencia_respiratoria', 'label' => 'Frec. respiratoria (rpm)', 'type' => 'number', 'col' => 3],
    ['name' => 'diagnostico', 'label' => 'Diagnóstico', 'type' => 'textarea', 'rows' => 2, 'col' => 6],
    ['name' => 'tratamiento', 'label' => 'Tratamiento / receta', 'type' => 'textarea', 'rows' => 2, 'col' => 6],
    ['name' => 'indicaciones', 'label' => 'Indicaciones al propietario', 'type' => 'textarea', 'rows' => 2, 'col' => 6],
    ['name' => 'proximo_control', 'label' => 'Próximo control', 'type' => 'date', 'col' => 3],
    ['name' => 'costo', 'label' => 'Costo de la consulta', 'type' => 'money', 'default' => '0', 'col' => 3],
  ],
  // Actualiza el peso actual de la mascota
  'after_save' => function ($id, $d, $isNew) { if (!empty($d['peso'])) q('UPDATE mascotas SET peso=? WHERE id=?', [$d['peso'], $d['mascota_id']]); },
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

