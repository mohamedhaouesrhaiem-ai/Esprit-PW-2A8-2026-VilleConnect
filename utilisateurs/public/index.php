<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';

spl_autoload_register(function ($class) {
    foreach (['Controllers', 'Models', 'Helpers'] as $folder) {
        $file = __DIR__ . '/../app/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$routes = require __DIR__ . '/../app/routes.php';
$page = $_GET['page'] ?? 'home';

if (!isset($routes[$page])) {
    (new Controller())->notFound();
    exit;
}

[$controller, $action] = $routes[$page];
(new $controller())->$action();
