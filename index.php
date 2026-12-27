<?php
// Point d'entrée du site : connexion, inscription, profil (index.php?page=...).
// Les autres pages sont dans views/front/ (citoyens) et views/back/ (administration).
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

spl_autoload_register(function ($class) {
    $fichiers = [
        __DIR__ . '/controllers/compte/' . $class . '.php',
        __DIR__ . '/models/' . $class . '.php',
        __DIR__ . '/includes/' . strtolower($class) . '.php',
    ];
    foreach ($fichiers as $fichier) {
        if (is_file($fichier)) {
            require_once $fichier;
            return;
        }
    }
});

$routes = require __DIR__ . '/config/routes.php';
$page = $_GET['page'] ?? 'home';

if (!isset($routes[$page])) {
    (new Controller())->notFound();
    exit;
}

[$controller, $action] = $routes[$page];
(new $controller())->$action();
