<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();

$page = 'reclamations';
if (isset($_GET['page'])) {
    $page = $_GET['page'];
}

require_once __DIR__ . '/../../includes/back/routes.php';
?>
