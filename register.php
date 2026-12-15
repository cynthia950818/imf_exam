<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 🛠️ 接收欄位（同步加入確認密碼欄位）
    $nycuId          = trim($_POST['nycu_id'] ?? '');
    $displayName     = trim($_POST['display_name'] ?? '');
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? ''; // 💡 新增確認密碼變數

    // 🎯 修正後的篩選條件
    if (empty($nycuId) || empty($displayName) || empty($password) || empty($passwordConfirm)) {
        $error = '所有欄位皆為必填！';
    } elseif (!preg_match('/^\d{9}$/', $nycuId)) {
        // 💡 改為只檢查 9 碼純數字，全面包容轉學生、雙主修同學
        $error = '學號格式不正確！請輸入 9 碼純數字學號';
    } elseif ($password !== $passwordConfirm) {
        // 💡 檢查兩次密碼是否一致
        $error = '兩次輸入的密碼不相同！';
    } else {
        $pdo = db();
        
        $stmt = $pdo->prepare('SELECT id FROM users WHERE nycu_id = ?');
        $stmt->execute([$nycuId]);
        if ($stmt->fetch()) {
            $error = '該學號已經被註冊過了！';
        } else {
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare('INSERT INTO users (nycu_id, display_name, password, role) VALUES (?, ?, ?, "student")');
            if ($stmt->execute([$nycuId, $displayName, $passwordHash])) {
                $success = '註冊成功！請點選下方連結前往登入。';
            } else {
                $error = '註冊失敗，資料庫寫入異常。';
            }
        }
    }
}

// 關鍵：在表單前面引入導覽列
include __DIR__ . '/includes/header.php';
?>

<div style="max-width: 400px; margin: 40px auto; padding: 30px; background: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
    <h2 style="margin-bottom: 8px; font-size: 24px; font-weight: 600;">學生註冊</h2>
    <p style="color: #666; font-size: 14px; margin-bottom: 24px;">請填寫以下資訊以建立帳號</p>

    <?php if ($error): ?>
        <div class="alert alert-danger" style="color: red; background: #fff5f5; padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; border: 1px solid #ffe3e3;">
            ⚠️ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success" style="color: green; background: #f0fdf4; padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 14px; border: 1px solid #bbf7d0;">
            🎉 <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group" style="margin-bottom: 20px;">
            <label class="form-label" style="display: block; margin-bottom: 8px; font-weight: 500;">帳號（學號） <span style="color:red;">*</span></label>
            <input type="text" name="nycu_id" class="form-control" placeholder="請輸入學號" style="width: 100%;" required
                   maxlength="9" inputmode="numeric"
                   value="<?= htmlspecialchars($_POST['nycu_id'] ?? '') ?>">
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label class="form-label" style="display: block; margin-bottom: 8px; font-weight: 500;">姓名 <span style="color:red;">*</span></label>
            <input type="text" name="display_name" class="form-control" placeholder="請輸入真實姓名" style="width: 100%;" required
                   value="<?= htmlspecialchars($_POST['display_name'] ?? '') ?>">
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label class="form-label" style="display: block; margin-bottom: 8px; font-weight: 500;">密碼 <span style="color:red;">*</span></label>
            <input type="password" name="password" class="form-control" placeholder="請輸入密碼" style="width: 100%;" required>
        </div>

        <div class="form-group" style="margin-bottom: 35px;">
            <label class="form-label" style="display: block; margin-bottom: 8px; font-weight: 500;">確認密碼 <span style="color:red;">*</span></label>
            <input type="password" name="password_confirm" class="form-control" placeholder="請再次輸入密碼" style="width: 100%;" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="width: 100%; padding: 10px; font-size: 16px;">確認註冊</button>
    </form>
    
    <p style="margin-top: 24px; text-align: center; font-size: 14px; color: #666;">
        已有帳號？ <a href="login.php" style="color: #4f46e5; text-decoration: none; font-weight: 500;">點此登入</a>
    </p>
</div>

<?php 
// 關鍵：在結尾引入頁尾
include __DIR__ . '/includes/footer.php'; 
?>