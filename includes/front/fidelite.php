<?php
// A inclure AVANT tout affichage : compte la visite, traite le choix du cadeau, prépare le bandeau.
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../../Controllers/FideliteC.php';

$fidelite = null;
$fideliteProduits = [];
if ($utilisateurConnecte !== null) {
    try {
        $fc = new FideliteC();
        $uid = (int) $utilisateurConnecte['id'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadeau_id'])) {
            if (hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
                $fc->choisir($uid, (int) $_POST['cadeau_id']);
            }
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        }
        $fc->compterVisite($uid);
        $etat = $fc->getEtat($uid);
        if ($etat && $etat['visites'] >= FideliteC::SEUIL) {
            $fidelite = $etat;
            $fideliteProduits = $fc->getProduits();
        }
    } catch (PDOException $e) {
        // Tables pas encore importées : la page reste utilisable sans le bandeau.
        error_log('Fidelite : ' . $e->getMessage());
    }
}
