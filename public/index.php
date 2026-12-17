<?php
/**
 * Entry Point của ứng dụng CineX (PHP MVC)
 */
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax']);
session_start();

define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/config/Database.php';
require_once ROOT_PATH . '/core/Model.php';
require_once ROOT_PATH . '/core/SessionGuard.php';
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/App.php';

try {
    SessionGuard::refresh();
    $app = new App();
} catch (Throwable $e) {
    error_log('CineX: '.$e->getMessage());
    if (!headers_sent()) http_response_code(500);
    echo 'CineX gặp lỗi hệ thống. Kiểm tra cấu hình CSDL, chạy migration V6 và xem PHP error log.';
}
