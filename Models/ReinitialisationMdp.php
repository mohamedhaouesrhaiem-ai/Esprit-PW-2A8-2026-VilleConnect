<?php
/**
 * Liens "Mot de passe oublié".
 * On ne stocke jamais le jeton en clair : seulement son empreinte SHA-256.
 * Un lien est valable 1 heure et ne sert qu'une fois.
 */
class ReinitialisationMdp
{
    private const DUREE = 3600; // secondes

    /** Crée un lien pour l'utilisateur et retourne le jeton en clair (à mettre dans l'URL). */
    public static function create($userId)
    {
        self::deleteForUser($userId); // un seul lien actif par utilisateur
        $token = bin2hex(random_bytes(32));
        $st = Database::connect()->prepare(
            'INSERT INTO reinitialisation_mdp (user_id, token_hash, expire_le) VALUES (?, ?, ?)'
        );
        $st->execute([$userId, hash('sha256', $token), date('Y-m-d H:i:s', time() + self::DUREE)]);
        return $token;
    }

    /** Retourne la demande valide (non expirée) correspondant au jeton, ou false. */
    public static function findValid($token)
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        $st = Database::connect()->prepare(
            'SELECT r.*, u.email, u.statut FROM reinitialisation_mdp r
             JOIN utilisateur u ON u.id = r.user_id
             WHERE r.token_hash = ? AND r.expire_le > ?'
        );
        $st->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
        return $st->fetch();
    }

    public static function deleteForUser($userId)
    {
        $st = Database::connect()->prepare('DELETE FROM reinitialisation_mdp WHERE user_id = ?');
        $st->execute([$userId]);
    }
}
