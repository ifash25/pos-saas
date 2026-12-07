<?php
namespace App\Core;

/**
 * Router sederhana dengan middleware pipeline.
 * Mendukung route statis + parameter {id}.
 */
class Router
{
    /** @var array<string, array<int, array{pattern:string,handler:callable|array,middleware:array}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    private function addRoute(string $method, string $path, callable|array $handler, array $middleware): void
    {
        // Konversi /products/{id} => regex
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';
        $this->routes[$method][] = [
            'pattern'    => $pattern,
            'path'       => $path,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $uri = parse_url($uri, PHP_URL_PATH) ?? '/';
        $uri = rtrim($uri, '/');
        if ($uri === '') $uri = '/';

        if (!isset($this->routes[$method])) {
            $this->abort(405, 'Method Not Allowed');
            return;
        }

        foreach ($this->routes[$method] as $route) {
            if (preg_match($route['pattern'], $uri, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

                // Jalankan middleware pipeline
                foreach ($route['middleware'] as $mw) {
                    $result = null;
                    if (is_object($mw) && method_exists($mw, 'handle')) {
                        $result = $mw->handle($params);
                    } elseif (is_string($mw) && class_exists($mw)) {
                        $instance = new $mw();
                        if (method_exists($instance, 'handle')) {
                            $result = $instance->handle($params);
                        }
                    } elseif (is_callable($mw)) {
                        $result = $mw($params);
                    }
                    if ($result === false) return; // middleware menghentikan request
                }

                $this->invoke($route['handler'], $params);
                return;
            }
        }

        $this->abort(404, 'Halaman tidak ditemukan');
    }

    private function invoke(callable|array $handler, array $params): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $instance = new $class();
            $instance->$method(...array_values($params));
            return;
        }
        $handler(...array_values($params));
    }

    private function abort(int $code, string $message): void
    {
        http_response_code($code);
        $view = __DIR__ . '/../Views/errors/' . $code . '.php';
        if (file_exists($view)) {
            require $view;
        } else {
            echo "<h1>$code</h1><p>" . htmlspecialchars($message) . '</p>';
        }
    }
}
