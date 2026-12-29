<?php
require_once __DIR__ . '/../config/database.php';


class Controller {

    protected $page = 'reclamations';

    protected $title = 'VilleConnect Admin';

    public function render($view, $data) {
        $title = $this->title;
        $currentPage = $this->page;
        $viewFile = __DIR__ . '/../views/back/pages/' . $view . '.php';
        require_once __DIR__ . '/../views/back/layout.php';
    }
}
?>
