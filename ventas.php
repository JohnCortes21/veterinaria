<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/crud.php';

/* Anular venta: devuelve el stock */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'anular') {
    csrf_check();
    $id = (int)$_POST['id'];
    $v = qrow('SELECT * FROM ventas WHERE id=?', [$id]);
    if ($v && $v['estado'] === 'Pagada' && (float)$v['saldo'] < (float)$v['total'] && $v['metodo_pago'] === 'Crédito') {
        flash('danger', 'La venta ' . e($v['numero']) . ' ya tiene abonos registrados; no se puede anular.');
    } elseif ($v && $v['estado'] === 'Pagada') {
        $pdo = db(); $pdo->beginTransaction();
        try {
            foreach (qall("SELECT d.producto_id, d.cantidad FROM venta_detalle d JOIN productos p ON p.id=d.producto_id WHERE d.venta_id=? AND p.tipo='Producto'", [$id]) as $d)
                { q('UPDATE productos SET stock = stock + ? WHERE id=?', [$d['cantidad'], $d['producto_id']]); stock_move((int)$d['producto_id'], 'Anulación', (float)$d['cantidad'], 'Anulación ' . $v['numero']); }
            q("UPDATE ventas SET estado='Anulada', saldo=0 WHERE id=?", [$id]);
            $pdo->commit();
            audit('Anuló', 'Ventas', 'Venta ' . $v['numero'] . ' · total ' . $v['total']);
            flash('success', 'Venta ' . e($v['numero']) . ' anulada. El stock fue devuelto al inventario.');
        } catch (Throwable $e) { $pdo->rollBack(); flash('danger', e($e->getMessage())); }
    }
    redirect('ventas.php');
}

$cfg = [
  'table' => 'ventas', 'title' => 'Ventas', 'single' => 'Venta', 'icon' => 'bi-receipt',
  'sql' => "SELECT v.*, c.nombres AS cliente, u.nombre AS vendedor,
              (SELECT COUNT(*) FROM venta_detalle d WHERE d.venta_id=v.id) AS items
            FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=v.usuario_id",
  'search' => ['v.numero', 'c.nombres', 'u.nombre'], 'search_placeholder' => 'Buscar por N° de venta, cliente o vendedor…',
  'order' => 'v.fecha DESC, v.id DESC', 'can_add' => false, 'can_edit' => false, 'can_delete' => false,
  'stats' => [
    ['label' => 'Ventas de hoy', 'sql' => "SELECT IFNULL(SUM(total),0) FROM ventas WHERE estado='Pagada' AND DATE(fecha)=CURDATE()", 'icon' => 'bi-cash-coin', 'color' => 'k-green', 'format' => 'money'],
    ['label' => 'Ventas del mes', 'sql' => "SELECT IFNULL(SUM(total),0) FROM ventas WHERE estado='Pagada' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-graph-up-arrow', 'color' => 'k-teal', 'format' => 'money'],
    ['label' => 'Tickets del mes', 'sql' => "SELECT COUNT(*) FROM ventas WHERE estado='Pagada' AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())", 'icon' => 'bi-receipt', 'color' => 'k-blue'],
    ['label' => 'Anuladas', 'sql' => "SELECT COUNT(*) FROM ventas WHERE estado='Anulada'", 'icon' => 'bi-x-octagon-fill', 'color' => 'k-pink'],
  ],
  'filters' => [
    ['name' => 'cuando', 'label' => 'Periodo', 'column' => 'v.id', 'options' => ['hoy' => 'Hoy', 'semana' => 'Últimos 7 días', 'mes' => 'Este mes'],
      'custom' => ['hoy' => 'DATE(v.fecha)=CURDATE()', 'semana' => 'v.fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)', 'mes' => 'YEAR(v.fecha)=YEAR(CURDATE()) AND MONTH(v.fecha)=MONTH(CURDATE())']],
    ['name' => 'estado', 'label' => 'Estado', 'column' => 'v.estado', 'options' => ['Pagada', 'Anulada']],
    ['name' => 'pago', 'label' => 'Pago', 'column' => 'v.metodo_pago', 'options' => ['Efectivo', 'Tarjeta', 'Yape/Plin', 'Transferencia', 'Otro', 'Crédito']],
  ],
  'columns' => [
    ['key' => 'numero', 'label' => 'N° venta', 'render' => fn($r) => '<b class="text-primary">' . e($r['numero']) . '</b>'],
    ['key' => 'fecha', 'label' => 'Fecha', 'render' => fn($r) => fdatetime($r['fecha'])],
    ['key' => 'cliente', 'label' => 'Cliente', 'render' => fn($r) => $r['cliente'] ? e($r['cliente']) : '<span class="text-muted">Público general</span>'],
    ['key' => 'items', 'label' => 'Ítems', 'type' => 'muted'],
    ['key' => 'metodo_pago', 'label' => 'Pago', 'type' => 'badge', 'map' => ['Efectivo' => 'success', 'Tarjeta' => 'info', 'Yape/Plin' => 'violet', 'Transferencia' => 'primary', 'Otro' => 'secondary', 'Crédito' => 'warning']],
    ['key' => 'total', 'label' => 'Total', 'type' => 'money'],
    ['key' => 'vendedor', 'label' => 'Vendedor', 'type' => 'muted'],
    ['key' => 'estado', 'label' => 'Estado', 'render' => fn($r) => $r['estado'] === 'Anulada' ? '<span class="badge-soft bs-danger">Anulada</span>' : ((float)$r['saldo'] > 0 ? '<span class="badge-soft bs-warning">Por cobrar · ' . money($r['saldo']) . '</span>' : '<span class="badge-soft bs-success">Pagada</span>')],
  ],
  'row_actions' => function ($r) {
    $h = '<a href="ticket.php?id=' . (int)$r['id'] . '" target="_blank" class="act-btn act-print me-1" title="Ver ticket"><i class="bi bi-printer-fill"></i></a>';
    if ($r['estado'] === 'Pagada' && has_role(['admin'])) {
      $h .= '<form method="post" class="d-inline" data-confirm="¿Anular la venta ' . e($r['numero']) . '? El stock será devuelto.">' . csrf_field()
          . '<input type="hidden" name="action" value="anular"><input type="hidden" name="id" value="' . (int)$r['id'] . '">'
          . '<button class="act-btn act-del" title="Anular venta"><i class="bi bi-x-circle-fill"></i></button></form>';
    }
    return $h;
  },
  'fields' => [],
];
crud_handle($cfg);
$pageTitle = 'Ventas';
$pageSubtitle = 'Historial de ventas y comprobantes';
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-end mb-3"><a href="pos.php" class="btn btn-primary"><i class="bi bi-cart-plus me-1"></i> Nueva venta</a></div>
<?php
crud_render($cfg);
include __DIR__ . '/includes/footer.php';
