<?php
// Is a citizen logged in on VilleConnect?
function is_logged_in()
{
    global $vcUser;
    return $vcUser !== null;
}

// Send visitors who are not logged in to the VilleConnect sign-in page.
function require_login()
{
    if (!is_logged_in()) {
        header('Location: ../utilisateurs/public/index.php?page=signin');
        exit;
    }
}

// Store a message that will be shown once on the next page ($type: success or error).
function set_flash($text, $type = 'success')
{
    $_SESSION['flash'] = ['text' => $text, 'type' => $type];
}
