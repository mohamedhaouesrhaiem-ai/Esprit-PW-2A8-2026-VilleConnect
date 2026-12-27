<?php
require_once __DIR__ . '/../../includes/back/session_admin.php';
$_SESSION = [];
session_destroy();
header('Location: connexion.php?sortie=1');
exit;
