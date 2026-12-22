<?php
require_once 'admin_guard.php';

$page = 'reclamations';
if (isset($_GET['page'])) {
    $page = $_GET['page'];
}

require_once 'routes.php';
?>
