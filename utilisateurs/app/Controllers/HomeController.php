<?php
class HomeController extends Controller
{
    /**
     * Après la connexion :
     *  - si on vient du site Admin (admin/) et qu'on est administrateur -> Back Office
     *  - sinon -> site VilleConnect
     */
    public function index()
    {
        $user = $this->requireLogin();
        $versAdmin = !empty($_SESSION['apres_login']) && $_SESSION['apres_login'] === 'admin';
        unset($_SESSION['apres_login']);

        if ($versAdmin && $user['role'] === 'Administrateur') {
            header('Location: ' . SITE_URL . 'Views/back/index.php');
            exit;
        }
        header('Location: ' . SITE_URL . 'Views/front/events.php');
        exit;
    }
}
