<?php
// Entrée du Back Office (administration). On commence par la page de connexion.
require_once __DIR__ . '/../config/session.php';
demarrerSession('VC_BACK');
$_SESSION = [];
header('Location: ../views/back/connexion.php');
exit;
