<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'hospitalizaciones', 'title' => 'Hospitalización', 'single' => 'Ingreso', 'icon' => 'bi-hospital-fill', 'new_label' => 'Nuevo ingreso', 'modal_size' => 'modal-lg',
  'sql' => "SELECT h.*, m.nombre AS mascota, m.especie, m.foto, cl.nombres AS cliente, u.nombre AS vet,
              (DATEDIFF(IFNULL(h.fecha_alta, CURDATE()), h.fecha_ingreso) + 1) AS dias,
              (DATEDIFF(IFNULL(h.fecha_alta, CURDATE()), h.fecha_ingreso) + 1) * h.costo_dia AS total_estimado
            FROM hospitalizaciones h JOIN mascotas m ON m.id=h.mascota_id JOIN clientes cl ON cl.id=m.cliente_id LEFT JOIN usuarios u ON u.id=h.veterinario_id",
  'search' => ['m.nombre', 'cl.nombres', 'h.motivo', 'h.jaula'], 'search_placeholder' => 'Buscar paciente, motivo o jaula…',
  'order' => "(h.estado <> 'Internado'), h.fecha_ingreso DESC",
  'stats' => [
    ['label' => 'Internados ahora', 'sql' => "SELECT COUNT(*) FROM hospitalizaciones WHERE estado='Internado'", 'icon' => 'bi-hospital-fill', 'color' => 'k-pink'],
    ['label' => 'Altas del mes', 'sql' => "SELECT COUNT(*) FROM hospitalizaciones WHERE estado='Alta' AND YEAR(fecha_alta)=YEAR(CURDATE()) AND MONTH(fecha_alta)=MONTH(CURDATE())", 'icon' => 'bi-heart-fill', 'color' => 'k-green'],
    ['label' => 'Total ingresos', 'sql' => "SELECT COUNT(*) FROM hospitalizaciones", 'icon' => 'bi-journal-medical', 'color' => 'k-blue'],
  ],
  'filters' => [['name' => 'estado', 'label' => 'Estado', 'column' => 'h.estado', 'options' => ['Internado', 'Alta', 'Fallecido']]],
  'columns' => [
    ['key' => 'mascota', 'label' => 'Paciente', 'render' => fn($r) => pet_cell($r)],
    ['key' => 'motivo', 'label' => 'Motivo', 'max' => 36],
    ['key' => 'jaula', 'label' => 'Jaula', 'render' => fn($r) => $r['jaula'] ? '<span class="badge-soft bs-secondary"><i class="bi bi-door-closed"></i> ' . e($r['jaula']) . '</span>' : '—'],
    ['key' => 'fecha_ingreso', 'label' => 'Ingreso', 'type' => 'date'],
    ['key' => 'dias', 'label' => 'Días', 'render' => fn($r) => '<b>' . (int)$r['dias'] . '</b>'],
    ['key' => 'total_estimado', 'label' => 'Costo estimado', 'type' => 'money'],
    ['key' => 'estado', 'label' => 'Estado', 'type' => 'badge', 'map' => ['Internado' => 'pink', 'Alta' => 'success', 'Fallecido' => 'secondary']],
  ],
  'fields' => [
    ['name' => 'mascota_id', 'label' => 'Paciente', 'type' => 'fk', 'sql' => pet_options_sql(), 'required' => true, 'col' => 8],
    ['name' => 'jaula', 'label' => 'Jaula / box', 'col' => 4],
    ['name' => 'motivo', 'label' => 'Motivo de hospitalización', 'required' => true, 'col' => 12],
    ['name' => 'fecha_ingreso', 'label' => 'Fecha de ingreso', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'fecha_alta', 'label' => 'Fecha de alta', 'type' => 'date', 'col' => 4],
    ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'options' => ['Internado', 'Alta', 'Fallecido'], 'required' => true, 'col' => 4],
    ['name' => 'veterinario_id', 'label' => 'Veterinario a cargo', 'type' => 'fk', 'sql' => "SELECT id, nombre AS label FROM usuarios WHERE activo=1 AND rol IN ('admin','veterinario') ORDER BY nombre", 'col' => 8],
    ['name' => 'costo_dia', 'label' => 'Costo por día', 'type' => 'money', 'default' => '0', 'col' => 4],
    ['name' => 'tratamiento', 'label' => 'Tratamiento / plan', 'type' => 'textarea', 'rows' => 3, 'col' => 12],
    ['name' => 'observaciones', 'label' => 'Evolución / observaciones', 'type' => 'textarea', 'rows' => 3, 'col' => 12],
  ],
  'before_save' => function (&$d, $id) {
    if ($d['estado'] === 'Alta' && empty($d['fecha_alta'])) $d['fecha_alta'] = date('Y-m-d');
    return null;
  },
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

