<?php
// api/download.php — 安全讀取與下載本地 uploads 資料夾檔案
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';

$examId = (int)($_GET['id'] ?? 0);
if (!$examId) {
    header('HTTP/1.1 400 Bad Request');
    echo "無效的檔案 ID";
    exit;
}

$pdo = db();

// 1. 查出檔案名稱與類型
$stmt = $pdo->prepare('SELECT file_path, file_type FROM exams WHERE id = ?');
$stmt->execute([$examId]);
$exam = $stmt->fetch();

if (!$exam) {
    header('HTTP/1.1 404 Not Found');
    echo "找不到該筆考古題資料";
    exit;
}

// 2. 【關鍵】使用 config.php 定義的 UPLOAD_DIR 絕對路徑，把檔案路徑「寫死」在本地資料夾
// basename() 可以防止路徑穿越攻擊（例如檔案名稱被惡意寫成 ../../../etc/passwd）
$fileName = basename($exam['file_path']);
$filePath = UPLOAD_DIR . $fileName;

if (!file_exists($filePath)) {
    header('HTTP/1.1 404 Not Found');
    echo "伺服器本機資料夾中找不到該實體檔案";
    exit;
}

// 3. 增加瀏覽次數（功能一需求）
$pdo->prepare('UPDATE exams SET view_count = view_count + 1 WHERE id = ?')->execute([$examId]);

// 4. 動態偵測 MIME Type，確保網頁能直接顯示（桌面預覽）而不是強制下載
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filePath);

// 5. 設定 Header 並輸出檔案流
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));

// 如果是 PDF 或圖片，用 inline 可以讓網頁直接內嵌顯示（桌面預覽）；其餘強制下載
if (in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])) {
    header('Content-Disposition: inline; filename="' . $fileName . '"');
} else {
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
}

// 讀取檔案內容並清空快取輸出
readfile($filePath);
exit;