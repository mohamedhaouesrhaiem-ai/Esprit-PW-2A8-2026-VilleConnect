<?php
class Controller
{
    private $user = false;

    protected function currentUser()
    {
        if ($this->user === false) {
            $this->user = null;
            if (!empty($_SESSION['user_id'])) {
                $user = Utilisateur::find($_SESSION['user_id']);
                if ($user && $user['statut'] === 'actif') {
                    $this->user = $user;
                } else {
                    unset($_SESSION['user_id']);
                }
            }
        }
        return $this->user;
    }

    protected function render($view, $data = [], $layout = 'layout')
    {
        extract($data);
        $base = BASE_URL;
        $authUser = $this->currentUser();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        ob_start();
        require __DIR__ . '/../Views/' . $view . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../Views/' . $layout . '.php';
    }

    protected function redirect($page)
    {
        header('Location: ' . BASE_URL . 'index.php?page=' . $page);
        exit;
    }

    protected function requireLogin()
    {
        $user = $this->currentUser();
        if (!$user) {
            $this->redirect('signin');
        }
        return $user;
    }

    protected function requireAdmin()
    {
        $user = $this->requireLogin();
        if ($user['role'] !== 'Administrateur') {
            http_response_code(403);
            $this->render('pages/403', ['title' => 'Accès refusé', 'currentPage' => '']);
            exit;
        }
        return $user;
    }

    protected function requirePost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('home');
        }
        check_csrf();
    }

    public function notFound()
    {
        http_response_code(404);
        $this->render('pages/404', ['title' => 'Page introuvable', 'currentPage' => '']);
    }
}
