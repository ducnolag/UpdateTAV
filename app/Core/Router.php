<?php
namespace App\Core;

/** Ánh xạ URL -> [Controller, phương thức]. Hỗ trợ tham số dạng /san-pham/{slug}. */
class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes[] = ['GET', $path, $handler];
    }

    public function post(string $path, array $handler): void
    {
        $this->routes[] = ['POST', $path, $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');

        foreach ($this->routes as [$routeMethod, $routePath, $handler]) {
            if ($routeMethod !== $method) {
                continue;
            }
            $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $routePath) . '$#u';
            if (!preg_match($pattern, $path, $m)) {
                continue;
            }
            // Mọi request POST đều phải có CSRF token hợp lệ
            if ($method === 'POST') {
                Csrf::verify();
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $action] = $handler;
            (new $class())->$action(...array_values($params));
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Không tìm thấy trang']);
    }
}
