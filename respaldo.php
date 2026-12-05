<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
require_once __DIR__ . '/includes/backup.php';
@set_time_limit(300);

/* ---- Descarga ---- */
if (isset($_GET['dl'])) {
    $n = basename($_GET['dl']);
    $f = backup_dir() . '/' . $n;
    if (!backup_valid_name($n) || !is_file($f)) { flash('danger', 'Archivo no encontrado.'); redirect('respaldo.php'); }
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $n . '"');
    header('Content-Length: ' . filesize($f));
    readfile($f);
    exit;
}

/* ---- Acciones ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'crear') {
            $n = backup_create('manual');
            audit('Creó', 'Copia de seguridad', $n);
            flash('success', 'Copia de seguridad creada: <b>' . e($n) . '</b> (' . human_size(filesize(backup_dir() . '/' . $n)) . ').');
            if (!empty($_POST['descargar'])) redirect('respaldo.php?dl=' . urlencode($n));
            redirect('respaldo.php');
        }
        if ($a === 'eliminar') {
            audit('Eliminó', 'Copia de seguridad', basename($_POST['archivo'] ?? ''));
            $n = basename($_POST['archivo'] ?? '');
            if (backup_valid_name($n) && is_file(backup_dir() . '/' . $n)) { unlink(backup_dir() . '/' . $n); flash('success', 'Copia eliminada.'); }
            redirect('respaldo.php');
        }
        if ($a === 'restaurar' || $a === 'restaurar_subida') {
            // Verificar contraseña del administrador
            $u = qrow('SELECT password FROM usuarios WHERE id=?', [user()['id']]);
            if (!$u || !password_verify($_POST['password'] ?? '', $u['password'])) { flash('danger', 'Contraseña incorrecta. No se restauró nada.'); redirect('respaldo.php'); }

            if ($a === 'restaurar') {
                $n = basename($_POST['archivo'] ?? '');
                if (!backup_valid_name($n) || !is_file(backup_dir() . '/' . $n)) throw new RuntimeException('Archivo no encontrado.');
                $file = backup_dir() . '/' . $n;
            } else {
                $up = $_FILES['sql'] ?? null;
                if (!$up || $up['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Seleccione un archivo .sql válido (revise upload_max_filesize en php.ini si es muy grande).');
                if (strtolower(pathinfo($up['name'], PATHINFO_EXTENSION)) !== 'sql') throw new RuntimeException('El archivo debe tener extensión .sql');
                $file = $up['tmp_name'];
            }
            $pre = backup_create('antes_de_restaurar');      // red de seguridad
            $uAud = $_SESSION['user'] ?? null;
            $n = backup_restore($file);
            session_destroy();
            session_start();
            audit('Restauró', 'Copia de seguridad', 'Restauración de copia (' . $n . ' sentencias)', $uAud);
            flash('success', "Restauración completada ($n sentencias). Se guardó una copia previa: $pre. Inicie sesión nuevamente.");
            redirect('login.php');
        }
        if ($a === 'resetear') {
            $u = qrow('SELECT password FROM usuarios WHERE id=?', [user()['id']]);
            if (($_POST['confirmacion'] ?? '') !== 'RESETEAR') throw new RuntimeException('Debe escribir exactamente la palabra RESETEAR para confirmar.');
            if (!$u || !password_verify($_POST['password'] ?? '', $u['password'])) throw new RuntimeException('Contraseña incorrecta. No se reseteó nada.');
            $pre = backup_create('antes_de_resetear');
            system_reset([
                'config'   => !empty($_POST['keep_config']),
                'usuarios' => !empty($_POST['keep_usuarios']),
                'catalogo' => !empty($_POST['keep_catalogo']),
            ], trim($_POST['nueva_empresa'] ?? ''));
            audit('Reseteó', 'Copia de seguridad', 'Sistema reseteado para una empresa nueva');
            flash('success', 'Sistema reseteado correctamente. Se guardó una copia automática previa: <b>' . e($pre) . '</b>. Ya puede registrar los datos de la nueva empresa.');
            redirect(empty($_POST['keep_config']) ? 'empresa.php' : 'dashboard.php');
        }
    } catch (Throwable $ex) {
        flash('danger', e($ex->getMessage()));
        redirect('respaldo.php');
    }
}

/* ---- Datos de la vista ---- */
$info = qrow("SELECT COUNT(*) AS tablas, IFNULL(SUM(TABLE_ROWS),0) AS filas, IFNULL(SUM(DATA_LENGTH+INDEX_LENGTH),0) AS bytes FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?", [DB_NAME]);
$lista = backup_list();
$ultima = $lista[0]['time'] ?? null;
$pageTitle = 'Copia de seguridad';
$pageSubtitle = 'Respaldo, restauración y reinicio del sistema';
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="vc-card kpi k-teal"><div class="kpi-ico"><i class="bi bi-database-fill"></i></div>
    <div><div class="lbl">Base de datos</div><div class="val" style="font-size:1.25rem"><?= e(DB_NAME) ?></div><div class="sub"><?= e(DB_HOST) ?>:<?= DB_PORT ?></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="vc-card kpi k-blue"><div class="kpi-ico"><i class="bi bi-table"></i></div>
    <div><div class="lbl">Tablas / registros</div><div class="val"><?= (int)$info['tablas'] ?> <small class="fs-6 text-muted">/ ~<?= number_format((int)$info['filas']) ?></small></div><div class="sub">Tamaño: <?= human_size((int)$info['bytes']) ?></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="vc-card kpi k-green"><div class="kpi-ico"><i class="bi bi-archive-fill"></i></div>
    <div><div class="lbl">Copias guardadas</div><div class="val"><?= count($lista) ?></div><div class="sub">Carpeta /backups</div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="vc-card kpi k-orange"><div class="kpi-ico"><i class="bi bi-clock-history"></i></div>
    <div><div class="lbl">Última copia</div><div class="val" style="font-size:1.1rem"><?= $ultima ? date(setting('formato_fecha', 'd/m/Y') . ' H:i', $ultima) : 'Nunca' ?></div>
      <div class="sub"><?= $ultima && (time() - $ultima) > 7 * 86400 ? '<span class="text-danger fw-bold">Se recomienda una nueva copia</span>' : 'Respaldo al día' ?></div></div></div></div>
</div>

<div class="row g-4 mb-4">
  <!-- Crear -->
  <div class="col-lg-4"><div class="tile-action">
    <div class="tile-ico" style="background:#d9f6f1;color:#0d9488"><i class="bi bi-cloud-arrow-down-fill"></i></div>
    <h5 class="fw-bold">Crear copia de seguridad</h5>
    <p class="text-muted small">Genera un archivo <code>.sql</code> con todas las tablas y registros del sistema. Guárdelo en un lugar seguro (USB, nube).</p>
    <form method="post" class="vstack gap-2">
      <?= csrf_field() ?><input type="hidden" name="action" value="crear">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="descargar" id="dsc" value="1" checked><label class="form-check-label small" for="dsc">Descargar el archivo al terminar</label></div>
      <button class="btn btn-primary"><i class="bi bi-hdd-fill me-1"></i> Generar copia ahora</button>
    </form>
  </div></div>

  <!-- Restaurar -->
  <div class="col-lg-4"><div class="tile-action">
    <div class="tile-ico" style="background:#e8f1ff;color:#3b82f6"><i class="bi bi-cloud-arrow-up-fill"></i></div>
    <h5 class="fw-bold">Restaurar desde un archivo</h5>
    <p class="text-muted small">Suba una copia <code>.sql</code> generada por este sistema. <b>Reemplazará los datos actuales</b>; antes se crea una copia automática.</p>
    <form method="post" enctype="multipart/form-data" class="vstack gap-2" data-confirm="¿Restaurar este archivo? Se reemplazarán todos los datos actuales.">
      <?= csrf_field() ?><input type="hidden" name="action" value="restaurar_subida">
      <input type="file" name="sql" accept=".sql" class="form-control" required>
      <input type="password" name="password" class="form-control" placeholder="Su contraseña de administrador" required>
      <button class="btn btn-outline-primary"><i class="bi bi-arrow-counterclockwise me-1"></i> Restaurar copia</button>
    </form>
  </div></div>

  <!-- Reset -->
  <div class="col-lg-4"><div class="tile-action danger-zone">
    <div class="tile-ico" style="background:#fde8e8;color:#dc2626"><i class="bi bi-arrow-repeat"></i></div>
    <h5 class="fw-bold text-danger">Resetear para empresa nueva</h5>
    <p class="text-muted small">Borra clientes, mascotas, citas, historias, ventas y compras para empezar de cero. Se crea una copia automática antes.</p>
    <button class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#resetModal"><i class="bi bi-exclamation-octagon-fill me-1"></i> Resetear sistema…</button>
  </div></div>
</div>

<!-- Lista de copias -->
<div class="vc-card">
  <div class="vc-card-h"><div><h5>Copias de seguridad guardadas</h5><small>Almacenadas en la carpeta <code>backups/</code> del servidor</small></div></div>
  <div class="table-responsive mt-2">
    <table class="table table-vc">
      <thead><tr><th>Archivo</th><th>Fecha</th><th>Tamaño</th><th class="text-end">Acciones</th></tr></thead>
      <tbody>
      <?php if (!$lista): ?><tr><td colspan="4"><div class="empty-state"><i class="bi bi-archive"></i>Aún no hay copias de seguridad</div></td></tr><?php endif; ?>
      <?php foreach ($lista as $b): ?>
        <tr>
          <td><i class="bi bi-filetype-sql text-primary me-2 fs-5 align-middle"></i><b><?= e($b['name']) ?></b></td>
          <td><?= date(setting('formato_fecha', 'd/m/Y') . ' H:i', $b['time']) ?></td>
          <td><span class="badge-soft bs-secondary"><?= human_size($b['size']) ?></span></td>
          <td class="text-end text-nowrap">
            <a class="act-btn act-view" title="Descargar" href="?dl=<?= urlencode($b['name']) ?>"><i class="bi bi-download"></i></a>
            <button type="button" class="act-btn act-edit" title="Restaurar" onclick="askRestore('<?= e($b['name']) ?>')"><i class="bi bi-arrow-counterclockwise"></i></button>
            <form method="post" class="d-inline" data-confirm="¿Eliminar esta copia de seguridad?">
              <?= csrf_field() ?><input type="hidden" name="action" value="eliminar"><input type="hidden" name="archivo" value="<?= e($b['name']) ?>">
              <button class="act-btn act-del" title="Eliminar"><i class="bi bi-trash3-fill"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal restaurar desde lista -->
<div class="modal fade" id="restoreModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="restaurar"><input type="hidden" name="archivo" id="rsFile">
  <div class="modal-header"><h5 class="modal-title"><i class="bi bi-arrow-counterclockwise text-primary me-2"></i>Restaurar copia</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="alert alert-warning border-0 rounded-4"><i class="bi bi-exclamation-triangle-fill me-2"></i>Se reemplazarán <b>todos los datos actuales</b> por los de <b id="rsName"></b>. Antes se guardará una copia automática.</div>
    <label class="form-label">Confirme con su contraseña</label>
    <input type="password" name="password" class="form-control" required>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Restaurar ahora</button></div>
</form></div></div>

<!-- Modal reset -->
<div class="modal fade" id="resetModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" class="modal-content">
  <?= csrf_field() ?><input type="hidden" name="action" value="resetear">
  <div class="modal-header bg-danger-subtle"><h5 class="modal-title text-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i>Resetear sistema</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="alert alert-danger border-0 rounded-4 small mb-3">Se eliminarán <b>definitivamente</b> clientes, mascotas, citas, consultas, vacunas, hospitalizaciones, peluquería, ventas y compras. Se creará una copia automática antes de continuar.</div>
    <div class="fw-bold small mb-2">Conservar al resetear:</div>
    <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" name="keep_catalogo" id="k1" value="1"><label class="form-check-label" for="k1">Productos, categorías y proveedores</label></div>
    <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" name="keep_usuarios" id="k2" value="1" checked><label class="form-check-label" for="k2">Usuarios del sistema</label></div>
    <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="keep_config" id="k3" value="1" checked onchange="document.getElementById('nuevaEmp').style.display=this.checked?'none':'block'"><label class="form-check-label" for="k3">Configuración y logo de la empresa</label></div>
    <div id="nuevaEmp" style="display:none" class="mb-3"><label class="form-label">Nombre de la nueva empresa</label><input name="nueva_empresa" class="form-control" placeholder="Ej. Clínica Veterinaria Patitas"></div>
    <label class="form-label">Escriba <b class="text-danger">RESETEAR</b> para confirmar</label>
    <input name="confirmacion" class="form-control mb-3" autocomplete="off" required>
    <label class="form-label">Su contraseña de administrador</label>
    <input type="password" name="password" class="form-control" required>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-danger"><i class="bi bi-trash3-fill me-1"></i> Resetear definitivamente</button></div>
</form></div></div>

<?php
$extraScripts = '<script>function askRestore(n){document.getElementById("rsFile").value=n;document.getElementById("rsName").textContent=n;new bootstrap.Modal("#restoreModal").show();}</script>';
include __DIR__ . '/includes/footer.php';
