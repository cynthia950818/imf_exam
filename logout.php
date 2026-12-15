<?php
// logout.php — 登出清除 Session
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 清除所有 Session 資料
$_SESSION = [];
session_destroy();

// 導回首頁
header('Location: ' . APP_URL . '/index.php');
exit;