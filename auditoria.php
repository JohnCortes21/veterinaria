<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/crud.php';

$usuarios = array_column(qall("SELECT DISTINCT usuario FROM auditoria WHERE usuario IS NOT NULL ORDER BY usuario"), 'usuario');
$modulos  = array_column(qall("SELECT DISTINCT modulo FROM auditoria ORDER BY modulo"), 'modulo');
$acciones = array_column(qall("SELECT DISTINCT accion FROM auditoria ORDER BY accion"), 'accion');
$accMap = ['Creó' => 'bs-success', 'Editó' => 'bs-info', 'Eliminó' => 'bs-danger', 'Anuló' => 'bs-danger', 'Ingresó' => 'bs-primary',
           'Salió' => 'bs-secondary', 'Falló' => 'bs-warning', 'Cambió estado' => 'bs-info', 'Restauró' => 'bs-warning', 'Reseteó' => 'bs-danger'];
$accIco = ['Creó' => 'bi-plus-circle-fill', 'Editó' => 'bi-pencil-fill', 'Eliminó' => 'bi-trash3-fill', 'Anuló' => 'bi-x-octagon-fill', 'Ingresó' => 'bi-box-arrow-in-right',
           'Salió' => 'bi-box-arrow-right', 'Falló' => 'bi-exclamation-triangle-fill', 'Cambió estado' => 'bi-arrow-repeat', 'Restauró' => 'bi-arrow-counterclockwise', 'Reseteó' => 'bi-bootstrap-reboot'];

$cfg = [
  'table' => 'auditoria', 'title' => 'Auditoría', 'single' => 'Evento', 'icon' => 'bi-shield-check',
  'desc' => 'Registro de actividad: quién hizo qué y cuándo. Solo visible para administradores.',
  'sql' => "SELECT a.* FROM auditoria a",
  'search' => ['a.usuario', 'a.modulo', 'a.detalle', 'a.accion'], 'search_placeholder' => 'Buscar por usuario, módulo o detalle…',
  'order' => 'a.id DESC', 'can_add' => false, 'can_edit' => false, 'can_delete' => false,
  'stats' => [
    ['label' => 'Eventos hoy', 'sql' => "SELECT COUNT(*) FROM auditoria WHERE DATE(created_at)=CURDATE()", 'icon' => 'bi-activity', 'color' => 'k-teal'],
    ['label' => 'Usuarios activos hoy', 'sql' => "SELECT COUNT(DISTINCT usuario_id) FROM auditoria WHERE DATE(created_at)=CURDATE()", 'icon' => 'bi-people-fill', 'color' => 'k-blue'],
    ['label' => 'Eliminaciones (7 días)', 'sql' => "SELECT COUNT(*) FROM auditoria WHERE accion IN ('Eliminó','Anuló') AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)", 'icon' => 'bi-trash3-fill', 'color' => 'k-pink'],
    ['label' => 'Accesos fallidos (7 días)', 'sql' => "SELECT COUNT(*) FROM auditoria WHERE accion='Falló' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)", 'icon' => 'bi-shield-exclamation', 'color' => 'k-orange'],
  ],
  'filters' => [
    ['name' => 'usuario', 'label' => 'Usuario', 'column' => 'a.usuario', 'options' => $usuarios],
    ['name' => 'modulo', 'label' => 'Módulo', 'column' => 'a.modulo', 'options' => $modulos],
    ['name' => 'accion', 'label' => 'Acción', 'column' => 'a.accion', 'options' => $acciones],
  ],
  'columns' => [
    ['key' => 'created_at', 'label' => 'Fecha y hora', 'render' => fn($r) => '<b>' . fdate($r['created_at']) . '</b> <span class="text-muted">' . e(date('H:i:s', strtotime($r['created_at']))) . '</span>'],
    ['key' => 'usuario', 'label' => 'Usuario', 'render' => fn($r) => '<i class="bi bi-person-circle text-primary me-1"></i><b>' . e($r['usuario'] ?? '—') . '</b>'],
    ['key' => 'accion', 'label' => 'Acción', 'render' => fn($r) => '<span class="badge-soft ' . ($accMap[$r['accion']] ?? 'bs-secondary') . '"><i class="bi ' . ($accIco[$r['accion']] ?? 'bi-dot') . '"></i> ' . e($r['accion']) . '</span>'],
    ['key' => 'modulo', 'label' => 'Módulo', 'type' => 'strong'],
    ['key' => 'detalle', 'label' => 'Detalle', 'max' => 70],
    ['key' => 'ip', 'label' => 'IP', 'type' => 'muted'],
  ],
  'fields' => [],
];
crud_handle($cfg);
$pageTitle = 'Auditoría';
$pageSubtitle = 'Actividad de los usuarios en el sistema';
include __DIR__ . '/includes/header.php';
crud_render($cfg);
include __DIR__ . '/includes/footer.php';
