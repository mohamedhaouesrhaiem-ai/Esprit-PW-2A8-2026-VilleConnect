<?php
// Site Admin de VilleConnect : http://localhost:8000/admin/
// On commence toujours par la page de connexion ; après la connexion -> Back Office.
session_start();
$_SESSION = [];
$_SESSION['apres_login'] = 'admin';
header('Location: ../utilisateurs/public/index.php?page=signin');
exit;
