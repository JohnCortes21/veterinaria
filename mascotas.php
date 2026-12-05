<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$where = '';
if (!empty($_GET['cliente'])) $where = 'm.cliente_id = ' . (int)$_GET['cliente'];
$esAuxiliar = user()['rol'] === 'auxiliar';
$cfg = [
  'table' => 'mascotas', 'title' => 'Mascotas', 'single' => 'Mascota', 'icon' => 'bi-suit-heart-fill', 'new_label' => 'Nueva mascota',
  'sql' => "SELECT m.*, m.id AS mascota_id, c.nombres AS cliente FROM mascotas m JOIN clientes c ON c.id=m.cliente_id",
  'where' => $where,
  'search' => ['m.nombre', 'c.nombres', 'm.raza', 'm.microchip', 'm.especie'], 'search_placeholder' => 'Buscar por mascota, dueño, raza, microchip…',
  'order' => 'm.id DESC', 'modal_size' => 'modal-lg',
  'stats' => [
    ['label' => 'Pacientes activos', 'sql' => "SELECT COUNT(*) FROM mascotas WHERE activo=1", 'icon' => 'bi-suit-heart-fill', 'color' => 'k-orange'],
    ['label' => 'Perros', 'sql' => "SELECT COUNT(*) FROM mascotas WHERE especie='Perro'", 'icon' => 'bi-emoji-smile-fill', 'color' => 'k-teal'],
    ['label' => 'Gatos', 'sql' => "SELECT COUNT(*) FROM mascotas WHERE especie='Gato'", 'icon' => 'bi-emoji-heart-eyes-fill', 'color' => 'k-pink'],
    ['label' => 'Otras especies', 'sql' => "SELECT COUNT(*) FROM mascotas WHERE especie NOT IN ('Perro','Gato')", 'icon' => 'bi-stars', 'color' => 'k-violet'],
  ],
  'filters' => [
    ['name' => 'especie', 'label' => 'Especie', 'column' => 'm.especie', 'options' => especies()],
    ['name' => 'sexo', 'label' => 'Sexo', 'column' => 'm.sexo', 'options' => ['Macho', 'Hembra']],
  ],
  'columns' => [
    ['key' => 'nombre', 'label' => 'Paciente', 'render' => fn($r) => $esAuxiliar
      ? '<div class="d-flex align-items-center gap-2">' . pet_ava($r) . '<div class="lh-sm"><b>' . e($r['nombre']) . '</b><br><small class="text-muted">' . e($r['raza'] ?: '') . '</small></div></div>'
      : pet_cell($r, 'nombre', 'raza')],
    ['key' => 'cliente', 'label' => 'Propietario', 'type' => 'strong'],
    ['key' => 'sexo', 'label' => 'Sexo', 'render' => fn($r) => '<span class="badge-soft ' . ($r['sexo'] === 'Macho' ? 'bs-info' : 'bs-pink') . '"><i class="bi bi-gender-' . strtolower($r['sexo']) . '"></i> ' . e($r['sexo']) . '</span>'],
    ['key' => 'fecha_nacimiento', 'label' => 'Edad', 'render' => fn($r) => e(edad_texto($r['fecha_nacimiento']))],
    ...($esAuxiliar ? [] : [
      ['key' => 'peso', 'label' => 'Peso', 'render' => fn($r) => $r['peso'] !== null ? num($r['peso'], 1) . ' kg' : '—'],
      ['key' => 'alergias', 'label' => 'Alergias', 'render' => fn($r) => $r['alergias'] ? '<span class="badge-soft bs-danger"><i class="bi bi-exclamation-triangle"></i> ' . e(mb_strimwidth($r['alergias'], 0, 22, '…')) . '</span>' : '<span class="text-muted">—</span>'],
    ]),
    ['key' => 'activo', 'label' => 'Estado', 'type' => 'activo'],
  ],
  'row_actions' => $esAuxiliar ? fn($r) => '' : fn($r) => '<a href="mascota_ver.php?id=' . (int)$r['id'] . '" class="act-btn act-view me-1" title="Ficha clínica"><i class="bi bi-journal-medical"></i></a>',
  'fields' => [
    ['name' => 'cliente_id', 'label' => 'Propietario', 'type' => 'fk', 'sql' => "SELECT id, CONCAT(nombres, IF(num_doc IS NULL OR num_doc='', '', CONCAT(' · ', num_doc))) AS label FROM clientes WHERE activo=1 ORDER BY nombres", 'required' => true, 'col' => 6],
    ['name' => 'nombre', 'label' => 'Nombre de la mascota', 'required' => true, 'col' => 6],
    ['name' => 'especie', 'label' => 'Especie', 'type' => 'select', 'options' => especies(), 'required' => true, 'col' => 4],
    ['name' => 'raza', 'label' => 'Raza', 'col' => 4],
    ['name' => 'sexo', 'label' => 'Sexo', 'type' => 'select', 'options' => ['Macho', 'Hembra'], 'required' => true, 'col' => 4],
    ['name' => 'fecha_nacimiento', 'label' => 'Fecha de nacimiento', 'type' => 'date', 'col' => 4],
    ['name' => 'color', 'label' => 'Color / señas', 'col' => 4],
    ...($esAuxiliar ? [] : [['name' => 'peso', 'label' => 'Peso (kg)', 'type' => 'number', 'step' => '0.01', 'col' => 4]]),
    ['name' => 'microchip', 'label' => 'N° de microchip', 'col' => 6],
    ...($esAuxiliar ? [] : [['name' => 'esterilizado', 'label' => 'Esterilizado / castrado', 'type' => 'checkbox', 'col' => 3]]),
    ['name' => 'activo', 'label' => 'Paciente activo', 'type' => 'checkbox', 'default' => 1, 'col' => 3],
    ['name' => 'foto', 'label' => 'Foto de la mascota', 'type' => 'image', 'dir' => 'mascotas', 'prefix' => 'pet', 'col' => 12],
    ...($esAuxiliar ? [] : [
      ['name' => 'alergias', 'label' => 'Alergias / condiciones', 'type' => 'textarea', 'rows' => 2, 'col' => 6],
      ['name' => 'notas', 'label' => 'Observaciones', 'type' => 'textarea', 'rows' => 2, 'col' => 6],
    ]),
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

