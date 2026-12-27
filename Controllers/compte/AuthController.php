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

            $bloque = TentativeConnexion::estBloque($email);
            $user = $bloque ? false : Utilisateur::findByEmail($email);
            if ($bloque) {
                $error = TentativeConnexion::message();
            } elseif (!$user || !password_verify($password, $user['mot_de_passe'])) {
                TentativeConnexion::ajouter($email);
                $error = 'Email ou mot de passe incorrect.';
            } elseif ($user['statut'] !== 'actif') {
                $error = 'Ce compte est bloqué. Contactez l\'administration.';
            } elseif ($user['role'] === 'Administrateur') {
                $error = 'Ce compte est un compte administrateur : il se connecte dans le Back Office.';
            } else {
                TentativeConnexion::effacer($email);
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

            if (!Utilisateur::nomValide($old['nom']) || !Utilisateur::nomValide($old['prenom'])) {
                $errors[] = 'Le nom et le prénom doivent contenir entre 2 et 50 lettres.';
            }
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 100) {
                $errors[] = 'L\'adresse email n\'est pas valide.';
            } elseif (Utilisateur::emailExists($old['email'])) {
                $errors[] = 'Cet email est déjà utilisé.';
            }
            if (!Utilisateur::motDePasseValide($password)) {
                $errors[] = Utilisateur::REGLE_MOT_DE_PASSE;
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
                $errors[] = 'La vérification anti-robot a échoué. Veuillez réessayer.';
            }

            $role = $errors ? null : Role::findByName($old['role']);
            if (!$errors && !$role) {
                $errors[] = 'Le type de compte choisi est introuvable. Importez sql/database_complet.sql.';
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
                $errors[] = 'La vérification anti-robot a échoué. Veuillez réessayer.';
            }

            if (!$errors) {
                $user = Utilisateur::findByEmail($email);
                // Un compte administrateur ne se réinitialise pas depuis le site des citoyens.
                if ($user && $user['statut'] === 'actif' && $user['role'] !== 'Administrateur') {
                    $token = ReinitialisationMdp::create($user['id']);
                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $lien = $scheme . '://' . $_SERVER['HTTP_HOST'] . BASE_URL . 'index.php?page=reset-password&token=' . $token;
                    // Sur un vrai serveur, ce lien serait envoyé par email. En local, on l'affiche.
                    $demoLink = MODE_DEMO ? $lien : '';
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

            if (!Utilisateur::motDePasseValide($password)) {
                $errors[] = Utilisateur::REGLE_MOT_DE_PASSE;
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
