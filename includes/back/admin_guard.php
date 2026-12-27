<?php
/**
 * Le Back Office est réservé aux administrateurs connectés.
 * À inclure en première ligne de chaque page du Back Office.
 */
require_once __DIR__ . '/session_admin.php';

if ($utilisateurConnecte == null) {
    header('Location: connexion.php');
    exit;
}
