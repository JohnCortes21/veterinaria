<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

$m = (isset($_GET['m']) && preg_match('/^\d{4}-\d{2}$/', $_GET['m'])) ? $_GET['m'] : date('Y-m');
$first = strtotime($m . '-01');
$daysIn = (int)date('t', $first);
$startDow = (int)date('N', $first);            // 1=lunes
$prev = date('Y-m', strtotime('-1 month', $first));
$next = date('Y-m', strtotime('+1 month', $first));
$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];

$vet = (int)($_GET['vet'] ?? 0);
$sql = "SELECT c.id, c.fecha, c.hora, c.tipo, c.estado, m.nombre mascota, m.especie FROM citas c JOIN mascotas m ON m.id=c.mascota_id
        WHERE c.fecha BETWEEN ? AND ? AND c.estado <> 'Cancelada'" . ($vet ? " AND c.veterinario_id = $vet" : '') . " ORDER BY c.hora";
$por = [];
foreach (qall($sql, [$m . '-01', $m . '-' . $daysIn]) as $r) $por[$r['fecha']][] = $r;
$total = array_sum(array_map('count', $por));
$colores = ['Programada' => 'info', 'Confirmada' => 'primary', 'Atendida' => 'success', 'No asistió' => 'warning'];

$pageTitle = 'Calendario de citas';
$pageSubtitle = $meses[(int)date('n', $first)] . ' ' . date('Y', $first) . ' · ' . $total . ' citas';
include __DIR__ . '/includes/header.php';
?>
<div class="vc-card">
  <div class="toolbar">
    <a class="btn btn-outline-primary" href="?m=<?= $prev ?><?= $vet ? '&vet=' . $vet : '' ?>"><i class="bi bi-chevron-left"></i></a>
    <h4 class="fw-bold mb-0 mx-2"><?= $meses[(int)date('n', $first)] ?> <?= date('Y', $first) ?></h4>
    <a class="btn btn-outline-primary" href="?m=<?= $next ?><?= $vet ? '&vet=' . $vet : '' ?>"><i class="bi bi-chevron-right"></i></a>
    <a class="btn btn-light border" href="?m=<?= date('Y-m') ?>">Hoy</a>
    <form class="ms-auto d-flex gap-2" method="get"><input type="hidden" name="m" value="<?= e($m) ?>">
      <select name="vet" class="form-select w-auto" onchange="this.form.submit()"><option value="0">Todos los veterinarios</option>
        <?php foreach (veterinarios_options() as $v): ?><option value="<?= $v['id'] ?>" <?= $vet == $v['id'] ? 'selected' : '' ?>><?= e($v['label']) ?></option><?php endforeach; ?></select></form>
    <a href="citas.php?nuevo=1" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva cita</a>
  </div>
  <div class="cal-wrap">
    <div class="cal-grid cal-head"><?php foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d): ?><div><?= $d ?></div><?php endforeach; ?></div>
    <div class="cal-grid">
      <?php for ($i = 1; $i < $startDow; $i++): ?><div class="cal-cell empty"></div><?php endfor; ?>
      <?php for ($d = 1; $d <= $daysIn; $d++):
          $date = sprintf('%s-%02d', $m, $d); $ev = $por[$date] ?? []; $isToday = $date === date('Y-m-d'); ?>
        <div class="cal-cell <?= $isToday ? 'today' : '' ?>">
          <div class="d-flex justify-content-between align-items-center">
            <a class="cal-day" href="citas.php?dia=<?= $date ?>"><?= $d ?></a>
            <a class="cal-add" href="citas.php?nuevo=1&fecha=<?= $date ?>" title="Agendar cita"><i class="bi bi-plus-circle-fill"></i></a>
          </div>
          <?php foreach (array_slice($ev, 0, 3) as $c): ?>
            <a href="citas.php?dia=<?= $date ?>" class="cal-ev bs-<?= $colores[$c['estado']] ?? 'secondary' ?>" title="<?= e($c['mascota'] . ' · ' . $c['tipo'] . ' · ' . $c['estado']) ?>">
              <b><?= ftime($c['hora']) ?></b> <?= especie_icon($c['especie']) ?> <?= e($c['mascota']) ?></a>
          <?php endforeach; ?>
          <?php if (count($ev) > 3): ?><a class="cal-more" href="citas.php?dia=<?= $date ?>">+<?= count($ev) - 3 ?> más</a><?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>
  <div class="p-3 border-top small d-flex gap-3 flex-wrap">
    <?php foreach (['Programada' => 'info', 'Confirmada' => 'primary', 'Atendida' => 'success', 'No asistió' => 'warning'] as $k => $v): ?><span class="badge-soft bs-<?= $v ?>"><?= $k ?></span><?php endforeach; ?>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php';
