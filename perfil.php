<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_logged()) redirect('login.php');
$uid = user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nombre = trim($_POST['nombre'] ?? ''); $email = trim($_POST['email'] ?? ''); $tel = trim($_POST['telefono'] ?? '');
    $actual = $_POST['actual'] ?? ''; $nueva = $_POST['nueva'] ?? ''; $conf = $_POST['confirmar'] ?? '';
    if ($nombre === '') flash('danger', 'El nombre es obligatorio.');
    else {
        q('UPDATE usuarios SET nombre=?, email=?, telefono=? WHERE id=?', [$nombre, $email, $tel, $uid]);
        $_SESSION['user']['nombre'] = $nombre; $_SESSION['user']['email'] = $email; $_SESSION['user']['telefono'] = $tel;
        if ($nueva !== '') {
            $row = qrow('SELECT password FROM usuarios WHERE id=?', [$uid]);
            if (!password_verify($actual, $row['password'])) flash('danger', 'La contraseña actual es incorrecta.');
            elseif (strlen($nueva) < 6) flash('danger', 'La nueva contraseña debe tener al menos 6 caracteres.');
            elseif ($nueva !== $conf) flash('danger', 'La confirmación no coincide.');
            else { q('UPDATE usuarios SET password=? WHERE id=?', [password_hash($nueva, PASSWORD_DEFAULT), $uid]); flash('success', 'Perfil y contraseña actualizados.'); redirect('perfil.php'); }
        } else { flash('success', 'Perfil actualizado.'); redirect('perfil.php'); }
    }
    redirect('perfil.php');
}
$me = qrow('SELECT * FROM usuarios WHERE id=?', [$uid]);
$pageTitle = 'Mi perfil'; $pageSubtitle = 'Datos de acceso y contraseña';
include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7"><div class="vc-card p-4">
  <form method="post"><?= csrf_field() ?>
    <div class="d-flex align-items-center gap-3 mb-4"><span class="avatar" style="width:64px;height:64px;font-size:1.6rem;border-radius:20px"><?= e(mb_strtoupper(mb_substr($me['nombre'], 0, 1))) ?></span>
      <div><h4 class="fw-bold mb-0"><?= e($me['nombre']) ?></h4><span class="badge-soft bs-primary"><?= e($me['rol']) ?></span> <small class="text-muted">@<?= e($me['usuario']) ?></small></div></div>
    <div class="row g-3">
      <div class="col-12"><label class="form-label">Nombre completo</label><input name="nombre" class="form-control" value="<?= e($me['nombre']) ?>" required></div>
      <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($me['email']) ?>"></div>
      <div class="col-md-6"><label class="form-label">Teléfono</label><input name="telefono" class="form-control" value="<?= e($me['telefono']) ?>"></div>
      <div class="col-12"><hr><b>Cambiar contraseña</b> <small class="text-muted">(deje en blanco para no cambiarla)</small></div>
      <div class="col-md-4"><label class="form-label">Actual</label><input type="password" name="actual" class="form-control" autocomplete="current-password"></div>
      <div class="col-md-4"><label class="form-label">Nueva</label><input type="password" name="nueva" class="form-control" autocomplete="new-password"></div>
      <div class="col-md-4"><label class="form-label">Confirmar</label><input type="password" name="confirmar" class="form-control" autocomplete="new-password"></div>
    </div>
    <div class="text-end mt-4"><button class="btn btn-primary px-4"><i class="bi bi-save2 me-1"></i> Guardar</button></div>
  </form></div></div></div>
<?php include __DIR__ . '/includes/footer.php';
