<?php
switch ($page) {
    case 'reclamation':
        require_once '../../Controllers/ReclamationDetailController.php';
        $controller = new ReclamationDetailController();
        break;
    case 'reponse':
        require_once '../../Controllers/ReponseController.php';
        $controller = new ReponseController();
        break;
    default:
        require_once '../../Controllers/ReclamationsController.php';
        $controller = new ReclamationsController();
}

$controller->index();
?>
