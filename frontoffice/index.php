<?php
// Entrée du Front Office (site des citoyens). On commence par la page de connexion.
require_once __DIR__ . '/../config/session.php';
demarrerSession('VC_FRONT');
$_SESSION = [];
header('Location: ../index.php?page=signin');
exit;
