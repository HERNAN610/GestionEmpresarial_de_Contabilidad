<?php
declare(strict_types=1);

use App\Core\Response;
use App\Helpers\Env;
use App\Helpers\Logger;
use App\Middleware\SessionMiddleware;

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $classPath = substr($class, strlen($prefix));
    $filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app'
        . DIRECTORY_SEPARATOR
        . str_replace('\\', DIRECTORY_SEPARATOR, $classPath)
        . '.php';

    if (is_file($filePath)) {
        require $filePath;
    }
});

try {
    Env::load(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');
    SessionMiddleware::start();

    $router = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'routes'
        . DIRECTORY_SEPARATOR . 'api.php';
    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
} catch (Throwable $exception) {
    Logger::error('Error interno del backend: ' . $exception->getMessage());
    Response::error('Ocurrió un error interno.', 500);
}
