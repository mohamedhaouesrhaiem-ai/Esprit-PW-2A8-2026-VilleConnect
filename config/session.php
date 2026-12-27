<?php
// Démarre une session protégée. $nom : VC_FRONT (citoyens) ou VC_BACK (administration).
const DUREE_SESSION = 1800; // 30 minutes sans activité, puis il faut se reconnecter

function demarrerSession($nom)
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');       // refuse un identifiant de session inventé
    session_name($nom);
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,                        // le JavaScript ne peut pas lire le cookie
        'samesite' => 'Lax',                       // un autre site ne peut pas envoyer un formulaire à notre place
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();

    if (isset($_SESSION['derniere_activite']) && time() - $_SESSION['derniere_activite'] > DUREE_SESSION) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['derniere_activite'] = time();

    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');      // le site ne peut pas être affiché dans un autre site
        header('X-Content-Type-Options: nosniff');
        // Les autres sites reçoivent seulement « http://localhost », pas la page visitée.
        // OpenStreetMap a besoin de cette adresse : sans elle, il bloque les cartes (erreur 403).
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
