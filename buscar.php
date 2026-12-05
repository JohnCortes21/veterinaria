<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_logged()) redirect('login.php');
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$groups = [];
if (mb_strlen($q) >= 2) {
    if (item_visible(page_roles('clientes.php')))
        $groups[] = ['Clientes', 'bi-people-fill', '#38bdf8,#2563eb', 'clientes.php', qall("SELECT id, nombres t, CONCAT_WS(' · ', NULLIF(num_doc,''), NULLIF(telefono,'')) s FROM clientes WHERE nombres LIKE ? OR num_doc LIKE ? OR telefono LIKE ? OR email LIKE ? ORDER BY nombres LIMIT 8", [$like, $like, $like, $like]), fn($r) => 'cliente_ver.php?id=' . (int)$r['id']];
    if (item_visible(page_roles('mascotas.php')))
        $groups[] = ['Mascotas', 'bi-suit-heart-fill', '#fb923c,#ea5800', 'mascotas.php', qall("SELECT m.id, m.nombre t, m.foto, m.especie, CONCAT_WS(' · ', m.especie, NULLIF(m.raza,''), c.nombres) s FROM mascotas m JOIN clientes c ON c.id=m.cliente_id WHERE m.nombre LIKE ? OR m.microchip LIKE ? OR m.raza LIKE ? OR c.nombres LIKE ? ORDER BY m.nombre LIMIT 8", [$like, $like, $like, $like]), fn($r) => user()['rol'] === 'auxiliar' ? 'mascotas.php?q=' . urlencode($r['t']) : 'mascota_ver.php?id=' . (int)$r['id']];
    if (item_visible(page_roles('productos.php')))
        $groups[] = ['Productos y servicios', 'bi-box-seam-fill', '#34d399,#047857', 'productos.php', qall("SELECT id, nombre t, CONCAT_WS(' · ', NULLIF(codigo,''), tipo) s FROM productos WHERE nombre LIKE ? OR codigo LIKE ? ORDER BY nombre LIMIT 8", [$like, $like]), fn($r) => 'productos.php?q=' . urlencode($r['t'])];
    if (item_visible(page_roles('ventas.php')))
        $groups[] = ['Ventas', 'bi-receipt', '#4ade80,#15803d', 'ventas.php', qall("SELECT v.id, v.numero t, CONCAT_WS(' · ', DATE_FORMAT(v.fecha,'%d/%m/%Y'), v.estado, c.nombres) s FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id WHERE v.numero LIKE ? OR c.nombres LIKE ? ORDER BY v.id DESC LIMIT 8", [$like, $like]), fn($r) => 'ticket.php?id=' . (int)$r['id']];
}
$total = array_sum(array_map(fn($g) => count($g[4]), $groups));
$pageTitle = 'Búsqueda';
$pageSubtitle = $q !== '' ? '«' . $q . '» · ' . $total . ' resultado' . ($total == 1 ? '' : 's') : 'Busque clientes, mascotas, productos o ventas';
include __DIR__ . '/includes/header.php';
?>
<div class="vc-card p-3 mb-4">
  <form method="get" class="d-flex gap-2">
    <div class="gsearch flex-grow-1" style="max-width:none"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cliente, mascota, microchip, producto, N° de venta…" autofocus></div>
    <button class="btn btn-primary px-4"><i class="bi bi-search me-1"></i> Buscar</button>
  </form>
</div>
<?php if (mb_strlen($q) < 2): ?>
  <div class="vc-card"><div class="empty-state"><i class="bi bi-search"></i>Escriba al menos 2 caracteres para buscar</div></div>
<?php elseif (!$total): ?>
  <div class="vc-card"><div class="empty-state"><i class="bi bi-emoji-frown"></i>Sin resultados para «<?= e($q) ?>»</div></div>
<?php else: ?>
  <div class="row g-3">
  <?php foreach ($groups as [$title, $ico, $grad, $page, $rows, $link]): if (!$rows) continue; [$ca, $cb] = explode(',', $grad); ?>
    <div class="col-lg-6"><div class="vc-card p-3 h-100 sr-group">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold mb-0"><?= e($title) ?> <span class="badge-soft bs-secondary"><?= count($rows) ?></span></h6>
        <a href="<?= e($page . '?q=' . urlencode($q)) ?>" class="small fw-bold text-decoration-none">Ver todo <i class="bi bi-arrow-right"></i></a>
      </div>
      <?php foreach ($rows as $r): ?>
        <a class="sr-item" href="<?= e($link($r)) ?>">
          <?php if (isset($r['foto']) || isset($r['especie'])): echo pet_ava($r, 'pet-ava bg-primary-soft'); else: ?>
            <span class="sr-ico" style="background:linear-gradient(135deg,<?= $ca ?>,<?= $cb ?>)"><i class="bi <?= $ico ?>"></i></span>
          <?php endif; ?>
          <div class="lh-sm"><b><?= e($r['t']) ?></b><br><small class="text-muted"><?= e($r['s'] ?? '') ?></small></div>
          <i class="bi bi-chevron-right ms-auto text-muted"></i>
        </a>
      <?php endforeach; ?>
    </div></div>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
