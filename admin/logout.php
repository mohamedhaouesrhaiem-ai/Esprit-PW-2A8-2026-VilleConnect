<?php
// Déconnexion du site Admin : on revient à la connexion, puis au Back Office.
session_start();
$_SESSION = [];
$_SESSION['apres_login'] = 'admin';
header('Location: ../utilisateurs/public/index.php?page=signin');
exit;
