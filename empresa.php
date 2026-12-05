<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();

$tzList = ['America/Lima', 'America/Bogota', 'America/Guayaquil', 'America/La_Paz', 'America/Santiago', 'America/Argentina/Buenos_Aires', 'America/Montevideo', 'America/Asuncion',
           'America/Caracas', 'America/Mexico_City', 'America/Panama', 'America/Costa_Rica', 'America/Guatemala', 'America/Santo_Domingo', 'America/New_York', 'America/Los_Angeles', 'Europe/Madrid', 'UTC'];
$dateFormats = ['d/m/Y' => 'DD/MM/AAAA (22/10/2026)', 'm/d/Y' => 'MM/DD/AAAA (10/22/2026)', 'Y-m-d' => 'AAAA-MM-DD (2026-10-22)', 'd-m-Y' => 'DD-MM-AAAA (22-10-2026)'];
$monedas = [
    ['PEN', 'S/', 'Sol peruano'], ['USD', '$', 'Dólar estadounidense'], ['EUR', '€', 'Euro'], ['MXN', '$', 'Peso mexicano'],
    ['COP', '$', 'Peso colombiano'], ['CLP', '$', 'Peso chileno'], ['ARS', '$', 'Peso argentino'], ['BOB', 'Bs', 'Boliviano'],
    ['UYU', '$U', 'Peso uruguayo'], ['PYG', '₲', 'Guaraní'], ['DOP', 'RD$', 'Peso dominicano'], ['GTQ', 'Q', 'Quetzal'],
    ['CRC', '₡', 'Colón costarricense'], ['PAB', 'B/.', 'Balboa'], ['VES', 'Bs.S', 'Bolívar'], ['BRL', 'R$', 'Real brasileño'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $err = [];
    $in = fn($k, $d = '') => trim((string)($_POST[$k] ?? $d));

    $nombre = $in('empresa_nombre');
    if ($nombre === '') $err[] = 'El nombre de la empresa es obligatorio.';

    $sepDec = $in('sep_decimal', '.');
    $sepMil = $_POST['sep_miles'] ?? ',';
    if (!in_array($sepDec, ['.', ','], true)) $err[] = 'Separador decimal no válido.';
    if (!in_array($sepMil, [',', '.', ' ', "'", ''], true)) $err[] = 'Separador de miles no válido.';
    if ($sepDec === $sepMil) $err[] = 'El separador decimal y el de miles no pueden ser iguales.';
    $dec = (int)$in('num_decimales', 2);
    if ($dec < 0 || $dec > 4) $err[] = 'Los decimales deben estar entre 0 y 4.';
    $imp = (float)str_replace(',', '.', $in('impuesto_porcentaje', 18));
    if ($imp < 0 || $imp > 100) $err[] = 'El porcentaje de impuesto debe estar entre 0 y 100.';
    $tz = $in('zona_horaria', 'America/Lima');
    if (!in_array($tz, timezone_identifiers_list(), true)) $err[] = 'Zona horaria no válida.';
    $ff = $in('formato_fecha', 'd/m/Y');
    if (!isset($dateFormats[$ff])) $err[] = 'Formato de fecha no válido.';

    // Logo
    $logo = setting('empresa_logo');
    if (!empty($_POST['quitar_logo'])) {
        if ($logo && is_file(BASE_PATH . '/uploads/' . $logo)) @unlink(BASE_PATH . '/uploads/' . $logo);
        $logo = '';
    }
    if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $f = $_FILES['logo'];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $info = @getimagesize($f['tmp_name']);
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true) || !$info) $err[] = 'El logo debe ser una imagen PNG, JPG, GIF o WEBP.';
        elseif ($f['size'] > 2 * 1024 * 1024) $err[] = 'El logo no puede superar los 2 MB.';
        else {
            if ($logo && is_file(BASE_PATH . '/uploads/' . $logo)) @unlink(BASE_PATH . '/uploads/' . $logo);
            $logo = 'logo_' . time() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            if (!is_dir(BASE_PATH . '/uploads')) mkdir(BASE_PATH . '/uploads', 0775, true);
            move_uploaded_file($f['tmp_name'], BASE_PATH . '/uploads/' . $logo);
        }
    } elseif (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        $err[] = 'No se pudo subir el logo (código ' . (int)$_FILES['logo']['error'] . ').';
    }

    if ($err) {
        flash('danger', implode('<br>', array_map('e', $err)));
    } else {
        $vals = [
            'empresa_nombre' => $nombre, 'empresa_razon_social' => $in('empresa_razon_social'), 'empresa_ruc' => $in('empresa_ruc'),
            'empresa_direccion' => $in('empresa_direccion'), 'empresa_telefono' => $in('empresa_telefono'), 'empresa_email' => $in('empresa_email'),
            'empresa_web' => $in('empresa_web'), 'empresa_logo' => $logo,
            'moneda_simbolo' => $in('moneda_simbolo', 'S/'), 'moneda_codigo' => strtoupper($in('moneda_codigo', 'PEN')),
            'moneda_posicion' => $in('moneda_posicion') === 'despues' ? 'despues' : 'antes',
            'sep_decimal' => $sepDec, 'sep_miles' => $sepMil, 'num_decimales' => (string)$dec,
            'impuesto_nombre' => $in('impuesto_nombre', 'IGV'), 'impuesto_porcentaje' => (string)$imp,
            'precios_incluyen_impuesto' => !empty($_POST['precios_incluyen_impuesto']) ? '1' : '0',
            'prefijo_venta' => $in('prefijo_venta', 'V001-'), 'zona_horaria' => $tz, 'formato_fecha' => $ff,
            'filas_por_pagina' => (string)max(5, min(100, (int)$in('filas_por_pagina', 12))),
            'dias_alerta_vacunas' => (string)max(1, min(90, (int)$in('dias_alerta_vacunas', 15))),
            'mensaje_ticket' => $in('mensaje_ticket'),
            'codigo_pais' => preg_replace('/\\D+/', '', $in('codigo_pais', '51')) ?: '51',
            'plantilla_recordatorio' => $in('plantilla_recordatorio'),
        ];
        foreach ($vals as $k => $v) setting_save($k, (string)$v);
        audit('Editó', 'Configuración empresa', 'Datos de la empresa actualizados');
        flash('success', 'Configuración de la empresa guardada correctamente.');
    }
    redirect('empresa.php' . (isset($_POST['tab']) ? '#' . preg_replace('/[^a-z]/', '', $_POST['tab']) : ''));
}

$s = settings_all(true);
$logo = logo_url();
$pageTitle = 'Configuración de la empresa';
$pageSubtitle = 'Datos, moneda, impuestos y preferencias del sistema';
include __DIR__ . '/includes/header.php';
?>
<form method="post" enctype="multipart/form-data" id="empForm">
  <?= csrf_field() ?><input type="hidden" name="tab" id="tabInput" value="datos">
  <div class="row g-4">
    <div class="col-lg-3">
      <div class="vc-card p-3">
        <div class="text-center mb-3 pb-3 border-bottom">
          <div class="logo-preview mx-auto mb-2" id="logoBox">
            <?php if ($logo): ?><img src="<?= $logo ?>" alt="Logo" id="logoImg"><?php else: ?><i class="bi bi-image text-muted" style="font-size:2.5rem" id="logoPh"></i><img id="logoImg" style="display:none" alt=""><?php endif; ?>
          </div>
          <b class="d-block"><?= e($s['empresa_nombre']) ?></b>
          <small class="text-muted"><?= e($s['empresa_ruc'] ? 'RUC ' . $s['empresa_ruc'] : 'Sin RUC registrado') ?></small>
        </div>
        <div class="nav nav-pills nav-pills-vc flex-column" role="tablist">
          <button type="button" class="nav-link active text-start" data-bs-toggle="pill" data-bs-target="#t-datos" data-tab="datos"><i class="bi bi-building me-2"></i>Datos de la empresa</button>
          <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t-moneda" data-tab="moneda"><i class="bi bi-currency-exchange me-2"></i>Moneda y formatos</button>
          <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t-ventas" data-tab="ventas"><i class="bi bi-receipt me-2"></i>Ventas e impuestos</button>
          <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t-sistema" data-tab="sistema"><i class="bi bi-sliders me-2"></i>Preferencias</button>
        </div>
      </div>
    </div>

    <div class="col-lg-9">
      <div class="vc-card">
        <div class="tab-content p-4">

          <!-- DATOS -->
          <div class="tab-pane fade show active" id="t-datos">
            <h5 class="fw-bold mb-1"><i class="bi bi-building text-primary me-2"></i>Datos de la empresa</h5>
            <p class="text-muted small mb-4">Esta información aparece en el menú, el login y los tickets de venta.</p>
            <div class="row g-3">
              <div class="col-md-8"><label class="form-label">Nombre comercial <span class="text-danger">*</span></label>
                <input name="empresa_nombre" class="form-control" required value="<?= e($s['empresa_nombre']) ?>"></div>
              <div class="col-md-4"><label class="form-label">RUC / NIT / ID fiscal</label>
                <input name="empresa_ruc" class="form-control" value="<?= e($s['empresa_ruc']) ?>"></div>
              <div class="col-12"><label class="form-label">Razón social</label>
                <input name="empresa_razon_social" class="form-control" value="<?= e($s['empresa_razon_social']) ?>"></div>
              <div class="col-12"><label class="form-label">Dirección</label>
                <input name="empresa_direccion" class="form-control" value="<?= e($s['empresa_direccion']) ?>"></div>
              <div class="col-md-4"><label class="form-label">Teléfono</label>
                <input name="empresa_telefono" class="form-control" value="<?= e($s['empresa_telefono']) ?>"></div>
              <div class="col-md-4"><label class="form-label">Correo electrónico</label>
                <input type="email" name="empresa_email" class="form-control" value="<?= e($s['empresa_email']) ?>"></div>
              <div class="col-md-4"><label class="form-label">Sitio web</label>
                <input name="empresa_web" class="form-control" value="<?= e($s['empresa_web']) ?>"></div>
              <div class="col-12">
                <label class="form-label">Logo de la empresa</label>
                <input type="file" name="logo" id="logoFile" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                <div class="form-text">PNG, JPG, GIF o WEBP · máximo 2 MB · recomendado cuadrado (512×512).</div>
                <?php if ($logo): ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="quitar_logo" id="quitarLogo" value="1"><label class="form-check-label text-danger" for="quitarLogo">Quitar el logo actual</label></div><?php endif; ?>
              </div>
            </div>
          </div>

          <!-- MONEDA -->
          <div class="tab-pane fade" id="t-moneda">
            <h5 class="fw-bold mb-1"><i class="bi bi-currency-exchange text-primary me-2"></i>Moneda y formatos numéricos</h5>
            <p class="text-muted small mb-4">Define cómo se muestran los importes en todo el sistema.</p>
            <div class="row g-3">
              <div class="col-md-12"><label class="form-label">Moneda predefinida</label>
                <select id="monedaPreset" class="form-select">
                  <option value="">— Personalizada —</option>
                  <?php foreach ($monedas as $m): ?><option value="<?= $m[0] ?>|<?= e($m[1]) ?>" <?= $s['moneda_codigo'] === $m[0] ? 'selected' : '' ?>><?= $m[0] ?> · <?= e($m[2]) ?> (<?= e($m[1]) ?>)</option><?php endforeach; ?>
                </select></div>
              <div class="col-md-4"><label class="form-label">Símbolo</label>
                <input name="moneda_simbolo" id="m_sim" class="form-control" maxlength="6" required value="<?= e($s['moneda_simbolo']) ?>"></div>
              <div class="col-md-4"><label class="form-label">Código ISO</label>
                <input name="moneda_codigo" id="m_cod" class="form-control" maxlength="5" value="<?= e($s['moneda_codigo']) ?>"></div>
              <div class="col-md-4"><label class="form-label">Posición del símbolo</label>
                <select name="moneda_posicion" id="m_pos" class="form-select">
                  <option value="antes" <?= $s['moneda_posicion'] === 'antes' ? 'selected' : '' ?>>Antes del monto (S/ 100.00)</option>
                  <option value="despues" <?= $s['moneda_posicion'] === 'despues' ? 'selected' : '' ?>>Después del monto (100.00 S/)</option>
                </select></div>
              <div class="col-md-4"><label class="form-label">Separador decimal</label>
                <select name="sep_decimal" id="m_dec" class="form-select">
                  <option value="." <?= $s['sep_decimal'] === '.' ? 'selected' : '' ?>>Punto ( . )</option>
                  <option value="," <?= $s['sep_decimal'] === ',' ? 'selected' : '' ?>>Coma ( , )</option></select></div>
              <div class="col-md-4"><label class="form-label">Separador de miles</label>
                <select name="sep_miles" id="m_mil" class="form-select">
                  <option value="," <?= $s['sep_miles'] === ',' ? 'selected' : '' ?>>Coma ( , )</option>
                  <option value="." <?= $s['sep_miles'] === '.' ? 'selected' : '' ?>>Punto ( . )</option>
                  <option value=" " <?= $s['sep_miles'] === ' ' ? 'selected' : '' ?>>Espacio</option>
                  <option value="'" <?= $s['sep_miles'] === "'" ? 'selected' : '' ?>>Apóstrofo ( ' )</option>
                  <option value="" <?= $s['sep_miles'] === '' ? 'selected' : '' ?>>Ninguno</option></select></div>
              <div class="col-md-4"><label class="form-label">Cantidad de decimales</label>
                <select name="num_decimales" id="m_nd" class="form-select">
                  <?php for ($i = 0; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= (int)$s['num_decimales'] === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></div>
              <div class="col-12">
                <div class="p-3 rounded-4 bg-primary-soft d-flex align-items-center gap-3 flex-wrap">
                  <span class="text-muted fw-bold small">VISTA PREVIA</span>
                  <span class="money-preview" id="prev1">—</span><span class="money-preview" id="prev2" style="font-size:1.2rem">—</span>
                </div>
              </div>
            </div>
          </div>

          <!-- VENTAS -->
          <div class="tab-pane fade" id="t-ventas">
            <h5 class="fw-bold mb-1"><i class="bi bi-receipt text-primary me-2"></i>Ventas e impuestos</h5>
            <p class="text-muted small mb-4">Parámetros usados por el punto de venta y los comprobantes.</p>
            <div class="row g-3">
              <div class="col-md-4"><label class="form-label">Nombre del impuesto</label>
                <input name="impuesto_nombre" class="form-control" value="<?= e($s['impuesto_nombre']) ?>" placeholder="IGV, IVA, ITBMS…"></div>
              <div class="col-md-4"><label class="form-label">Porcentaje (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="impuesto_porcentaje" class="form-control" value="<?= e($s['impuesto_porcentaje']) ?>"></div>
              <div class="col-md-4"><label class="form-label">Prefijo de comprobante</label>
                <input name="prefijo_venta" class="form-control" value="<?= e($s['prefijo_venta']) ?>" placeholder="V001-"></div>
              <div class="col-12"><div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="precios_incluyen_impuesto" id="pii" value="1" <?= $s['precios_incluyen_impuesto'] === '1' ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="pii">Los precios de venta ya incluyen el impuesto</label></div>
                <div class="form-text">Si está desactivado, el impuesto se suma al total en el punto de venta.</div></div>
              <div class="col-12"><label class="form-label">Mensaje al pie del ticket</label>
                <textarea name="mensaje_ticket" rows="2" class="form-control"><?= e($s['mensaje_ticket']) ?></textarea></div>
            </div>
          </div>

          <!-- SISTEMA -->
          <div class="tab-pane fade" id="t-sistema">
            <h5 class="fw-bold mb-1"><i class="bi bi-sliders text-primary me-2"></i>Preferencias del sistema</h5>
            <p class="text-muted small mb-4">Zona horaria, formato de fecha y alertas.</p>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label">Zona horaria</label>
                <select name="zona_horaria" class="form-select"><?php foreach ($tzList as $z): ?><option <?= $s['zona_horaria'] === $z ? 'selected' : '' ?>><?= $z ?></option><?php endforeach; ?></select></div>
              <div class="col-md-6"><label class="form-label">Formato de fecha</label>
                <select name="formato_fecha" class="form-select"><?php foreach ($dateFormats as $k => $v): ?><option value="<?= $k ?>" <?= $s['formato_fecha'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
              <div class="col-md-6"><label class="form-label">Filas por página en listados</label>
                <input type="number" min="5" max="100" name="filas_por_pagina" class="form-control" value="<?= e($s['filas_por_pagina']) ?>"></div>
              <div class="col-md-6"><label class="form-label">Alertar vacunas/desparasitación con (días)</label>
                <input type="number" min="1" max="90" name="dias_alerta_vacunas" class="form-control" value="<?= e($s['dias_alerta_vacunas']) ?>"></div>
              <div class="col-md-6"><label class="form-label">Código de país para WhatsApp</label>
                <input name="codigo_pais" class="form-control" value="<?= e($s['codigo_pais']) ?>" placeholder="51"><div class="form-text">Se antepone a números de 9 dígitos (Perú = 51).</div></div>
              <div class="col-12"><label class="form-label">Plantilla de mensaje de recordatorio</label>
                <textarea name="plantilla_recordatorio" rows="3" class="form-control"><?= e($s['plantilla_recordatorio']) ?></textarea>
                <div class="form-text">Variables: {cliente} {mascota} {detalle} {empresa}</div></div>
            </div>
          </div>
        </div>
        <div class="p-3 border-top d-flex justify-content-end gap-2">
          <a href="<?= url('dashboard.php') ?>" class="btn btn-light border">Cancelar</a>
          <button class="btn btn-primary px-4"><i class="bi bi-save2 me-1"></i> Guardar configuración</button>
        </div>
      </div>
    </div>
  </div>
</form>

<?php
$extraScripts = <<<'JS'
<script>
(function(){
  const $=id=>document.getElementById(id);
  function fmt(n){
    const dec=parseInt($('m_nd').value), ds=$('m_dec').value, ms=$('m_mil').value;
    let [i,d]=Math.abs(n).toFixed(dec).split('.');
    i=i.replace(/\B(?=(\d{3})+(?!\d))/g, ms);
    const v=i+(d?ds+d:'');
    return $('m_pos').value==='antes' ? $('m_sim').value+' '+v : v+' '+$('m_sim').value;
  }
  function prev(){
    const warn = $('m_dec').value===$('m_mil').value;
    $('prev1').textContent = warn ? '⚠ Separadores iguales' : fmt(1234567.891);
    $('prev2').textContent = warn ? '' : fmt(45.5);
  }
  ['m_sim','m_cod','m_pos','m_dec','m_mil','m_nd'].forEach(i=>$(i).addEventListener('input',prev));
  $('monedaPreset').addEventListener('change',e=>{ if(!e.target.value) return; const [c,s]=e.target.value.split('|'); $('m_cod').value=c; $('m_sim').value=s; prev(); });
  prev();
  // logo preview
  $('logoFile').addEventListener('change',e=>{
    const f=e.target.files[0]; if(!f) return;
    const r=new FileReader(); r.onload=ev=>{ const im=$('logoImg'); im.src=ev.target.result; im.style.display='block'; const ph=$('logoPh'); if(ph) ph.style.display='none'; };
    r.readAsDataURL(f);
  });
  // recordar pestaña
  document.querySelectorAll('[data-tab]').forEach(b=>b.addEventListener('click',()=>{ $('tabInput').value=b.dataset.tab; }));
  const h=location.hash.replace('#','');
  if(h){ const b=document.querySelector('[data-tab="'+h+'"]'); if(b) bootstrap.Tab.getOrCreateInstance(b).show(); $('tabInput').value=h; }
})();
</script>
JS;
include __DIR__ . '/includes/footer.php';
