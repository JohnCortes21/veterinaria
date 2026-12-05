<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'clientes', 'title' => 'Clientes', 'single' => 'Cliente', 'icon' => 'bi-people-fill', 'new_label' => 'Nuevo cliente',
  'sql' => "SELECT c.*, (SELECT COUNT(*) FROM mascotas m WHERE m.cliente_id=c.id) AS n_mascotas FROM clientes c",
  'search' => ['c.nombres', 'c.num_doc', 'c.telefono', 'c.email'], 'search_placeholder' => 'Buscar por nombre, documento, teléfono…',
  'order' => 'c.id DESC',
  'delete_roles' => ['admin'],
  'stats' => [
    ['label' => 'Clientes activos', 'sql' => "SELECT COUNT(*) FROM clientes WHERE activo=1", 'icon' => 'bi-people-fill', 'color' => 'k-teal'],
    ['label' => 'Nuevos este mes', 'sql' => "SELECT COUNT(*) FROM clientes WHERE YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())", 'icon' => 'bi-person-plus-fill', 'color' => 'k-blue'],
    ['label' => 'Mascotas registradas', 'sql' => "SELECT COUNT(*) FROM mascotas", 'icon' => 'bi-suit-heart-fill', 'color' => 'k-orange'],
  ],
  'filters' => [['name' => 'estado', 'label' => 'Estado', 'column' => 'c.activo', 'options' => ['1' => 'Activos', '0' => 'Inactivos']]],
  'columns' => [
    ['key' => 'nombres', 'label' => 'Cliente', 'render' => fn($r) => '<div class="d-flex align-items-center gap-2"><span class="avatar" style="width:38px;height:38px;background:linear-gradient(135deg,#7dd3fc,#60a5fa)">' . e(mb_strtoupper(mb_substr($r['nombres'], 0, 1))) . '</span><div class="lh-sm"><a class="fw-bold text-decoration-none" href="cliente_ver.php?id=' . (int)$r['id'] . '">' . e($r['nombres']) . '</a><br><small class="text-muted">' . e($r['tipo_doc'] . ' ' . $r['num_doc']) . '</small></div></div>'],
    ['key' => 'telefono', 'label' => 'Teléfono', 'render' => fn($r) => $r['telefono'] ? '<i class="bi bi-telephone text-primary me-1"></i>' . e($r['telefono']) : '—'],
    ['key' => 'email', 'label' => 'Email', 'type' => 'muted'],
    ['key' => 'direccion', 'label' => 'Dirección', 'max' => 32, 'type' => 'muted'],
    ['key' => 'n_mascotas', 'label' => 'Mascotas', 'render' => fn($r) => '<a href="mascotas.php?cliente=' . (int)$r['id'] . '" class="badge-soft bs-primary text-decoration-none"><i class="paw-ico"></i> ' . (int)$r['n_mascotas'] . '</a>'],
    ['key' => 'activo', 'label' => 'Estado', 'type' => 'activo'],
  ],
  'fields' => [
    ['name' => 'tipo_doc', 'label' => 'Tipo de documento', 'type' => 'select', 'options' => ['DNI' => 'DNI', 'RUC' => 'RUC', 'CE' => 'Carné de extranjería', 'PASAPORTE' => 'Pasaporte', 'OTRO' => 'Otro'], 'required' => true, 'col' => 4, 'default' => 'DNI'],
    ['name' => 'num_doc', 'label' => 'N° de documento', 'col' => 4],
    ['name' => 'telefono', 'label' => 'Teléfono / WhatsApp', 'type' => 'tel', 'col' => 4],
    ['name' => 'nombres', 'label' => 'Nombres completos / Razón social', 'required' => true, 'col' => 8],
    ['name' => 'email', 'label' => 'Correo electrónico', 'type' => 'email', 'col' => 4],
    ['name' => 'direccion', 'label' => 'Dirección', 'col' => 12],
    ['name' => 'notas', 'label' => 'Notas', 'type' => 'textarea', 'col' => 12, 'rows' => 2],
    ['name' => 'activo', 'label' => 'Cliente activo', 'type' => 'checkbox', 'default' => 1],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

