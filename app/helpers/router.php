<?php
// ══════════════════════════════════════════════
//  SakayXpress – Simple Router
// ══════════════════════════════════════════════

class Router {
    private $routes = [];
    private $groupStack = [];

    public function get($path, $handler) {
        return $this->addRoute('GET', $path, $handler);
    }
    public function post($path, $handler) {
        return $this->addRoute('POST', $path, $handler);
    }

    private function addRoute($method, $path, $handler) {
        $prefix = '';
        $middleware = [];
        foreach ($this->groupStack as $g) {
            $prefix .= '/' . trim($g['prefix'] ?? '', '/');
            if (!empty($g['middleware'])) $middleware[] = $g['middleware'];
        }
        $fullPath = $prefix . '/' . ltrim($path, '/');
        $fullPath = rtrim($fullPath, '/') ?: '/';
        $r = ['method' => $method, 'path' => $fullPath, 'handler' => $handler, 'middleware' => $middleware];
        $this->routes[] = $r;
        return new RouteProxy($this->routes, count($this->routes) - 1);
    }

    public function group($attrs, $callback) {
        $this->groupStack[] = $attrs;
        $callback($this);
        array_pop($this->groupStack);
    }

    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $base   = parse_url(APP_URL, PHP_URL_PATH) ?? '';
        $uri    = '/' . ltrim(substr($uri, strlen($base)), '/');
        $uri    = rtrim($uri, '/') ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';
            if (!preg_match($pattern, $uri, $matches)) continue;
            array_shift($matches);

            // Run middleware
            foreach ($route['middleware'] as $mw) {
                $fn = $mw;
                if (!is_callable($fn)) {
                    if (function_exists($fn)) $fn();
                }
            }

            $handler = $route['handler'];
            if (is_callable($handler)) {
                call_user_func_array($handler, $matches);
            } elseif (is_string($handler)) {
                $file = APP_ROOT . '/' . $handler . '.php';
                if (file_exists($file)) require $file;
                else { http_response_code(404); echo "View not found: $handler"; }
            }
            return;
        }
        http_response_code(404);
        require APP_ROOT . '/app/views/404.php';
    }
}

class RouteProxy {
    private $routes;
    private $index;
    public function __construct(&$routes, $index) {
        $this->routes =& $routes;
        $this->index   = $index;
    }
    public function middleware($mw) {
        $this->routes[$this->index]['middleware'][] = $mw;
        return $this;
    }
}
