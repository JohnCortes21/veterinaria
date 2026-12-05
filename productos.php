<?php
require_once __DIR__ . "/includes/bootstrap.php";
require_page();
require_once __DIR__ . "/includes/crud.php";

$cats = array_column(qall("SELECT id, nombre FROM categorias WHERE activo=1 ORDER BY nombre"), 'nombre', 'id');
$cfg = [
  'table' => 'productos', 'title' => 'Productos y servicios', 'single' => 'Producto / servicio', 'icon' => 'bi-box-seam-fill', 'new_label' => 'Nuevo ítem',
  'sql' => "SELECT p.*, c.nombre AS categoria FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id",
  'search' => ['p.nombre', 'p.codigo', 'c.nombre'], 'search_placeholder' => 'Buscar por nombre, código o categoría…', 'order' => 'p.nombre',
  'stats' => [
    ['label' => 'Productos', 'sql' => "SELECT COUNT(*) FROM productos WHERE tipo='Producto' AND activo=1", 'icon' => 'bi-box-seam-fill', 'color' => 'k-blue'],
    ['label' => 'Servicios', 'sql' => "SELECT COUNT(*) FROM productos WHERE tipo='Servicio' AND activo=1", 'icon' => 'bi-heart-pulse-fill', 'color' => 'k-teal'],
    ['label' => 'Stock bajo', 'sql' => "SELECT COUNT(*) FROM productos WHERE tipo='Producto' AND activo=1 AND stock <= stock_minimo", 'icon' => 'bi-exclamation-triangle-fill', 'color' => 'k-orange'],
    ['label' => 'Valor del inventario', 'sql' => "SELECT IFNULL(SUM(stock*precio_compra),0) FROM productos WHERE tipo='Producto'", 'icon' => 'bi-currency-exchange', 'color' => 'k-green', 'format' => 'money'],
  ],
  'filters' => [
    ['name' => 'tipo', 'label' => 'Tipo', 'column' => 'p.tipo', 'options' => ['Producto', 'Servicio']],
    ['name' => 'cat', 'label' => 'Categoría', 'column' => 'p.categoria_id', 'options' => $cats],
    ['name' => 'venc', 'label' => 'Vencimiento', 'column' => 'p.id', 'options' => ['vencido' => 'Vencidos', 'prox' => 'Vencen en 30 días'], 'custom' => ['vencido' => "p.vencimiento IS NOT NULL AND p.vencimiento < CURDATE()", 'prox' => "p.vencimiento IS NOT NULL AND p.vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)"]],
    ['name' => 'stock', 'label' => 'Stock', 'column' => 'p.id', 'options' => ['bajo' => 'Stock bajo'], 'custom' => ['bajo' => "p.tipo='Producto' AND p.stock <= p.stock_minimo"]],
  ],
  'columns' => [
    ['key' => 'nombre', 'label' => 'Ítem', 'render' => fn($r) => '<div class="d-flex align-items-center gap-2"><span class="pet-ava ' . ($r['tipo'] === 'Servicio' ? 'bg-primary-soft text-primary' : 'bg-warning-subtle text-warning') . '"><i class="bi ' . ($r['tipo'] === 'Servicio' ? 'bi-heart-pulse' : 'bi-box-seam') . '"></i></span><div class="lh-sm"><b>' . e($r['nombre']) . '</b><br><small class="text-muted">' . e($r['codigo'] ?: 'Sin código') . '</small></div></div>'],
    ['key' => 'categoria', 'label' => 'Categoría', 'type' => 'muted'],
    ['key' => 'tipo', 'label' => 'Tipo', 'type' => 'badge', 'map' => ['Producto' => 'info', 'Servicio' => 'primary']],
    ['key' => 'precio_venta', 'label' => 'P. venta', 'type' => 'money'],
    ['key' => 'stock', 'label' => 'Stock', 'render' => function ($r) {
        if ($r['tipo'] === 'Servicio') return '<span class="text-muted">—</span>';
        $low = $r['stock'] <= $r['stock_minimo'];
        return '<span class="badge-soft ' . ($low ? 'bs-danger' : 'bs-success') . '">' . num($r['stock'], 0) . ' ' . e($r['unidad']) . '</span>';
    }],
    ['key' => 'vencimiento', 'label' => 'Vence', 'render' => fn($r) => $r['vencimiento'] ? due_badge($r['vencimiento']) : '—'],
    ['key' => 'activo', 'label' => 'Estado', 'type' => 'activo'],
  ],
  'fields' => [
    ['name' => 'codigo', 'label' => 'Código / SKU', 'col' => 4],
    ['name' => 'nombre', 'label' => 'Nombre', 'required' => true, 'col' => 8],
    ['name' => 'tipo', 'label' => 'Tipo', 'type' => 'select', 'options' => ['Producto', 'Servicio'], 'required' => true, 'col' => 4],
    ['name' => 'categoria_id', 'label' => 'Categoría', 'type' => 'fk', 'sql' => "SELECT id, nombre AS label FROM categorias WHERE activo=1 ORDER BY nombre", 'col' => 4],
    ['name' => 'unidad', 'label' => 'Unidad', 'default' => 'UND', 'required' => true, 'col' => 4],
    ['name' => 'precio_compra', 'label' => 'Precio de compra', 'type' => 'money', 'default' => '0', 'col' => 4],
    ['name' => 'precio_venta', 'label' => 'Precio de venta', 'type' => 'money', 'required' => true, 'col' => 4],
    ['name' => 'stock', 'label' => 'Stock actual', 'type' => 'number', 'step' => '0.01', 'default' => '0', 'col' => 4],
    ['name' => 'stock_minimo', 'label' => 'Stock mínimo', 'type' => 'number', 'step' => '0.01', 'default' => '0', 'col' => 4],
    ['name' => 'vencimiento', 'label' => 'Fecha de vencimiento', 'type' => 'date', 'col' => 6],
    ['name' => 'activo', 'label' => 'Activo', 'type' => 'checkbox', 'default' => 1, 'col' => 6],
  ],
];
crud_handle($cfg);
$pageTitle = $cfg["title"];
include __DIR__ . "/includes/header.php";
crud_render($cfg);
include __DIR__ . "/includes/footer.php";

