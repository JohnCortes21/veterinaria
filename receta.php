<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/menu.php';
if (!is_logged() || !item_visible(page_roles('consultas.php'))) redirect('login.php');
$id = (int)($_GET['id'] ?? 0);
$c = qrow("SELECT c.*, m.nombre mascota, m.especie, m.raza, m.sexo, m.fecha_nacimiento, m.alergias, cl.nombres cliente, cl.telefono, u.nombre vet
           FROM consultas c JOIN mascotas m ON m.id=c.mascota_id JOIN clientes cl ON cl.id=m.cliente_id LEFT JOIN usuarios u ON u.id=c.veterinario_id WHERE c.id=?", [$id]);
if (!$c) { flash('danger', 'Consulta no encontrada.'); redirect('consultas.php'); }
$logo = logo_url();
?><!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Receta · <?= e($c['mascota']) ?></title>
<link href="<?= url("assets/vendor/bootstrap/bootstrap.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/icons/bootstrap-icons.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/nunito/nunito.css") ?>" rel="stylesheet">
<style>
body{background:#e9f1f3;font-family:'Nunito',sans-serif}
.sheet{width:800px;max-width:100%;margin:20px auto;background:#fff;padding:36px 44px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.1);position:relative;overflow:hidden}
.sheet::before{content:"";position:absolute;inset:0 0 auto 0;height:10px;background:linear-gradient(90deg,#14b8a6,#0e8aa3,#fb923c)}
.head{display:flex;align-items:center;gap:16px;border-bottom:2px solid #d8eeee;padding-bottom:14px;margin-bottom:16px}
.head img{height:70px}.head h2{margin:0;font-weight:800;color:#0b4f5f;font-size:1.5rem}
.box{background:#f3fbfa;border:1px solid #d8eeee;border-radius:12px;padding:10px 14px;font-size:.92rem}
.rx{font-size:3rem;font-weight:800;color:#14b8a6;line-height:1}
.sec{font-weight:800;color:#0e8aa3;text-transform:uppercase;font-size:.78rem;letter-spacing:.08em;margin:18px 0 4px}
.sign{margin-top:70px;text-align:center}.sign div{border-top:1px solid #333;width:260px;margin:0 auto;padding-top:4px}
@media print{body{background:#fff}.sheet{box-shadow:none;margin:0;width:100%}.no-print{display:none!important}}
</style></head><body>
<div class="text-center no-print mt-3"><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button> <a class="btn btn-light border" href="javascript:window.close()">Cerrar</a></div>
<div class="sheet">
  <div class="head">
    <?php if ($logo): ?><img src="<?= $logo ?>" alt=""><?php endif; ?>
    <div class="flex-grow-1"><h2><?= e(setting('empresa_nombre')) ?></h2>
      <small class="text-muted"><?= e(setting('empresa_direccion')) ?> <?= setting('empresa_telefono') ? ' · Tel. ' . e(setting('empresa_telefono')) : '' ?> <?= setting('empresa_ruc') ? ' · RUC ' . e(setting('empresa_ruc')) : '' ?></small></div>
    <div class="text-end"><b>RECETA MÉDICA VETERINARIA</b><br><small>N° <?= str_pad((string)$c['id'], 6, '0', STR_PAD_LEFT) ?> · <?= fdate($c['fecha']) ?></small></div>
  </div>
  <div class="row g-2">
    <div class="col-6"><div class="box"><b>Paciente:</b> <?= e($c['mascota']) ?><br><b>Especie/Raza:</b> <?= e($c['especie']) ?><?= $c['raza'] ? ' · ' . e($c['raza']) : '' ?><br><b>Sexo:</b> <?= e($c['sexo']) ?> · <b>Edad:</b> <?= e(edad_texto($c['fecha_nacimiento'])) ?></div></div>
    <div class="col-6"><div class="box"><b>Propietario:</b> <?= e($c['cliente']) ?><br><b>Teléfono:</b> <?= e($c['telefono'] ?: '—') ?><br><b>Peso:</b> <?= $c['peso'] !== null ? num($c['peso'], 2) . ' kg' : '—' ?> · <b>Temp.:</b> <?= $c['temperatura'] !== null ? num($c['temperatura'], 1) . ' °C' : '—' ?></div></div>
  </div>
  <?php if ($c['alergias']): ?><div class="alert alert-danger py-1 mt-2 mb-0 small"><i class="bi bi-exclamation-triangle-fill"></i> Alergias: <?= e($c['alergias']) ?></div><?php endif; ?>
  <div class="sec">Motivo de consulta</div><div><?= e($c['motivo']) ?></div>
  <?php if ($c['diagnostico']): ?><div class="sec">Diagnóstico</div><div><?= nl2br(e($c['diagnostico'])) ?></div><?php endif; ?>
  <div class="sec">Tratamiento</div>
  <div class="d-flex gap-3"><div class="rx">Rp/</div><div class="flex-grow-1" style="min-height:130px"><?= $c['tratamiento'] ? nl2br(e($c['tratamiento'])) : '<span class="text-muted">—</span>' ?></div></div>
  <?php if ($c['indicaciones']): ?><div class="sec">Indicaciones</div><div><?= nl2br(e($c['indicaciones'])) ?></div><?php endif; ?>
  <?php if ($c['proximo_control']): ?><div class="box mt-3"><i class="bi bi-calendar-check"></i> <b>Próximo control:</b> <?= fdate($c['proximo_control']) ?></div><?php endif; ?>
  <div class="sign"><div><?= e($c['vet'] ?: 'Médico veterinario') ?><br><small>Médico Veterinario</small></div></div>
</div></body></html>
