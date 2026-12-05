<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'categorias', 'title' => 'Categorías', 'single' => 'Categoría', 'icon' => 'bi-tags-fill', 'new_label' => 'Nueva categoría', 'modal_size' => '',
  'sql' => "SELECT c.*, (SELECT COUNT(*) FROM productos p WHERE p.categoria_id=c.id) AS n FROM categorias c",
  'search' => ['c.nombre', 'c.descripcion'], 'order' => 'c.nombre',
  'columns' => [
    ['key' => 'nombre', 'label' => 'Categoría', 'type' => 'strong'],
    ['key' => 'descripcion', 'label' => 'Descripción', 'type' => 'muted'],
    ['key' => 'n', 'label' => 'Productos', 'render' => fn($r) => '<span class="badge-soft bs-primary">' . (int)$r['n'] . '</span>'],
    ['key' => 'activo', 'label' => 'Estado', 'type' => 'activo'],
  ],
  'fields' => [
    ['name' => 'nombre', 'label' => 'Nombre', 'required' => true, 'col' => 12],
    ['name' => 'descripcion', 'label' => 'Descripción', 'col' => 12],
    ['name' => 'activo', 'label' => 'Activa', 'type' => 'checkbox', 'default' => 1, 'col' => 12],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

