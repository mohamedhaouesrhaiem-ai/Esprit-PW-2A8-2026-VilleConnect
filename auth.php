<?php
// Is a visitor logged in?
function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

// Is the logged-in user an administrator?
function is_admin()
{
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Send visitors who are not logged in to the login page.
function require_login()
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// Only administrators may open the page.
function require_admin()
{
    require_login();

    if (!is_admin()) {
        http_response_code(403);
        exit('Accès réservé à l\'administrateur.');
    }
}

// Store a message that will be shown once on the next page ($type: success or error).
function set_flash($text, $type = 'success')
{
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}
