<?php
// includes/auth_guard.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function currentUser() {
    return $_SESSION['user'] ?? null;
}

// ⚠️ 修改這裡：未登入時，改導向到你自己的 login.php
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

// ⚠️ 修改這裡：如果不是管理員，直接導回首頁
function requireAdmin() {
    requireLogin();
    $user = currentUser();
    if (($user['role'] ?? '') !== 'admin') {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}
