<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/menu.php';
if (!is_logged()) redirect('login.php');
if (!item_visible(page_roles('mascotas.php'))) { flash('danger', 'No tiene permisos.'); redirect('dashboard.php'); }
if (user()['rol'] === 'auxiliar') { flash('danger', 'El rol Auxiliar no tiene acceso a fichas clínicas.'); redirect('mascotas.php'); }

$id = (int)($_GET['id'] ?? 0);
$m = qrow("SELECT m.*, c.nombres cliente, c.telefono, c.email, c.direccion, c.id cid FROM mascotas m JOIN clientes c ON c.id=m.cliente_id WHERE m.id=?", [$id]);
if (!$m) { flash('danger', 'Mascota no encontrada.'); redirect('mascotas.php'); }

$consultas = qall("SELECT c.*, u.nombre vet FROM consultas c LEFT JOIN usuarios u ON u.id=c.veterinario_id WHERE c.mascota_id=? ORDER BY c.fecha DESC, c.id DESC", [$id]);
$vacunas   = qall("SELECT * FROM vacunas WHERE mascota_id=? ORDER BY fecha_aplicacion DESC", [$id]);
$desp      = qall("SELECT * FROM desparasitaciones WHERE mascota_id=? ORDER BY fecha DESC", [$id]);
$hosp      = qall("SELECT * FROM hospitalizaciones WHERE mascota_id=? ORDER BY fecha_ingreso DESC", [$id]);
$citas     = qall("SELECT c.*, u.nombre vet FROM citas c LEFT JOIN usuarios u ON u.id=c.veterinario_id WHERE c.mascota_id=? ORDER BY c.fecha DESC, c.hora DESC LIMIT 15", [$id]);
$grooming  = qall("SELECT * FROM peluqueria WHERE mascota_id=? ORDER BY fecha DESC", [$id]);
$pesos     = qall("SELECT fecha, peso FROM consultas WHERE mascota_id=? AND peso IS NOT NULL ORDER BY fecha", [$id]);

$pageTitle = 'Ficha de ' . $m['nombre'];
$pageSubtitle = 'Historial clínico completo';
$useCharts = count($pesos) > 1;
include __DIR__ . '/includes/header.php';
?>
<div class="vc-card p-4 mb-4">
  <div class="pet-hero">
    <div class="pet-photo"><?php $ph = upload_url($m['foto'] ?? null); echo $ph ? '<img src="' . e($ph) . '" alt="' . e($m['nombre']) . '">' : especie_icon($m['especie']); ?></div>
    <div class="flex-grow-1">
      <h3 class="fw-bold mb-1"><?= e($m['nombre']) ?>
        <span class="badge-soft <?= $m['sexo'] === 'Macho' ? 'bs-info' : 'bs-pink' ?> fs-6 align-middle"><?= e($m['sexo']) ?></span>
        <?php if (!$m['activo']): ?><span class="badge-soft bs-secondary fs-6">Inactivo</span><?php endif; ?></h3>
      <div class="text-muted"><?= e($m['especie']) ?><?= $m['raza'] ? ' · ' . e($m['raza']) : '' ?> · <?= e(edad_texto($m['fecha_nacimiento'])) ?></div>
      <div class="mt-2"><a href="cliente_ver.php?id=<?= (int)$m['cid'] ?>" class="fw-bold text-decoration-none"><i class="bi bi-person-fill"></i> <?= e($m['cliente']) ?></a>
        <?php if ($m['telefono']): ?> · <i class="bi bi-telephone"></i> <?= e($m['telefono']) ?><?php endif; ?></div>
    </div>
    <div class="d-flex gap-2 flex-wrap no-print">
      <a href="citas.php?nuevo=1&mascota_id=<?= $id ?>" class="btn btn-primary"><i class="bi bi-calendar-plus"></i> Cita</a>
      <a href="consultas.php?nuevo=1&mascota_id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-clipboard2-plus"></i> Consulta</a>
      <a class="btn btn-light border" target="_blank" href="cartilla.php?id=<?= $id ?>"><i class="bi bi-journal-check"></i> Cartilla de vacunas</a>
      <button class="btn btn-light border" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
    </div>
  </div>
  <hr>
  <div class="info-grid">
    <div class="it"><small>Peso</small><b><?= $m['peso'] !== null ? num($m['peso'], 2) . ' kg' : '—' ?></b></div>
    <div class="it"><small>Nacimiento</small><b><?= fdate($m['fecha_nacimiento']) ?></b></div>
    <div class="it"><small>Color</small><b><?= e($m['color'] ?: '—') ?></b></div>
    <div class="it"><small>Esterilizado</small><b><?= $m['esterilizado'] ? 'Sí' : 'No' ?></b></div>
    <div class="it"><small>Microchip</small><b><?= e($m['microchip'] ?: '—') ?></b></div>
    <div class="it" style="<?= $m['alergias'] ? 'background:#fff1f1;border-color:#f6c8c8' : '' ?>"><small>Alergias</small><b><?= e($m['alergias'] ?: 'Ninguna registrada') ?></b></div>
  </div>
  <?php if ($m['notas']): ?><div class="mt-3 small text-muted"><i class="bi bi-sticky"></i> <?= e($m['notas']) ?></div><?php endif; ?>
</div>

<div class="row g-3">
  <div class="col-xl-7">
    <div class="vc-card h-100">
      <div class="vc-card-h"><div><h5>Historia clínica</h5><small><?= count($consultas) ?> consulta(s)</small></div></div>
      <div class="vc-card-b timeline">
        <?php if (!$consultas): ?><div class="empty-state py-4"><i class="bi bi-clipboard2"></i>Sin consultas registradas</div><?php endif; ?>
        <?php foreach ($consultas as $c): ?>
          <div class="ev">
            <div class="d-flex justify-content-between flex-wrap"><b><?= fdate($c['fecha']) ?> · <?= e($c['motivo']) ?></b><small class="text-muted"><?= e($c['vet'] ?: '') ?></small></div>
            <div class="small text-muted mb-1">
              <?= $c['peso'] !== null ? '<span class="me-2">⚖ ' . num($c['peso'], 2) . ' kg</span>' : '' ?>
              <?= $c['temperatura'] !== null ? '<span class="me-2">🌡 ' . num($c['temperatura'], 1) . ' °C</span>' : '' ?>
              <?= $c['frecuencia_cardiaca'] ? '<span class="me-2">❤ ' . (int)$c['frecuencia_cardiaca'] . ' lpm</span>' : '' ?>
            </div>
            <?php if ($c['diagnostico']): ?><div><span class="badge-soft bs-primary">Dx</span> <?= nl2br(e($c['diagnostico'])) ?></div><?php endif; ?>
            <?php if ($c['tratamiento']): ?><div class="mt-1"><span class="badge-soft bs-info">Tx</span> <?= nl2br(e($c['tratamiento'])) ?></div><?php endif; ?>
            <?php if ($c['indicaciones']): ?><div class="small text-muted mt-1"><i class="bi bi-info-circle"></i> <?= nl2br(e($c['indicaciones'])) ?></div><?php endif; ?>
            <?php if ($c['proximo_control']): ?><div class="small mt-1">Próximo control: <?= due_badge($c['proximo_control']) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-5 vstack gap-3">
    <?php if ($useCharts): ?>
    <div class="vc-card"><div class="vc-card-h"><h5>Evolución del peso</h5></div>
      <div class="vc-card-b"><div class="chart-box sm"><canvas id="chPeso"></canvas></div></div></div>
    <?php endif; ?>

    <div class="vc-card"><div class="vc-card-h"><h5>Vacunas</h5><a href="vacunas.php?nuevo=1&mascota_id=<?= $id ?>" class="btn btn-sm btn-outline-primary no-print">+ Aplicar</a></div>
      <div class="vc-card-b pt-2">
        <?php if (!$vacunas): ?><small class="text-muted">Sin vacunas registradas.</small><?php endif; ?>
        <?php foreach ($vacunas as $v): ?>
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <div class="lh-sm"><b><?= e($v['vacuna']) ?></b><br><small class="text-muted"><?= fdate($v['fecha_aplicacion']) ?><?= $v['lote'] ? ' · Lote ' . e($v['lote']) : '' ?></small></div>
            <?= $v['proxima_dosis'] ? 'Próx: ' . due_badge($v['proxima_dosis']) : '' ?>
          </div>
        <?php endforeach; ?>
      </div></div>

    <div class="vc-card"><div class="vc-card-h"><h5>Desparasitación</h5></div>
      <div class="vc-card-b pt-2">
        <?php if (!$desp): ?><small class="text-muted">Sin registros.</small><?php endif; ?>
        <?php foreach ($desp as $d): ?>
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <div class="lh-sm"><b><?= e($d['producto']) ?></b> <span class="badge-soft bs-secondary"><?= e($d['tipo']) ?></span><br><small class="text-muted"><?= fdate($d['fecha']) ?></small></div>
            <?= $d['proxima_dosis'] ? 'Próx: ' . due_badge($d['proxima_dosis']) : '' ?>
          </div>
        <?php endforeach; ?>
      </div></div>

    <div class="vc-card"><div class="vc-card-h"><h5>Citas recientes</h5></div>
      <div class="vc-card-b pt-2">
        <?php if (!$citas): ?><small class="text-muted">Sin citas.</small><?php endif; ?>
        <?php foreach ($citas as $c): ?>
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <div class="lh-sm"><b><?= fdate($c['fecha']) ?> <?= ftime($c['hora']) ?></b><br><small class="text-muted"><?= e($c['tipo']) ?><?= $c['motivo'] ? ' · ' . e($c['motivo']) : '' ?></small></div>
            <?= estado_badge($c['estado']) ?>
          </div>
        <?php endforeach; ?>
      </div></div>

    <?php if ($hosp || $grooming): ?>
    <div class="vc-card"><div class="vc-card-h"><h5>Hospitalización y peluquería</h5></div>
      <div class="vc-card-b pt-2 small">
        <?php foreach ($hosp as $h): ?><div class="py-2 border-bottom"><span class="badge-soft bs-pink">Hosp.</span> <?= fdate($h['fecha_ingreso']) ?> → <?= fdate($h['fecha_alta']) ?> · <?= e($h['motivo']) ?> <span class="text-muted">(<?= e($h['estado']) ?>)</span></div><?php endforeach; ?>
        <?php foreach ($grooming as $g): ?><div class="py-2 border-bottom"><span class="badge-soft bs-violet">Spa</span> <?= fdate($g['fecha']) ?> · <?= e($g['servicio']) ?> <span class="text-muted">(<?= e($g['estado']) ?>)</span></div><?php endforeach; ?>
      </div></div>
    <?php endif; ?>
  </div>
</div>

<?php
if ($useCharts) {
    $extraScripts = '<script>new Chart(document.getElementById("chPeso"),{type:"line",data:{labels:' . json_encode(array_map(fn($p) => fdate($p['fecha']), $pesos)) .
      ',datasets:[{data:' . json_encode(array_map(fn($p) => (float)$p['peso'], $pesos)) . ',borderColor:"#14b8a6",backgroundColor:"rgba(20,184,166,.15)",fill:true,tension:.35,borderWidth:3,pointBackgroundColor:"#fff",pointBorderWidth:3,pointRadius:4}]},' .
      'options:{maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{grid:{color:"#eef3f8"}},x:{grid:{display:false}}}}});</script>';
}
include __DIR__ . '/includes/footer.php';
