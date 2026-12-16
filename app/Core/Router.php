<?php

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, $handler, ?string $permission = null): void
    {
        $this->addRoute('GET', $path, $handler, $permission);
    }

    public function post(string $path, $handler, ?string $permission = null): void
    {
        $this->addRoute('POST', $path, $handler, $permission);
    }

    private function addRoute(string $method, string $path, $handler, ?string $permission = null): void
    {
        // Convertit /categories/{id}/edit en regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^/' . trim($pattern, '/') . '$#';

        $this->routes[] = [
            'method'  => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'permission' => $permission,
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
                if (!empty($route['permission']) && !$this->isAllowed($route['permission'])) {
                    http_response_code(403);
                    Session::flash('error', 'Accès refusé : droit insuffisant.');
                    $target = (Auth::roleId() === 1) ? '/admin/dashboard' : '/dashboard';
                    header('Location: ' . Env::get('APP_URL') . $target);
                    return;
                }
                $this->callHandler($route['handler'], $request, array_values($params));
                return;
            }
        }

        http_response_code(404);
        echo "404 — Page non trouvée.";
    }

    private function isAllowed(string $permission): bool
    {
        if ($permission === 'rooms.edit_or_create') {
            return Permission::can('rooms.edit') || Permission::can('rooms.create');
        }
        return Permission::can($permission);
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
                error_log("[router] Contrôleur introuvable: $fullClass");
                http_response_code(500);
                echo "Erreur interne.";
                return;
            }

            $controller = new $fullClass();

            if (!method_exists($controller, $method)) {
                error_log("[router] Méthode introuvable: {$fullClass}::{$method}()");
                http_response_code(500);
                echo "Erreur interne.";
                return;
            }

            call_user_func_array([$controller, $method], array_merge([$request], $params));
            return;
        }

        http_response_code(500);
        echo "Handler invalide.";
    }
}