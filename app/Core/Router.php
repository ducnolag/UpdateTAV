<?php
namespace App\Core;

/**
 * Ánh xạ URL -> [Controller, phương thức]. Hỗ trợ tham số dạng /san-pham/{slug}
 * và danh sách middleware chạy trước controller (kiểm tra đăng nhập, phân quyền).
 */
class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->routes[] = ['GET', $path, $handler, $middleware];
    }

    /**
     * @param bool $csrf false CHỈ dành cho webhook do máy chủ khác gọi tới (không có phiên, không có token);
     *                   route đó phải tự xác thực bằng khoá bí mật riêng.
     */
    public function post(string $path, array $handler, array $middleware = [], bool $csrf = true): void
    {
        $this->routes[] = ['POST', $path, $handler, $middleware, $csrf];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');

        foreach ($this->routes as $route) {
            [$routeMethod, $routePath, $handler, $middleware] = $route;
            if ($routeMethod !== $method) {
                continue;
            }
            $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $routePath) . '$#u';
            if (!preg_match($pattern, $path, $m)) {
                continue;
            }

            // Mọi request POST đều phải có CSRF token hợp lệ, trừ route đã khai báo rõ là không cần (webhook)
            if ($method === 'POST' && ($route[4] ?? true)) {
                Csrf::verify();
            }
            // Middleware: tên lớp hoặc đối tượng có phương thức handle()
            foreach ($middleware as $mw) {
                (is_string($mw) ? new $mw() : $mw)->handle();
            }

            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $action] = $handler;
            (new $class())->$action(...array_values($params));
            return;
        }

        http_response_code(404);
        if (strncmp($path, '/api/', 5) === 0) {
            // Web API luôn trả JSON, kể cả khi sai đường dẫn
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['data' => null, 'error' => ['code' => 'not_found', 'message' => 'Không có endpoint ' . $method . ' ' . $path]], JSON_UNESCAPED_UNICODE);
            return;
        }
        View::render('errors/404', ['title' => 'Không tìm thấy trang']);
    }
}
