<?php
require_once __DIR__ . '/admin_guard.php';
$page = $page ?? 'reclamations';
switch ($page) {
    case 'reclamation':
        require_once __DIR__ . '/../../controllers/ReclamationDetailController.php';
        $controller = new ReclamationDetailController();
        break;
    case 'reponse':
        require_once __DIR__ . '/../../controllers/ReponseController.php';
        $controller = new ReponseController();
        break;
    default:
        require_once __DIR__ . '/../../controllers/ReclamationsController.php';
        $controller = new ReclamationsController();
}

$controller->index();
?>
