<?php
define('NO_DB_BOOT', 1);
require_once __DIR__ . '/includes/bootstrap.php';

$msg = ''; $ok = false; $err = '';

function run_sql_file(PDO $pdo, string $file): void {
    $buf = '';
    foreach (file($file) as $line) {
        $t = trim($line);
        if ($t === '' || strpos($t, '--') === 0) continue;
        $buf .= $line;
        if (substr($t, -1) === ';') { $pdo->exec($buf); $buf = ''; }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = db(false);
        try { $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); }
        catch (Throwable $e) { /* En hosting compartido la base ya existe y no se permite crearla: se continúa */ }
        $pdo->exec('USE `' . DB_NAME . '`');
        run_sql_file($pdo, __DIR__ . '/database/schema.sql');

        // Usuario administrador
        $exists = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
        if (!$exists) {
            $st = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, password, email, rol) VALUES (?,?,?,?, 'admin')");
            $st->execute(['Administrador', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin@vetcare.com']);
        }
        // Configuración por defecto
        $st = $pdo->prepare("INSERT IGNORE INTO configuracion (clave, valor) VALUES (?,?)");
        foreach (settings_defaults() as $k => $v) $st->execute([$k, $v]);

        // Datos de demostración
        if (!empty($_POST['demo']) && !$pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn()) {
            $hash = password_hash('vet123', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO usuarios (nombre, usuario, password, rol, email) VALUES
                ('Dra. Camila Rojas','camila',?, 'veterinario','camila@vetcare.com'),
                ('Dr. Martín Salazar','martin',?, 'veterinario','martin@vetcare.com'),
                ('Lucía Paredes','recepcion',?, 'recepcion','lucia@vetcare.com')")->execute([$hash, $hash, $hash]);
            run_sql_file($pdo, __DIR__ . '/database/demo.sql');
        }
        $ok = true;
    } catch (Throwable $ex) {
        $err = $ex->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalación · <?= APP_NAME ?></title>
<link href="<?= url("assets/vendor/bootstrap/bootstrap.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/icons/bootstrap-icons.min.css") ?>" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="install-bg">
<div class="container py-5" style="max-width:640px">
  <div class="card shadow-lg border-0 rounded-4">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="brand-bubble mx-auto mb-3"><i class="bi bi-heart-pulse-fill"></i></div>
        <h3 class="fw-bold mb-1">Instalación de <?= APP_NAME ?></h3>
        <p class="text-muted">Sistema de Gestión Veterinaria</p>
      </div>
      <?php if ($ok): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i>¡Base de datos <b><?= DB_NAME ?></b> creada correctamente!</div>
        <p class="mb-1"><b>Usuario:</b> admin &nbsp; <b>Contraseña:</b> admin123</p>
        <p class="text-muted small">Cambie la contraseña desde el módulo Usuarios. Por seguridad, elimine <code>install.php</code> al terminar.</p>
        <a href="login.php" class="btn btn-primary btn-lg w-100 mt-2">Ir al inicio de sesión <i class="bi bi-arrow-right"></i></a>
      <?php else: ?>
        <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
        <ul class="list-unstyled small text-muted mb-4">
          <li><i class="bi bi-hdd-network me-2"></i>Servidor: <b><?= DB_HOST ?>:<?= DB_PORT ?></b></li>
          <li><i class="bi bi-person me-2"></i>Usuario: <b><?= DB_USER ?></b></li>
          <li><i class="bi bi-database me-2"></i>Base de datos: <b><?= DB_NAME ?></b> (se creará si no existe)</li>
        </ul>
        <form method="post">
          <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" name="demo" id="demo" value="1" checked>
            <label class="form-check-label" for="demo">Cargar datos de demostración (clientes, mascotas, citas, ventas…)</label>
          </div>
          <button class="btn btn-primary btn-lg w-100"><i class="bi bi-rocket-takeoff me-2"></i>Instalar sistema</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
</body></html>
