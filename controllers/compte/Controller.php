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
                if ($user && $user['statut'] === 'actif' && $user['role'] !== 'Administrateur') {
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
        // Photo de profil : celle de l'utilisateur, sinon l'image par défaut.
        $photoUrl = $base . 'assets/img/user/profile.jpg';
        $aUnePhoto = false;
        if ($authUser) {
            $photo = Profil::findByUser($authUser['id'])['photo'];
            if (!empty($photo) && is_file(__DIR__ . '/../../uploads/profils/' . $photo)) {
                $photoUrl = $base . 'uploads/profils/' . rawurlencode($photo);
                $aUnePhoto = true;
            }
        }
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        ob_start();
        require __DIR__ . '/../../views/front/compte/' . $view . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../../views/front/compte/' . $layout . '.php';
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
