<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'usuarios', 'title' => 'Usuarios', 'single' => 'Usuario', 'icon' => 'bi-person-gear', 'new_label' => 'Nuevo usuario', 'modal_size' => '',
  'sql' => "SELECT u.id, u.nombre, u.usuario, u.email, u.telefono, u.rol, u.activo, u.ultimo_acceso FROM usuarios u",
  'search' => ['u.nombre', 'u.usuario', 'u.email'], 'order' => 'u.nombre',
  'columns' => [
    ['key' => 'nombre', 'label' => 'Usuario', 'render' => fn($r) => '<div class="d-flex align-items-center gap-2"><span class="avatar" style="width:38px;height:38px">' . e(mb_strtoupper(mb_substr($r['nombre'], 0, 1))) . '</span><div class="lh-sm"><b>' . e($r['nombre']) . '</b><br><small class="text-muted">@' . e($r['usuario']) . '</small></div></div>'],
    ['key' => 'rol', 'label' => 'Rol', 'render' => fn($r) => '<span class="badge-soft bs-' . (['admin' => 'danger', 'veterinario' => 'primary', 'recepcion' => 'info', 'cajero' => 'warning', 'auxiliar' => 'secondary'][$r['rol']] ?? 'secondary') . '">' . e(['admin' => 'Administrador', 'veterinario' => 'Veterinario', 'recepcion' => 'Recepción', 'cajero' => 'Cajero', 'auxiliar' => 'Auxiliar'][$r['rol']] ?? $r['rol']) . '</span>'],
    ['key' => 'email', 'label' => 'Email', 'type' => 'muted'],
    ['key' => 'ultimo_acceso', 'label' => 'Último acceso', 'render' => fn($r) => $r['ultimo_acceso'] ? fdatetime($r['ultimo_acceso']) : '<span class="text-muted">Nunca</span>'],
    ['key' => 'activo', 'label' => 'Estado', 'type' => 'activo'],
  ],
  'fields' => [
    ['name' => 'nombre', 'label' => 'Nombre completo', 'required' => true, 'col' => 12],
    ['name' => 'usuario', 'label' => 'Usuario (login)', 'required' => true, 'col' => 6],
    ['name' => 'rol', 'label' => 'Rol', 'type' => 'select', 'options' => ['admin' => 'Administrador', 'veterinario' => 'Veterinario', 'recepcion' => 'Recepción', 'cajero' => 'Cajero', 'auxiliar' => 'Auxiliar (agenda, clientes y mascotas)'], 'required' => true, 'col' => 6],
    ['name' => 'password', 'label' => 'Contraseña (vacío = no cambiar)', 'type' => 'password', 'col' => 6],
    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'col' => 6],
    ['name' => 'telefono', 'label' => 'Teléfono', 'type' => 'tel', 'col' => 6],
    ['name' => 'activo', 'label' => 'Usuario activo', 'type' => 'checkbox', 'default' => 1, 'col' => 6],
  ],
  'before_save' => function (&$d, $id) {
    if (empty($d['password'])) {
      if (!$id) return 'Debe ingresar una contraseña para el nuevo usuario.';
      unset($d['password']);
    } else {
      if (strlen($d['password']) < 6) return 'La contraseña debe tener al menos 6 caracteres.';
      $d['password'] = password_hash($d['password'], PASSWORD_DEFAULT);
    }
    if ($id && $id == user()['id'] && (!$d['activo'] || $d['rol'] !== 'admin')) return 'No puede desactivarse ni quitarse el rol de administrador a sí mismo.';
    return null;
  },
  'before_delete' => function ($id) {
    if ($id == user()['id']) return 'No puede eliminar su propio usuario.';
    return null;
  },
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

