<?php
// PHP et MySQL utilisent la même heure (Tunisie, UTC+1 toute l'année).
date_default_timezone_set('Africa/Tunis');

// Connexion à la base de données (une seule pour tout le site).
const DB_HOST = 'localhost';
const DB_NAME = 'villeconnect';
const DB_USER = 'root';
const DB_PASS = '';

class config {
    private static $pdo = null;

    public static function getConnexion() {
        if (!isset(self::$pdo)) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
                );
                self::$pdo->exec("SET time_zone = '+01:00'");
            } catch (Exception $e) {
                die('Une erreur de connexion à la base de données est survenue.');
            }
        }
        return self::$pdo;
    }
}

// Même connexion, sous le nom utilisé par les modèles des comptes.
class Database {
    public static function connect() {
        return config::getConnexion();
    }
}
