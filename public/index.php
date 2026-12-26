<?php
declare(strict_types=1);

// Under PHP's built-in server (php -S localhost:8000 -t public public/index.php),
// return false to serve static assets and any not-yet-migrated .php files directly.
if (PHP_SAPI === 'cli-server') {
    $requestedPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $root          = realpath(__DIR__);
    $file          = realpath(__DIR__ . $requestedPath);

    if (
        $root !== false
        && $file !== false
        && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
        && is_file($file)
        && $file !== __FILE__
    ) {
        return false;
    }
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Auth;
use App\Config;
use App\Csrf;
use App\Upload;

date_default_timezone_set((string) Config::get('app.timezone', 'Australia/Adelaide'));

$logDir = dirname(__DIR__) . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/php-error.log');
error_reporting(E_ALL);
ini_set('display_errors', Config::get('app.debug', false) ? '1' : '0');

$startSession = static function (): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
};

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$lookup = $method === 'HEAD' ? 'GET' : $method;
$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path   = $path === '' ? '/' : $path;

$routes = require dirname(__DIR__) . '/config/routes.php';
$key    = $lookup . ' ' . $path;

if (!isset($routes[$key])) {
    $allowedMethods = [];
    foreach (array_keys($routes) as $routeKey) {
        [$routeMethod, $routePath] = explode(' ', $routeKey, 2);
        if ($routePath === $path) {
            $allowedMethods[] = $routeMethod;
        }
    }

    $startSession();
    if ($allowedMethods) {
        header('Allow: ' . implode(', ', array_unique($allowedMethods)));
        abort(405);
    }

    abort(404);
}

[$handler, $flags] = $routes[$key];
[$controllerClass, $action] = $handler;

if ($flags['private'] ?? false) {
    header('Referrer-Policy: no-referrer');
    header('X-Robots-Tag: noindex, nofollow');
}

if ($flags['session'] ?? true) {
    $startSession();
}

if ($flags['auth'] ?? false) {
    Auth::requireLogin();
}

if ($flags['csrf'] ?? false) {
    if (!($flags['upload'] ?? false) || !Upload::postTooLarge()) {
        Csrf::verify();
    }
}

try {
    (new $controllerClass())->$action();
} catch (Throwable $e) {
    error_log('Unhandled exception: ' . $e->getMessage());
    if (!($flags['session'] ?? true)) {
        http_response_code(500);
        header('Content-Type: text/plain');
        exit('Internal Server Error');
    }
    if (Config::get('app.debug', false)) {
        throw $e;
    }
    abort(500);
}