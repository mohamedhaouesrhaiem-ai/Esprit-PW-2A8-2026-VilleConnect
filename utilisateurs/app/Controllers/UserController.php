<?php
class UserController extends Controller
{
    public function index()
    {
        $this->requireAdmin();
        $this->render('pages/users', [
            'title' => 'Utilisateurs',
            'currentPage' => 'users',
            'users' => Utilisateur::all(),
            'roles' => Role::all(),
        ]);
    }

    public function changeRole()
    {
        $admin = $this->requireAdmin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);
        $roleId = (int) ($_POST['role_id'] ?? 0);

        if ($id === (int) $admin['id']) {
            flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
        } elseif (!Utilisateur::find($id) || !Role::find($roleId)) {
            flash('error', 'Utilisateur ou rôle introuvable.');
        } else {
            Utilisateur::updateRole($id, $roleId);
            flash('success', 'Le rôle a été modifié.');
        }
        $this->redirect('users');
    }

    public function toggleStatus()
    {
        $admin = $this->requireAdmin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);
        $user = Utilisateur::find($id);

        if ($id === (int) $admin['id']) {
            flash('error', 'Vous ne pouvez pas bloquer votre propre compte.');
        } elseif (!$user) {
            flash('error', 'Utilisateur introuvable.');
        } elseif ($user['statut'] === 'actif') {
            Utilisateur::updateStatut($id, 'bloque');
            flash('success', 'Le compte a été bloqué.');
        } else {
            Utilisateur::updateStatut($id, 'actif');
            flash('success', 'Le compte a été débloqué.');
        }
        $this->redirect('users');
    }

    public function delete()
    {
        $admin = $this->requireAdmin();
        $this->requirePost();

        $id = (int) ($_POST['id'] ?? 0);

        if ($id === (int) $admin['id']) {
            flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        } elseif (!Utilisateur::find($id)) {
            flash('error', 'Utilisateur introuvable.');
        } else {
            Utilisateur::delete($id);
            flash('success', 'L\'utilisateur a été supprimé.');
        }
        $this->redirect('users');
    }
}
