<?php
if (defined('APP_URL')) return;

// --- 資料庫 ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'imf_exam');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- 網站根 URL ---
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST']; // 這會自動抓取當前的 localhost 或當前 IP
define('APP_URL', $protocol . $domainName . '/imf_exam');

// --- 上傳設定 ---
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 20 * 1024 * 1024);
define('ALLOWED_TYPES', ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);

// --- Session ---
session_name('IMF_SESSION');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}