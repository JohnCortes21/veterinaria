<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_page();
$pageTitle = 'Chat IA';
$pageSubtitle = 'Converse con su sistema: ventas, clientes, mascotas, citas, stock o cómo usar cada módulo';
include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-light border" href="<?= url('asistente.php') ?>"><i class="bi bi-gear me-1"></i> Configurar IA</a></div>
<div id="chatPage"></div>
<?php
$GLOBALS['extraScripts'] = ($GLOBALS['extraScripts'] ?? '') . '<script src="' . url('assets/js/ia_common.js') . '?v=' . APP_VERSION . '"></script><script src="' . url('assets/js/chat.js') . '?v=' . APP_VERSION . '"></script>';
include __DIR__ . '/includes/footer.php';
