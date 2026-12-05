<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";
$serv = ['Atención general', 'Consulta', 'Vacunación', 'Cirugía', 'Hospitalización', 'Peluquería', 'Tienda'];
$base = "FROM encuestas WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)";
$cfg = [
  'table' => 'encuestas', 'title' => 'Satisfacción (NPS)', 'single' => 'Encuesta', 'icon' => 'bi-emoji-smile-fill', 'new_label' => 'Registrar encuesta', 'modal_size' => '',
  'desc' => 'Mida la satisfacción de sus clientes (0 a 10). NPS = % promotores (9-10) − % detractores (0-6), últimos 90 días.',
  'sql' => "SELECT e.*, c.nombres AS cliente, c.telefono FROM encuestas e JOIN clientes c ON c.id=e.cliente_id",
  'search' => ['c.nombres', 'e.comentario'], 'order' => 'e.fecha DESC, e.id DESC',
  'delete_roles' => [],
  'stats' => [
    ['label' => 'NPS (90 días)', 'sql' => "SELECT IFNULL(ROUND((SUM(puntaje>=9)-SUM(puntaje<=6))*100/COUNT(*)),0) $base", 'icon' => 'bi-speedometer2', 'color' => 'k-teal'],
    ['label' => '% satisfechos (8-10)', 'sql' => "SELECT IFNULL(ROUND(SUM(puntaje>=8)*100/COUNT(*)),0) $base", 'icon' => 'bi-emoji-laughing-fill', 'color' => 'k-green'],
    ['label' => 'Encuestas (90 días)', 'sql' => "SELECT COUNT(*) $base", 'icon' => 'bi-clipboard-check-fill', 'color' => 'k-violet'],
    ['label' => 'Detractores a contactar', 'sql' => "SELECT COUNT(*) $base AND puntaje<=6", 'icon' => 'bi-emoji-frown-fill', 'color' => 'k-orange'],
  ],
  'filters' => [['name' => 'srv', 'label' => 'Servicio', 'column' => 'e.servicio', 'options' => $serv]],
  'columns' => [
    ['key' => 'fecha', 'label' => 'Fecha', 'type' => 'date'],
    ['key' => 'cliente', 'label' => 'Cliente', 'type' => 'strong'],
    ['key' => 'servicio', 'label' => 'Servicio', 'type' => 'muted'],
    ['key' => 'puntaje', 'label' => 'Puntaje', 'type' => 'badge', 'map' => array_combine(range(0, 10), ['danger','danger','danger','danger','danger','danger','danger','warning','warning','success','success'])],
    ['key' => 'comentario', 'label' => 'Comentario', 'type' => 'muted'],
  ],
  'fields' => [
    ['name' => 'cliente_id', 'label' => 'Cliente', 'type' => 'fk', 'sql' => "SELECT id, nombres AS label FROM clientes WHERE activo=1 ORDER BY nombres", 'required' => true, 'col' => 12],
    ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'servicio', 'label' => 'Servicio evaluado', 'type' => 'select', 'options' => $serv, 'required' => true, 'col' => 4],
    ['name' => 'puntaje', 'label' => '¿Recomendaría la clínica? (0-10)', 'type' => 'select', 'options' => array_map('strval', range(10, 0)), 'required' => true, 'col' => 4],
    ['name' => 'comentario', 'label' => 'Comentario del cliente', 'type' => 'textarea', 'rows' => 3, 'col' => 12],
  ],
  'extra_insert' => fn() => ['usuario_id' => user()['id']],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";
