# 資財系考古題系統

## 系統架構

```
imsf_exam/
├── config.php            ← 全域設定（DB、CAS、路徑）
├── index.php             ← 功能一：考古題瀏覽與搜尋
├── upload.php            ← 功能二：上傳考古題
├── bookmarks.php         ← 功能三：收藏與評分
├── admin.php             ← 管理後台（審核題目）
├── database.sql          ← 建立資料庫的 SQL
├── api/
│   ├── bookmark.php      ← 收藏 toggle（AJAX）
│   └── download.php      ← 下載檔案 + 記錄瀏覽數
├── includes/
│   ├── db.php            ← PDO 連線
│   ├── auth_guard.php    ← requireLogin() / requireAdmin()
│   ├── header.php        ← 共用 navbar
│   └── footer.php        ← 共用 footer
├── assets/css/style.css  ← 樣式
└── uploads/              ← 上傳的考古題（自動建立）
```

## 安裝步驟（XAMPP）

### 1. 放置專案
將整個資料夾放到 `C:\xampp\htdocs\imsf_exam\`

### 2. 建立資料庫
1. 啟動 XAMPP，開啟 phpMyAdmin（http://localhost/phpmyadmin）
2. 新增資料庫 `imsf_exam`
3. 選擇該資料庫 → 點「匯入」→ 上傳 `database.sql`

### 3. 設定 config.php
```php
// 通常 XAMPP 預設不需修改 DB 設定
define('DB_USER', 'root');
define('DB_PASS', '');

// 修改為你的網站網址
define('APP_URL', 'http://localhost/imsf_exam');
```

### 4. 開啟 PHP allow_url_fopen（CAS 驗證需要）
找到 `C:\xampp\php\php.ini`，確認：
```
allow_url_fopen = On
```
重啟 Apache 後生效。

### 5. 開啟網站
http://localhost/imsf_exam/

---

## 三大核心功能

| 功能 | 說明 | 對應 SQL |
|------|------|---------|
| 考古題瀏覽與搜尋 | 多條件篩選（科目、學年、類型、關鍵字）| SELECT + JOIN + WHERE |
| 上傳與審核管理 | 上傳 PDF/圖片，管理員審核才公開 | INSERT + UPDATE |
| 收藏與評分 | 書籤系統 + 1-5 星評分 | INSERT ON DUPLICATE KEY |



## 資料庫 ER 關係

```
users ─┬─< exams >─── courses
       ├─< bookmarks >─┘
       └─< ratings >──┘
```

- `users` 1:N `exams`（一個人可上傳多份題目）
- `exams` N:M `users`（透過 bookmarks 和 ratings）
- `courses` 1:N `exams`

---

## 注意事項

- `uploads/` 目錄不要放到 git 公開儲存庫（含學生資料）
- 正式部署時建議把 `uploads/` 移到 web root 之外，搭配 `download.php` 控制存取
- CAS 在 localhost 開發時需要確保 SSL 憑證驗證正常，或聯絡學校 IT 確認測試環境
