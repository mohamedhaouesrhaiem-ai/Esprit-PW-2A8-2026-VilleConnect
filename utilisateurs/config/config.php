<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'villeconnect');
define('DB_USER', 'root');
define('DB_PASS', '');

$dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('BASE_URL', $dir . '/');

// Adresse du site VilleConnect principal (le module est dans le dossier utilisateurs/public/)
define('SITE_URL', rtrim(dirname(dirname($dir)), '/\\') . '/');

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
