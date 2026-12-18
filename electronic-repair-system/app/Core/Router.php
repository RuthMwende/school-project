<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\Authenticate;
use App\Middleware\VerifyCsrfToken;

/**
 * Maps a URL such as "repairs/12" to a controller method such as
 * RepairController::show(12), after running the security checks:
 *
 *   1. VerifyCsrfToken - every POST must carry the session's CSRF token
 *   2. Authenticate    - protected routes require a logged-in, active user
 *   3. Authorisation   - the route's permission must be granted to the user's role
 *
 * Routes are declared in routes/web.php.
 */
final class Router
{
    /** @var array<int,array{method:string,pattern:string,regex:string,action:array,permission:?string}> */
    private array $routes = [];

    /** Pass PUBLIC as the permission for pages that do not need a login. */
    public const PUBLIC = '__public__';

    public function get(string $path, array $action, ?string $permission = null): void
    {
        $this->add('GET', $path, $action, $permission);
    }

    public function post(string $path, array $action, ?string $permission = null): void
    {
        $this->add('POST', $path, $action, $permission);
    }

    private function add(string $method, string $path, array $action, ?string $permission): void
    {
        $path = trim($path, '/');
        // "customers/{id}" -> regex with a named numeric group
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>\d+)', $path) . '$#';
        $this->routes[] = compact('method', 'path', 'regex', 'action', 'permission') + ['pattern' => $path];
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = trim($uri, '/');
        $allowed = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $uri, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }

            if ($method === 'POST') {
                VerifyCsrfToken::handle();
            }
            if ($route['permission'] !== self::PUBLIC) {
                Authenticate::handle();
                if ($route['permission'] !== null) {
                    Auth::authorize($route['permission']);
                }
            }

            $params = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $fn] = $route['action'];
            (new $class())->$fn(...array_values($params));
            return;
        }

        if ($allowed) {
            throw new HttpException(405, 'Method not allowed.');
        }
        throw new HttpException(404, 'Page not found.');
    }
}
