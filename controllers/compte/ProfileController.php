<?php
class ProfileController extends Controller
{
    public function show()
    {
        $user = $this->requireLogin();
        $this->render('pages/profile', [
            'title' => 'Mon profil',
            'currentPage' => 'profile',
            'profil' => Profil::findByUser($user['id']),
        ]);
    }

    public function update()
    {
        $user = $this->requireLogin();
        $this->requirePost();

        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if (!Utilisateur::nomValide($nom) || !Utilisateur::nomValide($prenom)) {
            flash('error', 'Le nom et le prénom doivent contenir entre 2 et 50 lettres.');
            $this->redirect('profile');
        }
        if ($telephone !== '' && !preg_match('/^[0-9 +]{8,20}$/', $telephone)) {
            flash('error', 'Le numéro de téléphone n\'est pas valide.');
            $this->redirect('profile');
        }

        if (mb_strlen($adresse) > 255 || mb_strlen($bio) > 1000) {
            flash('error', 'L\'adresse ou la biographie est trop longue.');
            $this->redirect('profile');
        }

        Utilisateur::updateInfo($user['id'], $nom, $prenom);
        Profil::update($user['id'], $telephone, $adresse, $bio);
        flash('success', 'Votre profil a été mis à jour.');
        $this->redirect('profile');
    }

    // Changer ou retirer la photo de profil
    public function updatePhoto()
    {
        $user = $this->requireLogin();
        $this->requirePost();

        if (isset($_POST['retirer'])) {
            $old = Profil::findByUser($user['id'])['photo'];
            if ($old && is_file(__DIR__ . '/../../uploads/profils/' . $old)) {
                unlink(__DIR__ . '/../../uploads/profils/' . $old);
            }
            Profil::updatePhoto($user['id'], null);
            flash('success', 'Votre photo a été retirée.');
            $this->redirect('profile');
        }

        $error = $this->savePhoto($user['id']);
        if ($error) {
            flash('error', $error);
        } elseif (!empty($_FILES['photo']['name'])) {
            flash('success', 'Votre photo de profil a été changée.');
        }
        $this->redirect('profile');
    }

    public function updatePassword()
    {
        $user = $this->requireLogin();
        $this->requirePost();

        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirm'] ?? '';

        if (!password_verify($current, $user['mot_de_passe'])) {
            flash('error', 'Le mot de passe actuel est incorrect.');
        } elseif (!Utilisateur::motDePasseValide($new)) {
            flash('error', Utilisateur::REGLE_MOT_DE_PASSE);
        } elseif ($new !== $confirm) {
            flash('error', 'Les deux nouveaux mots de passe ne sont pas identiques.');
        } else {
            Utilisateur::updatePassword($user['id'], $new);
            flash('success', 'Votre mot de passe a été changé.');
        }
        $this->redirect('profile');
    }

    private function savePhoto($userId)
    {
        if (empty($_FILES['photo']['name'])) {
            return '';
        }
        $file = $_FILES['photo'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return 'Le téléchargement de la photo a échoué.';
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            return 'La photo ne doit pas dépasser 2 Mo.';
        }

        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($types[$mime])) {
            return 'La photo doit être au format JPG, PNG ou WEBP.';
        }

        $folder = __DIR__ . '/../../uploads/profils/';
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $old = Profil::findByUser($userId)['photo'];
        $name = 'user_' . $userId . '_' . time() . '.' . $types[$mime];
        if (!move_uploaded_file($file['tmp_name'], $folder . $name)) {
            return 'Impossible d\'enregistrer la photo.';
        }
        if ($old && is_file($folder . $old)) {
            unlink($folder . $old);
        }
        Profil::updatePhoto($userId, $name);
        return '';
    }
}
