<?php
// includes/header.php
require_once __DIR__ . '/../includes/auth_guard.php';
$user = currentUser();
$page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>資財系考古題系統</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a class="nav-brand" href="<?= APP_URL ?>/index.php">
      📚 資財系考古題系統
      <span class="brand-badge">IMF</span>
    </a>
    <div class="nav-links">
      <a href="<?= APP_URL ?>/index.php" class="<?= $page==='index' ? 'active':'' ?>">瀏覽考古題</a>
      
      <?php if (isLoggedIn()): ?>
        <a href="<?= APP_URL ?>/bookmarks.php" class="<?= $page==='bookmarks' ? 'active':'' ?>">我的收藏</a>
        <a href="<?= APP_URL ?>/upload.php"    class="<?= $page==='upload'    ? 'active':'' ?>">上傳題目</a>
        
        <?php if (($user['role'] ?? '') === 'admin'): ?>
          <a href="<?= APP_URL ?>/admin.php"   class="<?= $page==='admin'     ? 'active':'' ?>">管理後台</a>
        <?php endif; ?>
        
        <div class="nav-user">
          <span class="user-id"><?= htmlspecialchars($user['display_name']) ?> (<?= htmlspecialchars($user['nycu_id']) ?>)</span>
          <a href="<?= APP_URL ?>/logout.php" class="btn-logout">登出</a>
        </div>
      
      <?php else: ?>
        <a href="<?= APP_URL ?>/register.php" class="<?= $page==='register' ? 'active':'' ?>">註冊</a>
        <a href="<?= APP_URL ?>/login.php"    class="btn-login">登入</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container">