<?php
class HomeController extends Controller
{
    // Après la connexion : page d'accueil du Front Office.
    public function index()
    {
        $this->requireLogin();
        header('Location: ' . SITE_URL . 'views/front/accueil.php');
        exit;
    }
}
