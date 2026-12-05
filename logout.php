<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (is_logged()) audit('Salió', 'Sesión', 'Cierre de sesión');
$_SESSION = [];
session_destroy();
header('Location: ' . BASE_URL . '/login.php');
exit;
