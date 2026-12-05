<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged()) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $usr = trim($_POST['usuario'] ?? '');
    $pwd = $_POST['password'] ?? '';
    // Límite por IP (no se evade borrando cookies): 10 fallos en 10 minutos
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '0', 0, 45);
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS login_intentos (id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, creado DATETIME NOT NULL, INDEX (ip, creado)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        q('DELETE FROM login_intentos WHERE creado < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        if ((int)qval('SELECT COUNT(*) FROM login_intentos WHERE ip=? AND creado > DATE_SUB(NOW(), INTERVAL 10 MINUTE)', [$ip]) >= 10) { $_SESSION['intentos'] = 99; $_SESSION['ultimo_intento'] = time(); }
    } catch (Throwable $e) {}
    // Limitar intentos por sesión
    $_SESSION['intentos'] = $_SESSION['intentos'] ?? 0;
    if ($_SESSION['intentos'] >= 8 && (time() - ($_SESSION['ultimo_intento'] ?? 0)) < 120) {
        $error = 'Demasiados intentos. Espere 2 minutos e inténtelo de nuevo.';
    } else {
        $row = qrow('SELECT * FROM usuarios WHERE usuario = ? LIMIT 1', [$usr]);
        if ($row && $row['activo'] && password_verify($pwd, $row['password'])) {
            session_regenerate_id(true);
            unset($row['password']);
            $_SESSION['user'] = $row;
            $_SESSION['intentos'] = 0;
            q('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [$row['id']]);
            audit('Ingresó', 'Sesión', 'Inicio de sesión');
            redirect('dashboard.php');
        }
        $_SESSION['intentos']++; $_SESSION['ultimo_intento'] = time();
        try { q('INSERT INTO login_intentos (ip, creado) VALUES (?, NOW())', [$ip]); } catch (Throwable $e) {}
        if ($row) audit('Falló', 'Sesión', 'Contraseña incorrecta para «' . $usr . '»', ['id' => $row['id'], 'usuario' => $row['usuario']]);
        $error = ($row && !$row['activo']) ? 'Su usuario está desactivado.' : 'Usuario o contraseña incorrectos.';
    }
}
$empresa = setting('empresa_nombre', APP_NAME);
$logo = logo_url();
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesión · <?= e($empresa) ?></title>
<link rel="icon" href="<?= $logo ?: url('assets/img/favicon.svg') ?>">
<link href="<?= url("assets/vendor/bootstrap/bootstrap.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/icons/bootstrap-icons.min.css") ?>" rel="stylesheet">
<link href="<?= url("assets/vendor/nunito/nunito.css") ?>" rel="stylesheet">
<link href="<?= url('assets/css/app.css') ?>?v=<?= APP_VERSION ?>" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
  <section class="login-hero">
    <i class="paw-ico paw" style="font-size:12rem;right:-30px;top:-30px;transform:rotate(20deg)"></i>
    <i class="paw-ico paw" style="font-size:6rem;left:42%;bottom:12%;transform:rotate(-15deg);color:rgba(251,146,60,.18)"></i>
    <i class="paw-ico paw" style="font-size:5rem;left:6%;bottom:6%;transform:rotate(25deg)"></i>

    <div class="d-flex align-items-center gap-3 position-relative">
      <?php if ($logo): ?><img src="<?= $logo ?>" class="sb-logo" alt="logo" style="width:56px;height:56px"><?php else: ?><span class="brand-bubble"><i class="bi bi-heart-pulse-fill"></i></span><?php endif; ?>
      <div><div class="fw-800 fs-5" style="font-weight:800;color:#1d3a4a"><?= e($empresa) ?></div><small class="text-muted">Sistema de gestión veterinaria</small></div>
    </div>

    <div class="position-relative">
      <div class="login-pets"><span>🐶</span><span>🐱</span><span>🐰</span></div>
      <h1>El mejor cuidado<br>para quienes <span style="color:var(--vc-primary-dark)">más amas</span>.</h1>
      <p class="mt-3 mb-4">Gestione citas, historias clínicas, vacunación, hospitalización, peluquería, inventario y ventas desde un solo lugar.</p>
      <div class="feat"><i style="background:#d9f6f1;color:#0d9488" class="bi bi-calendar2-heart-fill"></i><div><b>Agenda inteligente</b><span>Citas y recordatorios de vacunas</span></div></div>
      <div class="feat"><i style="background:#e8f1ff;color:#3b82f6" class="bi bi-clipboard2-pulse-fill"></i><div><b>Historia clínica digital</b><span>Todo el historial de cada paciente</span></div></div>
      <div class="feat"><i style="background:#fff1e6;color:#f97316" class="bi bi-graph-up-arrow"></i><div><b>Control del negocio</b><span>Ventas, stock y reportes en tiempo real</span></div></div>
    </div>
    <small class="text-muted position-relative">© <?= date('Y') ?> <?= e($empresa) ?></small>
  </section>

  <section class="login-form-side">
    <div class="login-card">
      <div class="text-center mb-4">
        <div class="mb-3"><span class="brand-bubble mx-auto" style="width:64px;height:64px;font-size:2rem;border-radius:20px"><i class="bi bi-heart-pulse-fill"></i></span></div>
        <h2>¡Bienvenido! 👋</h2>
        <p class="text-muted">Ingrese sus credenciales para acceder al sistema.</p>
      </div>
      <?php if ($error): ?>
        <div class="alert alert-danger border-0 rounded-4 d-flex align-items-center"><i class="bi bi-exclamation-circle-fill me-2"></i><?= e($error) ?></div>
      <?php endif; ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Usuario</label>
          <div class="input-icon"><i class="bi bi-person lead"></i>
            <input type="text" name="usuario" class="form-control" placeholder="Ingrese su usuario" value="<?= e($_POST['usuario'] ?? '') ?>" required autofocus></div>
        </div>
        <div class="mb-3">
          <label class="form-label">Contraseña</label>
          <div class="input-icon"><i class="bi bi-lock lead"></i>
            <input type="password" id="pwd" name="password" class="form-control" placeholder="••••••••" required>
            <button type="button" class="toggle-pass" data-target="#pwd"><i class="bi bi-eye"></i></button></div>
        </div>
        <div class="d-flex justify-content-end align-items-center mb-4">
          <small class="text-muted"><i class="bi bi-shield-lock me-1"></i>Conexión segura</small>
        </div>
        <button class="btn btn-primary btn-login w-100"><i class="bi bi-box-arrow-in-right me-2"></i>Ingresar al sistema</button>
      </form>
      <p class="text-center text-muted small mt-4 mb-0">Acceso inicial: <b>admin</b> / <b>admin123</b></p>
    </div>
  </section>
</div>
<script src="<?= url("assets/vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
