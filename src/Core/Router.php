<?php
declare(strict_types=1);
namespace App\Core;

class Router {
    private array $routes = [];
    public function __construct(private App $app) {}
    public function get(string $path, array $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, array $handler): void { $this->add('POST', $path, $handler); }
    private function add(string $method, string $path, array $handler): void { $this->routes[] = compact('method','path','handler'); }

    public function dispatch(string $method, string $uri): void {
        $this->app->rateLimit($uri);
        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) continue;
            $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';
            if (preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, fn($k)=>!is_int($k), ARRAY_FILTER_USE_KEY);
                [$class, $methodName] = $route['handler'];
                $controller = new $class($this->app);
                $controller->$methodName($params);
                return;
            }
        }
        http_response_code(404);
        echo '404 Not Found';
    }
}
