<?php

namespace App\Core;

/**
 * 路由器
 */
class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, array $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    public function put(string $path, array $handler): self
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    public function delete(string $path, array $handler): self
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    private function addRoute(string $method, string $path, array $handler): self
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
        ];
        return $this;
    }

    public function dispatch(): void
    {
        $method = Request::method();
        $uri = Request::uri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = $this->pathToPattern($route['path']);
            
            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                $params = array_filter($matches, fn($k) => !is_numeric($k), ARRAY_FILTER_USE_KEY);
                
                [$controller, $action] = $route['handler'];
                $controllerClass = "App\\Controllers\\{$controller}";
                
                if (!class_exists($controllerClass)) {
                    Response::error("Controller not found: {$controller}", 500);
                }

                $instance = new $controllerClass();
                
                if (!method_exists($instance, $action)) {
                    Response::error("Action not found: {$action}", 500);
                }

                $instance->$action(...array_values($params));
                return;
            }
        }

        Response::error('路由未找到', 404);
    }

    private function pathToPattern(string $path): string
    {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }
}
