<?php
class AuthController extends Controller
{
    public function signin()
    {
        if ($this->currentUser()) {
            $this->redirect('home');
        }

        $error = '';
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $user = Utilisateur::findByEmail($email);
            if (!$user || !password_verify($password, $user['mot_de_passe'])) {
                $error = 'Email ou mot de passe incorrect.';
            } elseif ($user['statut'] !== 'actif') {
                $error = 'Ce compte est bloqué. Contactez l\'administration.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $this->redirect('home');
            }
        }

        $this->render('auth/signin', [
            'title' => 'Connexion',
            'currentPage' => 'signin',
            'error' => $error,
            'email' => $email,
        ], 'layout_auth');
    }

    public function signup()
    {
        if ($this->currentUser()) {
            $this->redirect('home');
        }

        $errors = [];
        $old = ['nom' => '', 'prenom' => '', 'email' => '', 'role' => 'Citoyen', 'accept_terms' => false];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $old['nom'] = trim($_POST['nom'] ?? '');
            $old['prenom'] = trim($_POST['prenom'] ?? '');
            $old['email'] = trim($_POST['email'] ?? '');
            $old['role'] = $_POST['role'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['password_confirm'] ?? '';
            $old['accept_terms'] = !empty($_POST['accept_terms']);

            if ($old['nom'] === '' || $old['prenom'] === '') {
                $errors[] = 'Le nom et le prénom sont obligatoires.';
            } elseif (mb_strlen($old['nom']) > 50 || mb_strlen($old['prenom']) > 50) {
                $errors[] = 'Le nom et le prénom ne doivent pas dépasser 50 caractères.';
            }
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 100) {
                $errors[] = 'L\'adresse email n\'est pas valide.';
            } elseif (Utilisateur::emailExists($old['email'])) {
                $errors[] = 'Cet email est déjà utilisé.';
            }
            if (strlen($password) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }
            if ($password !== $confirm) {
                $errors[] = 'Les deux mots de passe ne sont pas identiques.';
            }
            if (!in_array($old['role'], ['Citoyen', 'Commerçant'], true)) {
                $errors[] = 'Le type de compte choisi est invalide.';
            }
            if (!$old['accept_terms']) {
                $errors[] = 'Vous devez accepter les conditions d\'utilisation et la politique de confidentialité.';
            }
            // le défi est à usage unique : on le vérifie à chaque envoi, même si d'autres erreurs existent
            if (!Captcha::verify((string) ($_POST['captcha'] ?? ''))) {
                $errors[] = 'Le code de vérification est incorrect ou expiré. Veuillez réessayer.';
            }

            $role = $errors ? null : Role::findByName($old['role']);
            if (!$errors && !$role) {
                $errors[] = 'Le type de compte choisi est introuvable. Importez database/villeconnect.sql.';
            }

            if (!$errors) {
                $id = Utilisateur::create($old['nom'], $old['prenom'], $old['email'], $password, $role['id']);
                Profil::create($id);
                flash('success', 'Compte créé. Vous pouvez vous connecter.');
                $this->redirect('signin');
            }
        }

        // nouveau défi à chaque affichage du formulaire (premier chargement ou envoi refusé)
        $captcha = Captcha::generate();

        $this->render('auth/signup', [
            'title' => 'Inscription',
            'currentPage' => 'signup',
            'errors' => $errors,
            'old' => $old,
            'captcha' => $captcha,
        ], 'layout_auth');
    }

    /** index.php?page=forgot-password : l'utilisateur donne son email pour recevoir un lien. */
    public function forgotPassword()
    {
        if ($this->currentUser()) {
            $this->redirect('home');
        }

        $errors = [];
        $email = '';
        $sent = false;
        $demoLink = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $email = trim($_POST['email'] ?? '');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L\'adresse email n\'est pas valide.';
            }
            if (!Captcha::verify((string) ($_POST['captcha'] ?? ''))) {
                $errors[] = 'Le code de vérification est incorrect ou expiré. Veuillez réessayer.';
            }

            if (!$errors) {
                $user = Utilisateur::findByEmail($email);
                if ($user && $user['statut'] === 'actif') {
                    $token = ReinitialisationMdp::create($user['id']);
                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $demoLink = $scheme . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . 'index.php?page=reset-password&token=' . $token;
                    // Sur un vrai serveur, ce lien serait envoyé par email (XAMPP n'envoie pas d'emails).
                }
                // Même message que le compte existe ou non : on ne révèle pas quels emails sont inscrits.
                $sent = true;
            }
        }

        $captcha = Captcha::generate();

        $this->render('auth/forgot_password', [
            'title' => 'Mot de passe oublié',
            'currentPage' => 'forgot-password',
            'errors' => $errors,
            'email' => $email,
            'sent' => $sent,
            'demoLink' => $demoLink,
            'captcha' => $captcha,
        ], 'layout_auth');
    }

    /** index.php?page=reset-password&token=... : choisir un nouveau mot de passe. */
    public function resetPassword()
    {
        if ($this->currentUser()) {
            $this->redirect('home');
        }

        $token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
        $demande = ReinitialisationMdp::findValid($token);
        $errors = [];

        if ($demande && $_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['password_confirm'] ?? '';

            if (strlen($password) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }
            if ($password !== $confirm) {
                $errors[] = 'Les deux mots de passe ne sont pas identiques.';
            }
            if ($demande['statut'] !== 'actif') {
                $errors[] = 'Ce compte est bloqué. Contactez l\'administration.';
            }

            if (!$errors) {
                Utilisateur::updatePassword($demande['user_id'], $password);
                ReinitialisationMdp::deleteForUser($demande['user_id']); // le lien ne peut plus resservir
                flash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
                $this->redirect('signin');
            }
        }

        $this->render('auth/reset_password', [
            'title' => 'Nouveau mot de passe',
            'currentPage' => 'reset-password',
            'valid' => (bool) $demande,
            'token' => $token,
            'errors' => $errors,
        ], 'layout_auth');
    }

    public function logout()
    {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('success', 'Vous êtes déconnecté.');
        $this->redirect('signin');
    }
}
