<?php
declare(strict_types=1);

/**
 * Front controller. Every request that is not a real file under public/
 * lands here (see .htaccess) and is dispatched by the router.
 */
require __DIR__ . '/src/bootstrap.php';

use RealEstate\Core\Router;

$router = new Router();
require __DIR__ . '/src/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', request_path());
