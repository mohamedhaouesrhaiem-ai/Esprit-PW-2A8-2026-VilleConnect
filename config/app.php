<?php
// Réglages de la partie comptes : session du Front Office, adresse du site, protection des formulaires.
require_once __DIR__ . '/session.php';
demarrerSession('VC_FRONT');

$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('BASE_URL', $dir . '/');

// Adresse du site (le dossier du projet)
define('SITE_URL', BASE_URL);

// XAMPP n'envoie pas d'emails : le lien « mot de passe oublié » est affiché, mais seulement sur votre propre ordinateur.
define('MODE_DEMO', in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true));

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function check_csrf()
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(403);
        exit('Requête invalide.');
    }
}

function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
