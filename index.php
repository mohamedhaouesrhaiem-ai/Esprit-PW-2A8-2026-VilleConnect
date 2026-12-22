<?php
// Site VilleConnect : http://localhost:8000/
// On commence toujours par la page de connexion (l'ancienne session est fermée).
session_start();
$_SESSION = [];
header('Location: utilisateurs/public/index.php?page=signin');
exit;
