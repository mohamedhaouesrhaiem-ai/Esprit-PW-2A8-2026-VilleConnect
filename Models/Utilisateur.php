<?php
class Utilisateur
{
    const REGLE_MOT_DE_PASSE = 'Le mot de passe doit contenir au moins 8 caractères, avec une lettre et un chiffre.';

    public static function motDePasseValide($mdp)
    {
        return strlen($mdp) >= 8 && preg_match('/[A-Za-z]/', $mdp) && preg_match('/[0-9]/', $mdp);
    }

    public static function nomValide($nom)
    {
        return (bool) preg_match("/^[\\p{L} '\\-]{2,50}$/u", $nom);
    }

    private const SELECT = 'SELECT u.*, r.nom AS role FROM utilisateur u JOIN role r ON r.id = u.role_id';

    public static function find($id)
    {
        $st = Database::connect()->prepare(self::SELECT . ' WHERE u.id = ?');
        $st->execute([$id]);
        return $st->fetch();
    }

    public static function findByEmail($email)
    {
        $st = Database::connect()->prepare(self::SELECT . ' WHERE u.email = ?');
        $st->execute([$email]);
        return $st->fetch();
    }

    public static function all()
    {
        return Database::connect()->query(self::SELECT . ' ORDER BY u.id')->fetchAll();
    }

    public static function emailExists($email, $exceptId = 0)
    {
        $st = Database::connect()->prepare('SELECT COUNT(*) FROM utilisateur WHERE email = ? AND id <> ?');
        $st->execute([$email, $exceptId]);
        return $st->fetchColumn() > 0;
    }

    public static function create($nom, $prenom, $email, $password, $roleId)
    {
        $pdo = Database::connect();
        $st = $pdo->prepare('INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id) VALUES (?, ?, ?, ?, ?)');
        $st->execute([$nom, $prenom, $email, password_hash($password, PASSWORD_DEFAULT), $roleId]);
        return $pdo->lastInsertId();
    }

    public static function updateInfo($id, $nom, $prenom)
    {
        $st = Database::connect()->prepare('UPDATE utilisateur SET nom = ?, prenom = ? WHERE id = ?');
        $st->execute([$nom, $prenom, $id]);
    }

    public static function updatePassword($id, $password)
    {
        $st = Database::connect()->prepare('UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?');
        $st->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public static function updateRole($id, $roleId)
    {
        $st = Database::connect()->prepare('UPDATE utilisateur SET role_id = ? WHERE id = ?');
        $st->execute([$roleId, $id]);
    }

    public static function updateStatut($id, $statut)
    {
        $st = Database::connect()->prepare('UPDATE utilisateur SET statut = ? WHERE id = ?');
        $st->execute([$statut, $id]);
    }

    public static function delete($id)
    {
        $st = Database::connect()->prepare('DELETE FROM utilisateur WHERE id = ?');
        $st->execute([$id]);
    }
}
