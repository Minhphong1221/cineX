<?php
/**
 * Base Controller cho PHP MVC
 */
class Controller
{
    protected function model(string $model)
    {
        $path = ROOT_PATH . '/app/models/' . $model . '.php';
        if (!file_exists($path)) {
            throw new RuntimeException("Model {$model} không tồn tại.");
        }
        require_once $path;
        return new $model();
    }

    protected function view(string $view, array $data = []): void
    {
        $viewFile = ROOT_PATH . '/app/views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            throw new RuntimeException("View {$view} không tồn tại.");
        }

        extract($data, EXTR_SKIP);
        require $viewFile;
    }

    protected function redirect(string $path): void
    {
        $url = str_starts_with($path, 'http') ? $path : BASE_URL . '/' . ltrim($path, '/');
        header('Location: ' . $url);
        exit;
    }

    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    protected function getFlash(): ?array
    {
        if (!isset($_SESSION['flash'])) {
            return null;
        }
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrf($token): bool
    {
        return is_string($token) && !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    protected function isLoggedIn(): bool
    {
        return SessionGuard::refresh();
    }

    protected function requireLogin(string $message = 'Vui lòng đăng nhập để tiếp tục.', ?string $redirectAfterLogin = null): void
    {
        if (!$this->isLoggedIn()) {
            if ($redirectAfterLogin !== null && $redirectAfterLogin !== '') {
                $_SESSION['redirect_after_login'] = $redirectAfterLogin;
            }
            $this->setFlash('warning', $message);
            $this->redirect('auth/login');
        }
    }
}

