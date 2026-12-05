<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cfg = [
  'table' => 'peluqueria', 'title' => 'Peluquería y spa', 'single' => 'Servicio', 'icon' => 'bi-scissors', 'new_label' => 'Nuevo servicio',
  'sql' => "SELECT p.*, m.nombre AS mascota, m.especie, m.foto, cl.nombres AS cliente
            FROM peluqueria p JOIN mascotas m ON m.id=p.mascota_id JOIN clientes cl ON cl.id=m.cliente_id",
  'search' => ['m.nombre', 'cl.nombres', 'p.servicio', 'p.groomer'], 'search_placeholder' => 'Buscar por mascota, servicio o groomer…',
  'order' => "(p.fecha < CURDATE()), IF(p.fecha >= CURDATE(), TO_DAYS(p.fecha), -TO_DAYS(p.fecha)), p.hora",
  'stats' => [
    ['label' => 'Servicios hoy', 'sql' => "SELECT COUNT(*) FROM peluqueria WHERE fecha=CURDATE() AND estado<>'Cancelado'", 'icon' => 'bi-scissors', 'color' => 'k-pink'],
    ['label' => 'En proceso', 'sql' => "SELECT COUNT(*) FROM peluqueria WHERE estado='En proceso'", 'icon' => 'bi-droplet-half', 'color' => 'k-blue'],
    ['label' => 'Ingresos del mes', 'sql' => "SELECT IFNULL(SUM(precio),0) FROM peluqueria WHERE estado IN ('Terminado','Entregado') AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-cash-stack', 'color' => 'k-green', 'format' => 'money'],
  ],
  'filters' => [['name' => 'estado', 'label' => 'Estado', 'column' => 'p.estado', 'options' => ['Pendiente', 'En proceso', 'Terminado', 'Entregado', 'Cancelado']]],
  'columns' => [
    ['key' => 'fecha', 'label' => 'Fecha y hora', 'render' => fn($r) => '<b>' . fdate($r['fecha']) . '</b><br><small class="text-primary fw-bold">' . ftime($r['hora']) . '</small>'],
    ['key' => 'mascota', 'label' => 'Paciente', 'render' => fn($r) => pet_cell($r)],
    ['key' => 'servicio', 'label' => 'Servicio', 'type' => 'strong'],
    ['key' => 'groomer', 'label' => 'Groomer', 'type' => 'muted'],
    ['key' => 'precio', 'label' => 'Precio', 'type' => 'money'],
    ['key' => 'estado', 'label' => 'Estado', 'type' => 'badge', 'map' => ['Pendiente' => 'warning', 'En proceso' => 'info', 'Terminado' => 'primary', 'Entregado' => 'success', 'Cancelado' => 'danger']],
  ],
  'fields' => [
    ['name' => 'mascota_id', 'label' => 'Paciente', 'type' => 'fk', 'sql' => pet_options_sql(), 'required' => true, 'col' => 12],
    ['name' => 'servicio', 'label' => 'Servicio', 'required' => true, 'col' => 8, 'placeholder' => 'Baño, corte, baño medicado, deslanado…'],
    ['name' => 'groomer', 'label' => 'Peluquero / groomer', 'col' => 4],
    ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'hora', 'label' => 'Hora', 'type' => 'time', 'col' => 4],
    ['name' => 'precio', 'label' => 'Precio', 'type' => 'money', 'default' => '0', 'col' => 4],
    ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'options' => ['Pendiente', 'En proceso', 'Terminado', 'Entregado', 'Cancelado'], 'required' => true, 'col' => 12],
    ['name' => 'observaciones', 'label' => 'Observaciones', 'col' => 12],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

