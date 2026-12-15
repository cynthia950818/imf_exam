<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nycuId   = trim($_POST['nycu_id'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nycuId) || empty($password)) {
        $error = '請輸入學號與密碼！';
    } else {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE nycu_id = ?');
        $stmt->execute([$nycuId]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id'           => $user['id'],
                'nycu_id'      => $user['nycu_id'],
                'display_name' => $user['display_name'],
                'role'         => $user['role']
            ];

            $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);

            header('Location: ' . APP_URL . '/index.php');
            exit;
        } else {
            $error = '學號或密碼錯誤！';
        }
    }
}

// 🛠️ 關鍵：在表單前面引入導覽列
include __DIR__ . '/includes/header.php';
?>

<div style="max-width: 400px; margin: 40px auto; padding: 30px; background: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
    <h2 style="margin-bottom: 8px; font-size: 24px; font-weight: 600;">學生登入</h2>
    <p style="color: #666; font-size: 14px; margin-bottom: 24px;">歡迎使用考古題系統，請登入帳號</p>

    <?php if ($error): ?>
        <div class="alert alert-danger" style="color: red; background: #fff5f5; padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; border: 1px solid #ffe3e3;">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group" style="margin-bottom: 20px;">
            <label class="form-label" style="display: block; margin-bottom: 8px; font-weight: 500;">學號</label>
            <input type="text" name="nycu_id" class="form-control" placeholder="請輸入學號" style="width: 100%;" required>
        </div>

        <div class="form-group" style="margin-bottom: 35px;">
            <label class="form-label" style="display: block; margin-bottom: 8px; font-weight: 500;">密碼</label>
            <input type="password" name="password" class="form-control" placeholder="請輸入密碼" style="width: 100%;" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="width: 100%; padding: 10px; font-size: 16px;">登入系統</button>
    </form>
    
    <p style="margin-top: 24px; text-align: center; font-size: 14px; color: #666;">
        還沒有帳號？ <a href="register.php" style="color: #4f46e5; text-decoration: none; font-weight: 500;">點此註冊</a>
    </p>
</div>

<?php 
// 🛠️ 關鍵：在結尾引入頁尾，把 main 和 container 標籤補齊
include __DIR__ . '/includes/footer.php'; 
?>