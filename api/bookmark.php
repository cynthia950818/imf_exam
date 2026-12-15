<?php
// api/bookmark.php — 收藏 toggle API（JSON）
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'unauthenticated']); exit;
}

$body   = json_decode(file_get_contents('php://input'), true);
$examId = (int)($body['exam_id'] ?? 0);
$userId = currentUser()['id'];

if (!$examId) { echo json_encode(['error' => 'invalid']); exit; }

$pdo = db();

// 檢查是否已收藏
$stmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id=? AND exam_id=?');
$stmt->execute([$userId, $examId]);
$exists = $stmt->fetch();

if ($exists) {
    $pdo->prepare('DELETE FROM bookmarks WHERE user_id=? AND exam_id=?')
        ->execute([$userId, $examId]);
    echo json_encode(['bookmarked' => false]);
} else {
    $pdo->prepare('INSERT INTO bookmarks (user_id, exam_id) VALUES (?,?)')
        ->execute([$userId, $examId]);
    echo json_encode(['bookmarked' => true]);
}
