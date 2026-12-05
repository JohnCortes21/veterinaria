<?php
require_once __DIR__ . '/includes/bootstrap.php';
redirect(is_logged() ? 'dashboard.php' : 'login.php');
