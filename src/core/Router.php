<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $url, array $handler): void
    {
        $this->add("GET", $url, $handler);
    }

    public function post(string $url, array $handler): void
    {
        $this->add("POST", $url, $handler);
    }

    private function add(string $method, string $url, array $handler): void
    {
        $url = $this->normalize($url);
        $regex = $this->toRegex($url);

        $this->routes[] = [
            "method"  => $method,
            "url"     => $url,
            "regex"   => $regex,
            "handler" => $handler
        ];
    }

    private function toRegex(string $url): string
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $url);
        return "#^" . $regex . "$#";
    }

    private function normalize(string $url): string
    {
        if ($url !== '/') {
            $url = rtrim($url, '/');
        }
        return $url === '' ? '/' : $url;
    }

    public function dispatch(string $method, string $url): void
    {
        $path = parse_url($url, PHP_URL_PATH);
        $path = $this->normalize($path);
        
        $allowed = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                $allowed[] = $route['method']; 
                
                if ($route['method'] !== $method) {
                    continue;
                }

                $params = array_filter(
                    $matches,
                    static fn($key) => !is_int($key),
                    ARRAY_FILTER_USE_KEY
                );

                call_user_func_array($route['handler'], array_values($params));
                return;
            }
        }

        if ($allowed !== []) {
            http_response_code(405);
            header('Allow: ' . implode(', ', $allowed));
            echo "405 Method Not Allowed (Метод не разрешен)";
            return;
        }

        http_response_code(404);
        echo "404 Not Found (Страница не найдена)";
    }
}