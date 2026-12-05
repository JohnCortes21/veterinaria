<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/menu.php';
if (!is_logged() || !item_visible(page_roles('mascotas.php'))) redirect('login.php');
if (user()['rol'] === 'auxiliar') { flash('danger', 'El rol Auxiliar no tiene acceso a cartillas clínicas.'); redirect('mascotas.php'); }
$id = (int)($_GET['id'] ?? 0);
$m = qrow("SELECT m.*, c.nombres cliente, c.telefono FROM mascotas m JOIN clientes c ON c.id=m.cliente_id WHERE m.id=?", [$id]);
if (!$m) { flash('danger', 'Mascota no encontrada.'); redirect('mascotas.php'); }
$vac = qall("SELECT v.*, u.nombre vet FROM vacunas v LEFT JOIN usuarios u ON u.id=v.veterinario_id WHERE mascota_id=? ORDER BY fecha_aplicacion", [$id]);
$des = qall("SELECT d.*, u.nombre vet FROM desparasitaciones d LEFT JOIN usuarios u ON u.id=d.veterinario_id WHERE mascota_id=? ORDER BY fecha", [$id]);
$logo = logo_url();
?><!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Cartilla · <?= e($m['nombre']) ?></title>
<link href="<?= url("assets/vendor/bootstrap/bootstrap.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/icons/bootstrap-icons.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/nunito/nunito.css") ?>" rel="stylesheet">
<style>
body{background:#e9f1f3;font-family:'Nunito',sans-serif}
.sheet{width:800px;max-width:100%;margin:20px auto;background:#fff;padding:34px 44px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.1);position:relative;overflow:hidden}
.sheet::before{content:"";position:absolute;inset:0 0 auto 0;height:10px;background:linear-gradient(90deg,#14b8a6,#0e8aa3,#fb923c)}
.head{display:flex;align-items:center;gap:16px;border-bottom:2px solid #d8eeee;padding-bottom:12px;margin-bottom:14px}.head img{height:64px}.head h2{margin:0;font-weight:800;color:#0b4f5f;font-size:1.4rem}
.box{background:#f3fbfa;border:1px solid #d8eeee;border-radius:12px;padding:10px 14px;font-size:.92rem}
h5{font-weight:800;color:#0e8aa3;margin:20px 0 8px}
table{font-size:.85rem}th{background:#e4f6f4!important;color:#0b4f5f}
@media print{body{background:#fff}.sheet{box-shadow:none;margin:0;width:100%}.no-print{display:none!important}}
</style></head><body>
<div class="text-center no-print mt-3"><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button> <a class="btn btn-light border" href="javascript:window.close()">Cerrar</a></div>
<div class="sheet">
  <div class="head"><?php if ($logo): ?><img src="<?= $logo ?>" alt=""><?php endif; ?>
    <div class="flex-grow-1"><h2><?= e(setting('empresa_nombre')) ?></h2><small class="text-muted"><?= e(setting('empresa_direccion')) ?> · <?= e(setting('empresa_telefono')) ?></small></div>
    <div class="text-end"><b>CARTILLA DE VACUNACIÓN</b><br><small>Emitida: <?= fdate(date('Y-m-d')) ?></small></div></div>
  <div class="row g-2">
    <div class="col-6"><div class="box"><b>Nombre:</b> <?= e($m['nombre']) ?><br><b>Especie:</b> <?= e($m['especie']) ?> · <b>Raza:</b> <?= e($m['raza'] ?: '—') ?><br><b>Sexo:</b> <?= e($m['sexo']) ?> · <b>Color:</b> <?= e($m['color'] ?: '—') ?></div></div>
    <div class="col-6"><div class="box"><b>Nacimiento:</b> <?= fdate($m['fecha_nacimiento']) ?> (<?= e(edad_texto($m['fecha_nacimiento'])) ?>)<br><b>Microchip:</b> <?= e($m['microchip'] ?: '—') ?><br><b>Propietario:</b> <?= e($m['cliente']) ?> · <?= e($m['telefono']) ?></div></div>
  </div>
  <h5><i class="bi bi-shield-check"></i> Vacunas aplicadas</h5>
  <table class="table table-bordered table-sm"><thead><tr><th>Fecha</th><th>Vacuna</th><th>Lote</th><th>Próxima dosis</th><th>Veterinario</th></tr></thead><tbody>
    <?php foreach ($vac as $v): ?><tr><td><?= fdate($v['fecha_aplicacion']) ?></td><td><?= e($v['vacuna']) ?></td><td><?= e($v['lote'] ?: '—') ?></td><td><?= fdate($v['proxima_dosis']) ?></td><td><?= e($v['vet'] ?: '—') ?></td></tr><?php endforeach; ?>
    <?php for ($i = count($vac); $i < 8; $i++): ?><tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr><?php endfor; ?></tbody></table>
  <h5><i class="bi bi-bug"></i> Desparasitaciones</h5>
  <table class="table table-bordered table-sm"><thead><tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th>Peso</th><th>Próxima dosis</th></tr></thead><tbody>
    <?php foreach ($des as $d): ?><tr><td><?= fdate($d['fecha']) ?></td><td><?= e($d['tipo']) ?></td><td><?= e($d['producto']) ?></td><td><?= $d['peso'] !== null ? num($d['peso'], 1) . ' kg' : '—' ?></td><td><?= fdate($d['proxima_dosis']) ?></td></tr><?php endforeach; ?>
    <?php for ($i = count($des); $i < 5; $i++): ?><tr><td>&nbsp;</td><td></td><td></td><td></td><td></td></tr><?php endfor; ?></tbody></table>
</div></body></html>
