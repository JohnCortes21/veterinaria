<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'proveedores', 'title' => 'Proveedores', 'single' => 'Proveedor', 'icon' => 'bi-truck', 'new_label' => 'Nuevo proveedor',
  'sql' => "SELECT p.* FROM proveedores p",
  'search' => ['p.razon_social', 'p.ruc', 'p.contacto', 'p.telefono'], 'order' => 'p.razon_social',
  'columns' => [
    ['key' => 'razon_social', 'label' => 'Proveedor', 'render' => fn($r) => '<b>' . e($r['razon_social']) . '</b><br><small class="text-muted">RUC ' . e($r['ruc'] ?: '—') . '</small>'],
    ['key' => 'contacto', 'label' => 'Contacto'],
    ['key' => 'telefono', 'label' => 'Teléfono', 'render' => fn($r) => $r['telefono'] ? '<i class="bi bi-telephone text-primary me-1"></i>' . e($r['telefono']) : '—'],
    ['key' => 'email', 'label' => 'Email', 'type' => 'muted'],
    ['key' => 'activo', 'label' => 'Estado', 'type' => 'activo'],
  ],
  'fields' => [
    ['name' => 'razon_social', 'label' => 'Razón social', 'required' => true, 'col' => 8],
    ['name' => 'ruc', 'label' => 'RUC', 'col' => 4],
    ['name' => 'contacto', 'label' => 'Persona de contacto', 'col' => 6],
    ['name' => 'telefono', 'label' => 'Teléfono', 'type' => 'tel', 'col' => 6],
    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 6],
    ['name' => 'direccion', 'label' => 'Dirección', 'col' => 6],
    ['name' => 'activo', 'label' => 'Activo', 'type' => 'checkbox', 'default' => 1, 'col' => 12],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

