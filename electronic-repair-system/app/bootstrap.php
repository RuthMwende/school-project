<?php
/**
 * Application bootstrap.
 *
 * Loaded once at the start of every request by public/index.php. It:
 *   1. registers the class autoloader (so "App\Models\Customer" loads app/Models/Customer.php),
 *   2. reads the .env configuration file,
 *   3. configures error handling and logging,
 *   4. starts a secure PHP session.
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('VIEW_PATH', BASE_PATH . '/resources/views');
define('STORAGE_PATH', BASE_PATH . '/storage');

// ---------------------------------------------------------------------
// 1. Autoloader: namespace App\  ->  folder app/
// ---------------------------------------------------------------------
spl_autoload_register(function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_PATH . '/Helpers/functions.php';
require APP_PATH . '/Helpers/icons.php';

// ---------------------------------------------------------------------
// 2. Configuration (.env -> $_ENV via App\Core\Env)
// ---------------------------------------------------------------------
App\Core\Env::load(BASE_PATH . '/.env');
date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Nairobi'));

// ---------------------------------------------------------------------
// 3. Errors: log everything, only show details when APP_DEBUG=true
// ---------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-errors.log');

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    // Turn warnings/notices into exceptions so bugs are never silently ignored.
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler([App\Core\ErrorHandler::class, 'handle']);

// ---------------------------------------------------------------------
// 4. Session (only for web requests, not for command-line scripts)
// ---------------------------------------------------------------------
if (PHP_SAPI !== 'cli') {
    App\Core\Session::start();
}
