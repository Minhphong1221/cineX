<?php
/**
 * Cấu hình hệ thống CineX - PHP MVC
 */

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = preg_replace('#/public$#', '', rtrim($scriptDir, '/'));

define('BASE_URL', $protocol . $host . $basePath);
define('APP_NAME', 'CineX - Hệ thống rạp chiếu phim');

// Cấu hình Database CineX
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');
define('DB_NAME', 'CineX');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// (Tùy chọn) Dán Gemini API Key miễn phí từ https://aistudio.google.com/apikey để AI trả lời bằng Gemini 2.5 Flash
define('GEMINI_API_KEY', '');
