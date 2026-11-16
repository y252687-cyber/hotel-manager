<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, $handler): void
    {
        // Convertit /categories/{id}/edit en regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^/' . trim($pattern, '/') . '$#';

        $this->routes[] = [
            'method'  => $method,
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): void
    {
        $path   = $request->path();
        $method = $request->method();

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches)) {
                // Extrait uniquement les paramètres nommés
                $params = [];
                foreach ($matches as $key => $value) {
                    if (!is_int($key)) {
                        $params[$key] = $value;
                    }
                }
                $this->callHandler($route['handler'], $request, array_values($params));
                return;
            }
        }

        http_response_code(404);
        echo "404 — Page non trouvée : <code>" . htmlspecialchars($path) . "</code>";
    }

    private function callHandler($handler, Request $request, array $params = []): void
    {
        if (is_callable($handler)) {
            call_user_func_array($handler, array_merge([$request], $params));
            return;
        }

        if (is_string($handler) && strpos($handler, '@') !== false) {
            [$class, $method] = explode('@', $handler, 2);
            $fullClass = 'App\\Controllers\\' . $class;

            if (!class_exists($fullClass)) {
                http_response_code(500);
                echo "Contrôleur introuvable : <code>{$fullClass}</code>";
                return;
            }

            $controller = new $fullClass();

            if (!method_exists($controller, $method)) {
                http_response_code(500);
                echo "Méthode introuvable : <code>{$fullClass}::{$method}()</code>";
                return;
            }

            call_user_func_array([$controller, $method], array_merge([$request], $params));
            return;
        }

        http_response_code(500);
        echo "Handler invalide.";
    }
}