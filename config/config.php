<?php
/**
 * Cấu hình hệ thống CineX - PHP MVC
 */

$localConfig = __DIR__ . '/local.php';
if (is_file($localConfig)) require $localConfig;

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = preg_replace('#/public$#', '', rtrim($scriptDir, '/'));

define('BASE_URL', rtrim(getenv('CINEX_BASE_URL') ?: $protocol . $host . $basePath, '/'));
define('APP_NAME', 'CineX - Hệ thống rạp chiếu phim');

// Cấu hình Database CineX
date_default_timezone_set('Asia/Ho_Chi_Minh');
define('DB_HOST', getenv('CINEX_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('CINEX_DB_PORT') ?: '3306');
define('DB_NAME', getenv('CINEX_DB_NAME') ?: 'cinex');
define('DB_USER', getenv('CINEX_DB_USER') ?: 'root');
define('DB_PASS', getenv('CINEX_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// (Tùy chọn) Dán Gemini API Key miễn phí từ https://aistudio.google.com/apikey để AI trả lời bằng Gemini 2.5 Flash
define('GEMINI_API_KEY', getenv('CINEX_GEMINI_API_KEY') ?: '');

function assetUrl(?string $value): string {
    $v=trim((string)$value); if($v==='') return BASE_URL.'/public/images/movie-placeholder.webp';
    $path=parse_url($v,PHP_URL_PATH)?:'';
    $idx=strpos($path,'/public/images/');
    if($idx!==false) return BASE_URL.substr($path,$idx);
    return preg_match('#^https?://#i',$v)?$v:BASE_URL.'/'.ltrim($v,'/');
}
