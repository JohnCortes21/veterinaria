<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

/* Cambio rápido de estado */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'estado') {
    csrf_check();
    $ok = ['Confirmada', 'Atendida', 'Cancelada', 'No asistió'];
    if (in_array($_POST['estado'] ?? '', $ok, true)) { q('UPDATE citas SET estado=? WHERE id=?', [$_POST['estado'], (int)$_POST['id']]); audit('Cambió estado', 'Citas', 'Cita ID ' . (int)$_POST['id'] . ' → ' . $_POST['estado']); flash('success', 'Cita marcada como ' . e($_POST['estado']) . '.'); }
    redirect($_POST['back'] ?? 'citas.php');
}
$dia = (isset($_GET['dia']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['dia'])) ? $_GET['dia'] : '';
$esAuxiliar = user()['rol'] === 'auxiliar';
$cfg = [
  'where' => $dia ? "c.fecha = '" . $dia . "'" : '',
  'table' => 'citas', 'title' => 'Citas', 'single' => 'Cita', 'icon' => 'bi-calendar-check-fill', 'new_label' => 'Nueva cita',
  'sql' => "SELECT c.*, m.nombre AS mascota, m.especie, m.foto, cl.nombres AS cliente, cl.telefono AS cliente_tel, u.nombre AS vet
            FROM citas c JOIN mascotas m ON m.id=c.mascota_id JOIN clientes cl ON cl.id=m.cliente_id LEFT JOIN usuarios u ON u.id=c.veterinario_id",
  'search' => ['m.nombre', 'cl.nombres', 'c.motivo', 'u.nombre'], 'search_placeholder' => 'Buscar por mascota, cliente o motivo…',
  'order' => "(c.fecha < CURDATE()), IF(c.fecha >= CURDATE(), TO_DAYS(c.fecha), -TO_DAYS(c.fecha)), c.hora",
  'stats' => [
    ['label' => 'Citas hoy', 'sql' => "SELECT COUNT(*) FROM citas WHERE fecha=CURDATE() AND estado<>'Cancelada'", 'icon' => 'bi-calendar-day-fill', 'color' => 'k-teal'],
    ['label' => 'Pendientes hoy', 'sql' => "SELECT COUNT(*) FROM citas WHERE fecha=CURDATE() AND estado IN ('Programada','Confirmada')", 'icon' => 'bi-hourglass-split', 'color' => 'k-orange'],
    ['label' => 'Próximos 7 días', 'sql' => "SELECT COUNT(*) FROM citas WHERE fecha > CURDATE() AND fecha <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND estado IN ('Programada','Confirmada')", 'icon' => 'bi-calendar-week-fill', 'color' => 'k-blue'],
    ['label' => 'Atendidas este mes', 'sql' => "SELECT COUNT(*) FROM citas WHERE estado='Atendida' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-check2-circle', 'color' => 'k-green'],
  ],
  'filters' => [
    ['name' => 'cuando', 'label' => 'Fecha', 'column' => 'c.fecha', 'options' => ['hoy' => 'Hoy', 'manana' => 'Mañana', 'semana' => 'Próx. 7 días', 'pasadas' => 'Pasadas'],
      'custom' => ['hoy' => 'c.fecha = CURDATE()', 'manana' => 'c.fecha = DATE_ADD(CURDATE(), INTERVAL 1 DAY)', 'semana' => 'c.fecha BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)', 'pasadas' => 'c.fecha < CURDATE()']],
    ['name' => 'estado', 'label' => 'Estado', 'column' => 'c.estado', 'options' => ['Programada', 'Confirmada', 'Atendida', 'Cancelada', 'No asistió']],
    ['name' => 'tipo', 'label' => 'Tipo', 'column' => 'c.tipo', 'options' => ['Consulta', 'Vacunación', 'Desparasitación', 'Peluquería', 'Cirugía', 'Control', 'Emergencia']],
  ],
  'columns' => [
    ['key' => 'fecha', 'label' => 'Fecha y hora', 'render' => fn($r) => '<b>' . fdate($r['fecha']) . '</b><br><small class="text-primary fw-bold"><i class="bi bi-clock"></i> ' . ftime($r['hora']) . '</small>'],
    ['key' => 'mascota', 'label' => 'Paciente', 'render' => fn($r) => $esAuxiliar
      ? '<div class="d-flex align-items-center gap-2">' . pet_ava($r) . '<b>' . e($r['mascota']) . '</b></div>'
      : pet_cell($r)],
    ['key' => 'tipo', 'label' => 'Tipo', 'type' => 'badge', 'map' => ['Consulta' => 'primary', 'Vacunación' => 'info', 'Desparasitación' => 'violet', 'Peluquería' => 'pink', 'Cirugía' => 'danger', 'Control' => 'secondary', 'Emergencia' => 'danger']],
    ['key' => 'motivo', 'label' => 'Motivo', 'max' => 40],
    ['key' => 'vet', 'label' => 'Veterinario', 'type' => 'muted'],
    ['key' => 'estado', 'label' => 'Estado', 'type' => 'badge', 'map' => ['Programada' => 'info', 'Confirmada' => 'primary', 'Atendida' => 'success', 'Cancelada' => 'danger', 'No asistió' => 'warning']],
  ],
  'row_actions' => function ($r) {
    $back = e($_SERVER['REQUEST_URI']);
    $h = '';
    $btn = fn($est, $ico, $cls, $tit) => '<form method="post" class="d-inline">' . csrf_field() . '<input type="hidden" name="action" value="estado"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><input type="hidden" name="estado" value="' . $est . '"><input type="hidden" name="back" value="' . e($_SERVER['REQUEST_URI']) . '"><button class="act-btn ' . $cls . ' me-1" title="' . $tit . '"><i class="bi ' . $ico . '"></i></button></form>';
    if (in_array($r['estado'], ['Programada'], true)) $h .= $btn('Confirmada', 'bi-check2', 'act-view', 'Confirmar');
    if (in_array($r['estado'], ['Programada', 'Confirmada'], true)) $h .= $btn('Atendida', 'bi-check2-all', 'act-view', 'Marcar atendida') . $btn('Cancelada', 'bi-x-lg', 'act-del', 'Cancelar');
    $wa = wa_link($r['cliente_tel'], wa_msg('tiene una cita el ' . fdate($r['fecha']) . ' a las ' . ftime($r['hora']) . ' (' . $r['tipo'] . ')', $r['cliente'], $r['mascota']));
    if ($wa) $h .= '<a class="act-btn me-1" style="background:#dcfce7;color:#16a34a" target="_blank" href="' . e($wa) . '" title="Enviar recordatorio por WhatsApp"><i class="bi bi-whatsapp"></i></a>';
    return $h;
  },
  'fields' => [
    ['name' => 'mascota_id', 'label' => 'Paciente', 'type' => 'fk', 'sql' => pet_options_sql(), 'required' => true, 'col' => 12],
    ['name' => 'fecha', 'label' => 'Fecha', 'type' => 'date', 'required' => true, 'default' => 'today', 'col' => 4],
    ['name' => 'hora', 'label' => 'Hora', 'type' => 'time', 'required' => true, 'default' => 'now', 'col' => 4],
    ['name' => 'tipo', 'label' => 'Tipo de cita', 'type' => 'select', 'options' => ['Consulta', 'Vacunación', 'Desparasitación', 'Peluquería', 'Cirugía', 'Control', 'Emergencia'], 'required' => true, 'col' => 4],
    ['name' => 'veterinario_id', 'label' => 'Veterinario', 'type' => 'fk', 'sql' => "SELECT id, nombre AS label FROM usuarios WHERE activo=1 AND rol IN ('admin','veterinario') ORDER BY nombre", 'col' => 6],
    ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'options' => ['Programada', 'Confirmada', 'Atendida', 'Cancelada', 'No asistió'], 'required' => true, 'col' => 6],
    ['name' => 'motivo', 'label' => 'Motivo de la cita', 'col' => 12],
    ['name' => 'notas', 'label' => 'Notas', 'type' => 'textarea', 'rows' => 2, 'col' => 12],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
$pageSubtitle = $dia ? 'Citas del ' . fdate($dia) : 'Agenda de atención';
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

