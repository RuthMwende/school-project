<?php
/**
 * FRONT CONTROLLER - the single entry point of the application.
 *
 * Apache (public/.htaccess) sends every request that is not a real file here,
 * e.g. /repairs/12 arrives as index.php?route=repairs/12.
 * Only this "public" folder is meant to be reachable from the browser; all PHP
 * classes, configuration and the .env file live outside it.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$router = new App\Core\Router();
require BASE_PATH . '/routes/web.php';

$route = $_GET['route'] ?? '';
if ($route === '' || $route === 'index.php') {
    $route = App\Core\Auth::check() ? 'dashboard' : 'login';
}

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $route);
