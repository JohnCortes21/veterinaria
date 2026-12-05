<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/menu.php';
if (!is_logged() || !item_visible(page_roles('ventas.php'))) redirect('login.php');
$id = (int)($_GET['id'] ?? 0);
$v = qrow("SELECT v.*, c.nombres cliente, c.num_doc, c.tipo_doc, u.nombre vendedor, m.nombre mascota
           FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=v.usuario_id LEFT JOIN mascotas m ON m.id=v.mascota_id WHERE v.id=?", [$id]);
if (!$v) { flash('danger', 'Venta no encontrada.'); redirect('ventas.php'); }
$det = qall('SELECT * FROM venta_detalle WHERE venta_id=?', [$id]);
$logo = logo_url();
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Ticket <?= e($v['numero']) ?></title>
<link href="<?= url("assets/vendor/bootstrap/bootstrap.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/icons/bootstrap-icons.min.css") ?>" rel="stylesheet">
<link href="<?= url('assets/css/app.css') ?>" rel="stylesheet">
<style>body{background:#eef3f7}@media print{body{background:#fff}.no-print{display:none!important}.ticket{width:100%}}</style></head>
<body class="py-3">
<div class="text-center no-print mb-3">
  <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
  <a class="btn btn-light border" href="javascript:window.close()">Cerrar</a>
</div>
<div class="ticket shadow-sm">
  <div class="text-center">
    <?php if ($logo): ?><img src="<?= $logo ?>" style="max-height:60px;max-width:140px" alt=""><br><?php endif; ?>
    <b style="font-size:14px"><?= e(setting('empresa_nombre')) ?></b><br>
    <?php if (setting('empresa_razon_social')): ?><?= e(setting('empresa_razon_social')) ?><br><?php endif; ?>
    <?php if (setting('empresa_ruc')): ?>RUC: <?= e(setting('empresa_ruc')) ?><br><?php endif; ?>
    <?= e(setting('empresa_direccion')) ?><br>
    <?php if (setting('empresa_telefono')): ?>Tel: <?= e(setting('empresa_telefono')) ?><?php endif; ?>
  </div>
  <hr>
  <div><b>TICKET <?= e($v['numero']) ?></b> <?= $v['estado'] === 'Anulada' ? '<b>(ANULADO)</b>' : '' ?></div>
  <div>Fecha: <?= fdatetime($v['fecha']) ?></div>
  <div>Cliente: <?= e($v['cliente'] ?: 'Público general') ?></div>
  <?php if ($v['num_doc']): ?><div><?= e($v['tipo_doc']) ?>: <?= e($v['num_doc']) ?></div><?php endif; ?>
  <?php if ($v['mascota']): ?><div>Paciente: <?= e($v['mascota']) ?></div><?php endif; ?>
  <div>Atendió: <?= e($v['vendedor']) ?></div>
  <hr>
  <table>
    <tr><th>Cant</th><th>Descripción</th><th style="text-align:right">Importe</th></tr>
    <?php foreach ($det as $d): ?>
      <tr><td><?= num($d['cantidad'], $d['cantidad'] == floor($d['cantidad']) ? 0 : 2) ?></td><td><?= e($d['descripcion']) ?><br><small>@ <?= money($d['precio']) ?></small></td><td style="text-align:right"><?= num($d['subtotal']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <hr>
  <table>
    <tr><td>Subtotal</td><td style="text-align:right"><?= money($v['subtotal']) ?></td></tr>
    <?php if ($v['descuento'] > 0): ?><tr><td>Descuento</td><td style="text-align:right">-<?= money($v['descuento']) ?></td></tr><?php endif; ?>
    <tr><td><?= e(setting('impuesto_nombre')) ?> (<?= e(setting('impuesto_porcentaje')) ?>%)</td><td style="text-align:right"><?= money($v['impuesto']) ?></td></tr>
    <tr><td><b>TOTAL</b></td><td style="text-align:right"><b><?= money($v['total']) ?></b></td></tr>
    <tr><td>Pago</td><td style="text-align:right"><?= e($v['metodo_pago']) ?></td></tr>
    <?php if ((float)$v['saldo'] > 0): ?><tr><td><b>Saldo pendiente</b></td><td style="text-align:right"><b><?= money($v['saldo']) ?></b></td></tr><?php endif; ?>
  </table>
  <hr>
  <div class="text-center"><?= nl2br(e(setting('mensaje_ticket'))) ?></div>
</div>
<?php if (!empty($_GET['auto'])): ?><script>window.onload=()=>setTimeout(()=>window.print(),400)</script><?php endif; ?>
</body></html>
