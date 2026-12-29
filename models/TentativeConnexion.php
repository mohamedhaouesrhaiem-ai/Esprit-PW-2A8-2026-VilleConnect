<?php
require_once __DIR__ . '/../config/database.php';

// Protection contre les essais de mots de passe : 5 échecs en 10 minutes bloquent la connexion pour cet email.
class TentativeConnexion
{
    const MAX = 5;
    const MINUTES = 10;

    private static function table()
    {
        Database::connect()->exec('CREATE TABLE IF NOT EXISTS tentative_connexion (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(100) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            date_tentative DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (email, date_tentative)
        )');
    }

    private static function cle($email)
    {
        return mb_strtolower(mb_substr(trim($email), 0, 100));
    }

    public static function estBloque($email)
    {
        self::table();
        $st = Database::connect()->prepare('SELECT COUNT(*) FROM tentative_connexion WHERE email = ? AND ip = ? AND date_tentative > NOW() - INTERVAL ' . self::MINUTES . ' MINUTE');
        $st->execute([self::cle($email), $_SERVER['REMOTE_ADDR'] ?? '']);
        return $st->fetchColumn() >= self::MAX;
    }

    public static function ajouter($email)
    {
        $st = Database::connect()->prepare('INSERT INTO tentative_connexion (email, ip) VALUES (?, ?)');
        $st->execute([self::cle($email), $_SERVER['REMOTE_ADDR'] ?? '']);
    }

    // Connexion réussie : on efface les échecs de cet email, et les anciens.
    public static function effacer($email)
    {
        $st = Database::connect()->prepare('DELETE FROM tentative_connexion WHERE email = ? OR date_tentative < NOW() - INTERVAL 1 DAY');
        $st->execute([self::cle($email)]);
    }

    public static function message()
    {
        return 'Trop de tentatives. Réessayez dans ' . self::MINUTES . ' minutes.';
    }
}
