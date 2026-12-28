<?php
require_once __DIR__ . '/../config/database.php';

// Fidélité : à la 13e visite de Commerces & offres, un produit gratuit (une seule fois par compte).
class FideliteC {
    const SEUIL = 13;
    // Minutes avant qu'une nouvelle page compte comme une nouvelle visite (0 = chaque page, pour tester).
    const DELAI_MINUTES = 30;

    // Crée les tables de fidelite.sql à la première visite : rien à importer.
    function __construct() {
        $db = config::getConnexion();
        try {
            $db->query("SELECT 1 FROM FideliteVisite LIMIT 1");
        } catch (PDOException $e) {
            $sql = preg_replace('/^(--|USE |SET NAMES).*$/m', '', file_get_contents(__DIR__ . '/../fidelite.sql'));
            foreach (explode(';', $sql) as $requete) {
                if (trim($requete) != '') { $db->exec($requete); }
            }
        }
    }

    function compterVisite($user_id) {
        $nouvelle = "(derniere_visite IS NULL OR derniere_visite <= NOW() - INTERVAL " . (int) self::DELAI_MINUTES . " MINUTE)";
        config::getConnexion()->prepare(
            "INSERT INTO FideliteVisite (user_id, visites, derniere_visite) VALUES (?, 1, NOW())
             ON DUPLICATE KEY UPDATE
                visites = IF($nouvelle, visites + 1, visites),
                derniere_visite = IF($nouvelle, NOW(), derniere_visite)")
            ->execute([$user_id]);
    }

    function getEtat($user_id) {
        $q = config::getConnexion()->prepare(
            "SELECT f.visites, f.code, p.nom AS produit, c.nom AS commerce
             FROM FideliteVisite f
             LEFT JOIN ProduitCadeau p ON p.id = f.produit_id
             LEFT JOIN Commerce c ON c.id = p.commerce_id
             WHERE f.user_id = ?");
        $q->execute([$user_id]);
        return $q->fetch();
    }

    function getProduits() {
        return config::getConnexion()->query(
            "SELECT p.id, p.nom, c.nom AS commerce FROM ProduitCadeau p
             JOIN Commerce c ON c.id = p.commerce_id ORDER BY c.nom, p.nom")->fetchAll();
    }

    // La condition du UPDATE empêche de choisir deux fois ou avant la 13e visite.
    function choisir($user_id, $produit_id) {
        if (!in_array($produit_id, array_map('intval', array_column($this->getProduits(), 'id')), true)) {
            return;
        }
        config::getConnexion()->prepare(
            "UPDATE FideliteVisite SET produit_id = ?, code = ?, date_choix = NOW()
             WHERE user_id = ? AND code IS NULL AND visites >= ?")
            ->execute([$produit_id, strtoupper(bin2hex(random_bytes(4))), $user_id, self::SEUIL]);
    }
}
