<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/crm.php';

$meta = crm_segmentos_meta();
$seg = $_GET['seg'] ?? 'VIP';
if (!isset($meta[$seg])) $seg = 'VIP';

/* Guardar el mensaje personalizado del segmento */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'msg') {
    csrf_check();
    $s = $_POST['seg'] ?? '';
    if (isset($meta[$s])) { setting_save('crm_msg_' . md5($s), trim((string)$_POST['mensaje'])); flash('success', 'Mensaje del segmento «' . e($s) . '» guardado.'); }
    redirect('campanas.php?seg=' . urlencode($s));
}

$cli = crm_clientes();
$cnt = array_fill_keys(array_keys($meta), 0);
foreach ($cli as $c) $cnt[$c['segmento']]++;
$lista = array_values(array_filter($cli, fn($c) => $c['segmento'] === $seg));
$msgBase = setting('crm_msg_' . md5($seg), '') ?: $meta[$seg][3];
[$col, $ico, $desc] = $meta[$seg];

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="segmento_' . preg_replace('/\W+/', '_', $seg) . '_' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Cliente', 'Teléfono', 'Email', 'Mascotas', 'Compras', 'Total comprado', 'Última compra', 'Segmento']);
    foreach ($lista as $c) fputcsv($o, [$c['nombres'], $c['telefono'], $c['email'], $c['mascotas'], $c['n'], $c['total'], $c['ultima'], $c['segmento']]);
    exit;
}

$pageTitle = 'Segmentos y campañas';
$pageSubtitle = 'Segmentación automática y mensajes por WhatsApp';
include __DIR__ . '/includes/header.php';
?>
<div class="mod-hero" style="--a:<?= $col ?>;--b:#4f46e5"><div class="mh-ico"><i class="bi bi-megaphone-fill"></i></div>
  <div class="mh-txt"><h2>Segmentos y campañas</h2><p>Los clientes se clasifican solos según sus compras. Elija un segmento, personalice el mensaje y contáctelos con un clic.</p></div>
  <div class="mh-act"><a class="btn btn-light fw-bold" href="?seg=<?= urlencode($seg) ?>&csv=1"><i class="bi bi-filetype-csv me-1"></i> Exportar CSV</a></div></div>

<div class="row g-3 mb-3">
<?php foreach ($meta as $n => [$c, $i, $d]): ?>
  <div class="col-6 col-md-4 col-xl-2"><a class="seg-card <?= $n === $seg ? 'active' : '' ?>" style="--c:<?= $c ?>" href="?seg=<?= urlencode($n) ?>">
    <div class="d-flex justify-content-between align-items-start"><span class="si"><i class="bi <?= $i ?>"></i></span><span class="sn"><?= $cnt[$n] ?></span></div>
    <div class="fw-bold mt-2"><?= e($n) ?></div></a></div>
<?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-xl-4"><div class="vc-card p-3 h-100">
    <h5 class="fw-bold"><?= crm_seg_badge($seg) ?> <span class="ms-1">Mensaje de campaña</span></h5>
    <p class="small text-muted"><?= e($desc) ?>. Use <code>{cliente}</code> y <code>{empresa}</code> para personalizar.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="msg"><input type="hidden" name="seg" value="<?= e($seg) ?>">
      <div class="msg-box"><textarea class="form-control" name="mensaje" id="msgTxt" rows="7"><?= e($msgBase) ?></textarea></div>
      <div class="d-flex gap-2 mt-2"><button class="btn btn-primary flex-grow-1"><i class="bi bi-save me-1"></i> Guardar mensaje</button><button type="button" class="btn btn-light border" onclick="document.getElementById('msgTxt').value=<?= e(json_encode($meta[$seg][3], JSON_UNESCAPED_UNICODE)) ?>;actualizar()" title="Restaurar el mensaje original"><i class="bi bi-arrow-counterclockwise"></i></button></div>
    </form>
    <div class="small text-muted mt-3"><i class="bi bi-info-circle"></i> Al pulsar WhatsApp se abre el chat con el texto listo y se registra la interacción en el historial del cliente.</div>
  </div></div>
  <div class="col-xl-8"><div class="vc-card h-100">
    <div class="vc-card-h"><h5><span class="h-ico" style="background:<?= $col ?>"><i class="bi <?= $ico ?>"></i></span><?= e($seg) ?> · <?= count($lista) ?> cliente<?= count($lista) == 1 ? '' : 's' ?></h5></div>
    <div class="table-responsive"><table class="table table-vc">
      <thead><tr><th>Cliente</th><th class="text-end">Compras</th><th class="text-end">Total</th><th>Última compra</th><th class="text-end">Contactar</th></tr></thead><tbody>
      <?php if (!$lista): ?><tr><td colspan="5"><div class="empty-state"><i class="bi bi-people"></i>No hay clientes en este segmento</div></td></tr><?php endif; ?>
      <?php foreach ($lista as $c): ?>
        <tr><td><a class="fw-bold text-decoration-none" href="cliente_ver.php?id=<?= (int)$c['id'] ?>"><?= e($c['nombres']) ?></a><br><small class="text-muted"><?= e($c['telefono'] ?: 'Sin teléfono') ?> · <?= (int)$c['mascotas'] ?> mascota<?= $c['mascotas'] == 1 ? '' : 's' ?></small></td>
          <td class="text-end"><?= $c['n'] ?></td><td class="text-end"><b><?= money($c['total']) ?></b></td>
          <td><?= $c['ultima'] ? fdate($c['ultima']) . '<br><small class="text-muted">hace ' . (int)$c['dias'] . ' d</small>' : '<span class="text-muted">Nunca</span>' ?></td>
          <td class="text-end"><?php if ($c['telefono']): ?><a href="#" class="btn btn-sm btn-success wa-btn" data-cid="<?= (int)$c['id'] ?>" data-nombre="<?= e($c['nombres']) ?>" data-tel="<?= e($c['telefono']) ?>"><i class="bi bi-whatsapp"></i> Enviar</a><?php else: ?><span class="text-muted small">—</span><?php endif; ?>
            <button class="act-btn act-edit" title="Registrar seguimiento" onclick="nuevoSeg(<?= (int)$c['id'] ?>)"><i class="bi bi-telephone-forward-fill"></i></button></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </div></div>
</div>
<?php
$clientes = qall('SELECT id, nombres FROM clientes WHERE activo=1 ORDER BY nombres');
$segBack = 'campanas.php?seg=' . urlencode($seg);
include __DIR__ . '/includes/crm_modal_seg.php';
$cp = setting('codigo_pais', '51');
$GLOBALS['extraScripts'] .= '<script>
const CP=' . json_encode($cp) . ', EMP=' . json_encode(setting('empresa_nombre')) . ', SEG=' . json_encode($seg, JSON_UNESCAPED_UNICODE) . ';
function actualizar(){}
document.querySelectorAll(".wa-btn").forEach(function(b){b.addEventListener("click",function(e){e.preventDefault();
  var d=b.dataset.tel.replace(/\D+/g,"");if(d.length<=9)d=CP+d.replace(/^0+/,"");
  var m=document.getElementById("msgTxt").value.split("{cliente}").join(b.dataset.nombre).split("{empresa}").join(EMP);
  window.open("https://wa.me/"+d+"?text="+encodeURIComponent(m),"_blank","noopener");
  fetch(APP.base+"/ajax/crm_log.php",{method:"POST",keepalive:true,headers:{"Content-Type":"application/json","X-CSRF":APP.csrf},body:JSON.stringify({cliente_id:+b.dataset.cid,asunto:"Campaña «"+SEG+"»"})});
  b.classList.replace("btn-success","btn-outline-success");b.innerHTML="<i class=\"bi bi-check2\"></i> Enviado";});});
</script>';
include __DIR__ . '/includes/footer.php';
