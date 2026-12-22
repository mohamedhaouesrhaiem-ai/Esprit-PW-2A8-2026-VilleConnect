<?php
class Profil
{
    public static function create($userId)
    {
        $st = Database::connect()->prepare('INSERT INTO profil (user_id) VALUES (?)');
        $st->execute([$userId]);
    }

    public static function findByUser($userId)
    {
        $st = Database::connect()->prepare('SELECT * FROM profil WHERE user_id = ?');
        $st->execute([$userId]);
        $profil = $st->fetch();
        if (!$profil) {
            self::create($userId);
            return self::findByUser($userId);
        }
        return $profil;
    }

    public static function update($userId, $telephone, $adresse, $bio)
    {
        $st = Database::connect()->prepare('UPDATE profil SET telephone = ?, adresse = ?, bio = ? WHERE user_id = ?');
        $st->execute([$telephone, $adresse, $bio, $userId]);
    }

    public static function updatePhoto($userId, $photo)
    {
        $st = Database::connect()->prepare('UPDATE profil SET photo = ? WHERE user_id = ?');
        $st->execute([$photo, $userId]);
    }
}
