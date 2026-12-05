<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

$productos = qall("SELECT p.id, p.codigo, p.nombre, p.tipo, p.unidad, p.precio_venta AS precio, p.stock, c.nombre AS categoria
                   FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id WHERE p.activo=1 ORDER BY p.tipo DESC, p.nombre");
$clientes  = qall("SELECT id, nombres, num_doc FROM clientes WHERE activo=1 ORDER BY nombres");
$mascotas  = qall("SELECT id, cliente_id, nombre, especie FROM mascotas WHERE activo=1 ORDER BY nombre");
$cats      = array_values(array_unique(array_filter(array_column($productos, 'categoria'))));

$pageTitle = 'Punto de venta';
$pageSubtitle = 'Cobro de productos y servicios';
include __DIR__ . '/includes/header.php';
?>
<div class="pos-grid">
  <!-- Catálogo -->
  <div class="vc-card">
    <div class="toolbar pb-2">
      <div class="search-box"><i class="bi bi-search"></i><input id="posSearch" class="form-control" placeholder="Buscar producto o servicio…" autofocus></div>
      <div class="btn-group" id="posTipo">
        <button type="button" class="btn btn-outline-primary active" data-tipo="">Todos</button>
        <button type="button" class="btn btn-outline-primary" data-tipo="Servicio">Servicios</button>
        <button type="button" class="btn btn-outline-primary" data-tipo="Producto">Productos</button>
      </div>
    </div>
    <div class="px-3 pb-2 d-flex flex-wrap gap-2" id="posCats">
      <?php foreach ($cats as $c): ?><button type="button" class="badge-soft bs-secondary border-0" data-cat="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?>
    </div>
    <div class="p-3 pt-1"><div class="prod-grid" id="prodGrid"></div></div>
  </div>

  <!-- Carrito -->
  <div class="vc-card" style="position:sticky;top:86px">
    <div class="vc-card-h"><h5><i class="bi bi-cart3 text-primary me-2"></i>Venta actual</h5>
      <button class="btn btn-sm btn-light border" id="btnClear"><i class="bi bi-trash3"></i> Vaciar</button></div>
    <div class="vc-card-b">
      <div class="row g-2 mb-2">
        <div class="col-12"><select id="cliente" class="form-select form-select-sm">
          <option value="">Cliente: público general</option>
          <?php foreach ($clientes as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombres']) ?><?= $c['num_doc'] ? ' · ' . e($c['num_doc']) : '' ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-12"><select id="mascota" class="form-select form-select-sm" disabled><option value="">Mascota (opcional)</option></select></div>
      </div>
      <div class="cart-lines" id="cartLines"></div>
      <div class="small mt-2">
        <div class="d-flex justify-content-between"><span>Subtotal</span><b id="tSub">0</b></div>
        <div class="d-flex justify-content-between align-items-center"><span>Descuento</span>
          <input type="number" id="descuento" min="0" step="0.01" value="0" class="form-control form-control-sm text-end" style="width:110px"></div>
        <div class="d-flex justify-content-between"><span id="lblImp">Impuesto</span><b id="tImp">0</b></div>
      </div>
      <div class="total-box mt-2 d-flex justify-content-between align-items-center">
        <span class="fw-bold text-secondary">TOTAL</span><span class="big" id="tTotal">0</span>
      </div>
      <div class="row g-2 mt-2">
        <div class="col-12"><select id="metodo" class="form-select">
          <option>Efectivo</option><option>Tarjeta</option><option>Yape/Plin</option><option>Transferencia</option><option>Otro</option><option value="Crédito">Crédito (por cobrar)</option></select></div>
        <div class="col-12"><input id="obs" class="form-control form-control-sm" placeholder="Observaciones (opcional)"></div>
      </div>
      <button class="btn btn-primary w-100 btn-lg mt-3" id="btnPay"><i class="bi bi-check2-circle me-1"></i> Cobrar y emitir ticket</button>
    </div>
  </div>
</div>

<?php
$extraScripts = '<script>window.POS=' . json_encode([
    'productos' => $productos, 'mascotas' => $mascotas,
    'rate' => (float)setting('impuesto_porcentaje', 18), 'incl' => setting('precios_incluyen_impuesto', '1') === '1',
    'taxName' => setting('impuesto_nombre', 'IGV'), 'ticket' => url('ticket.php?auto=1&id='), 'save' => url('ajax/pos_save.php'),
], JSON_UNESCAPED_UNICODE) . ';</script><script src="' . url('assets/js/pos.js') . '?v=' . APP_VERSION . '"></script>';
include __DIR__ . '/includes/footer.php';
