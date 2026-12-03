<?php
declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

final class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);
        if (!\is_string($path)) {
            Response::error('Ruta no encontrada.', 404);
        }

        $path = $this->normalizePath($path);
        $method = strtoupper($method);

        $allowedMethods = [];
        foreach ($this->routes as $routeKey => $handler) {
            [$routeMethod, $routePath] = explode(' ', $routeKey, 2);
            $parameters = [];
            if (!$this->matchRoute($routePath, $path, $parameters)) {
                continue;
            }

            if ($routeMethod === $method) {
                \call_user_func_array($handler, array_values($parameters));
                return;
            }

            $allowedMethods[] = $routeMethod;
        }

        if ($allowedMethods !== []) {
            header('Allow: ' . implode(', ', $allowedMethods));
            Response::error('Método no permitido.', 405);
        }

        Response::error('Ruta no encontrada.', 404);
    }

    private function add(string $method, string $path, callable $handler): void
    {
        if ($path === '' || $path[0] !== '/') {
            throw new InvalidArgumentException('Las rutas deben comenzar con "/".');
        }

        $normalizedPath = $this->normalizePath($path);
        $key = strtoupper($method) . ' ' . $normalizedPath;

        if (isset($this->routes[$key])) {
            throw new InvalidArgumentException('La ruta ya está registrada.');
        }

        $this->routes[$key] = $handler;
    }

    private function matchRoute(string $routePath, string $path, array &$parameters): bool
    {
        if (strpos($routePath, '{') === false) {
            return $routePath === $path;
        }

        preg_match_all(
            '/\{([A-Za-z_][A-Za-z0-9_]*)\}/',
            $routePath,
            $placeholders,
            PREG_OFFSET_CAPTURE
        );

        $pattern = '';
        $offset = 0;
        foreach ($placeholders[0] as $index => $placeholder) {
            [$token, $position] = $placeholder;
            $pattern .= preg_quote(substr($routePath, $offset, $position - $offset), '#');
            $pattern .= '(?P<' . $placeholders[1][$index][0] . '>[^/]+)';
            $offset = $position + \strlen($token);
        }

        $pattern .= preg_quote(substr($routePath, $offset), '#');
        if (preg_match('#^' . $pattern . '$#D', $path, $matches) !== 1) {
            return false;
        }

        foreach ($placeholders[1] as [$name]) {
            $parameters[$name] = rawurldecode($matches[$name]);
        }

        return true;
    }

    private function normalizePath(string $path): string
    {
        $deploymentPrefix = '/backend/public';
        if (
            strncmp($path, $deploymentPrefix, \strlen($deploymentPrefix)) === 0
            && (
                \strlen($path) === \strlen($deploymentPrefix)
                || $path[\strlen($deploymentPrefix)] === '/'
            )
        ) {
            $path = substr($path, \strlen($deploymentPrefix));
        }

        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }
}
