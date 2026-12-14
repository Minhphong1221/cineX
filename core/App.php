<?php
/**
 * Front Controller / Router cho mô hình PHP MVC
 */
class App
{
    protected string|object $controller = 'HomeController';
    protected string $method = 'index';
    protected array $params = [];

    public function __construct()
    {
        $url = $this->parseUrl();

        if (!empty($url[0])) {
            $candidate = ucfirst(strtolower($url[0])) . 'Controller';
            $controllerFile = ROOT_PATH . '/app/controllers/' . $candidate . '.php';
            if (file_exists($controllerFile)) {
                $this->controller = $candidate;
                unset($url[0]);
            }
        }

        require_once ROOT_PATH . '/app/controllers/' . $this->controller . '.php';
        $this->controller = new $this->controller();

        if (!empty($url[1])) {
            if (method_exists($this->controller, $url[1])) {
                $this->method = $url[1];
                unset($url[1]);
            }
        }

        $this->params = $url ? array_values($url) : [];

        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    private function parseUrl(): array
    {
        if (isset($_GET['url'])) {
            $raw = trim($_GET['url'], '/');
        } else {
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            $base = parse_url(BASE_URL, PHP_URL_PATH) ?? '';
            if ($base && str_starts_with($uri, $base)) {
                $uri = substr($uri, strlen($base));
            }
            $raw = trim(str_replace(['/public/index.php', '/index.php'], '', $uri), '/');
        }

        if ($raw === '') {
            return [];
        }

        $sanitized = filter_var($raw, FILTER_SANITIZE_URL);
        return explode('/', $sanitized);
    }
}
