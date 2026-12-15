<?php
// bookmarks.php — 我的收藏（功能三）
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_guard.php';
requireLogin();

$pdo  = db();
$user = currentUser();
$typeLabels = ['midterm'=>'期中考','final'=>'期末考','quiz'=>'小考','homework'=>'作業'];

$stmt = $pdo->prepare('
    SELECT e.*, c.name AS course_name,
           COALESCE(AVG(r.score),0) AS avg_rating,
           COUNT(DISTINCT r.id) AS rating_count,
           b.created_at AS bookmarked_at,
           my_r.score AS my_score
    FROM bookmarks b
    JOIN exams   e ON e.id = b.exam_id
    JOIN courses c ON c.id = e.course_id
    LEFT JOIN ratings r    ON r.exam_id = e.id
    LEFT JOIN ratings my_r ON my_r.exam_id = e.id AND my_r.user_id = ?
    WHERE b.user_id = ?
    GROUP BY e.id, b.created_at, my_r.score
    ORDER BY b.created_at DESC
');
$stmt->execute([$user['id'], $user['id']]);
$bookmarks = $stmt->fetchAll();

// --- 評分處理 ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rate'])) {
    $examId = (int)$_POST['exam_id'];
    $score  = (int)$_POST['score'];
    if ($score >= 1 && $score <= 5) {
        $pdo->prepare('INSERT INTO ratings (user_id, exam_id, score)
                       VALUES (?,?,?) ON DUPLICATE KEY UPDATE score=VALUES(score)')
            ->execute([$user['id'], $examId, $score]);
    }
    header('Location: ' . APP_URL . '/bookmarks.php?rated=1');
    exit;
}

include __DIR__ . '/includes/header.php';
?>

<style>
/* ===== 五星評分樣式 ===== */
.star-group {
  display: inline-flex;
  flex-direction: row-reverse; /* 讓 CSS ~ 選取器能反向高亮 */
  gap: 2px;
}
.star-group input[type="radio"] {
  display: none;
}
.star-group label {
  font-size: 22px;
  color: #ccc;
  cursor: pointer;
  transition: color 0.1s;
  line-height: 1;
  padding: 2px;
}
/* 已選中的星星及其之前（視覺上在右側）全部高亮 */
.star-group input[type="radio"]:checked ~ label,
.star-group label:hover,
.star-group label:hover ~ label {
  color: #f5a623;
}
</style>

<div class="page-header">
  <h1>我的收藏</h1>
  <p>共收藏 <?= count($bookmarks) ?> 筆考古題</p>
</div>

<?php if (isset($_GET['rated'])): ?>
<div class="alert alert-success">評分成功！</div>
<?php endif; ?>

<?php if (empty($bookmarks)): ?>
<div class="empty-state">
  <p>你還沒有收藏任何考古題</p>
  <a href="<?= APP_URL ?>/index.php" class="btn btn-primary">去瀏覽考古題</a>
</div>
<?php else: ?>

<?php foreach ($bookmarks as $e):
  $myScore = (int)($e['my_score'] ?? 0);
?>
<div class="exam-card" id="exam-<?= $e['id'] ?>">
  <div class="exam-card-icon <?= $e['file_type'] === 'pdf' ? 'pdf' : 'img' ?>">
    <?= $e['file_type'] === 'pdf' ? '📄' : '🖼' ?>
  </div>
  <div class="exam-card-body">
    <div class="exam-title">
      <?= htmlspecialchars($e['course_name']) ?>
      <span class="semester-label"><?= $e['academic_year'] ?> 學年 第<?= $e['semester'] ?> 學期</span>
    </div>
    <div class="exam-meta">
      <?php if ($e['professor']): ?>
      <span>👤 <?= htmlspecialchars($e['professor']) ?></span>
      <?php endif; ?>
      <?php if ($e['avg_rating'] > 0): ?>
      <span>⭐ <?= number_format($e['avg_rating'],1) ?> (<?= $e['rating_count'] ?> 人評分)</span>
      <?php endif; ?>
      <span class="muted">收藏於 <?= date('Y/m/d', strtotime($e['bookmarked_at'])) ?></span>
    </div>
    <div class="exam-tags">
      <span class="tag tag-<?= $e['exam_type'] ?>"><?= $typeLabels[$e['exam_type']] ?></span>
      <?php if ($e['has_solution']): ?>
      <span class="tag tag-solution">附解答</span>
      <?php endif; ?>
    </div>

    <!-- 五星評分區 -->
    <form method="post" class="rating-form" style="margin-top:10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
      <input type="hidden" name="rate" value="1">
      <input type="hidden" name="exam_id" value="<?= $e['id'] ?>">
      <span style="font-size:12px;color:var(--text-secondary)">
        <?= $myScore > 0 ? '你的評分：' : '幫這份題目評分：' ?>
      </span>
      <!-- row-reverse 排列：5 放最左輸入，CSS ~ 才能往左高亮 -->
      <div class="star-group" id="stars-<?= $e['id'] ?>">
        <?php for ($s = 5; $s >= 1; $s--): ?>
        <input type="radio" name="score" id="star-<?= $e['id'] ?>-<?= $s ?>" value="<?= $s ?>"
               <?= $myScore === $s ? 'checked' : '' ?>>
        <label for="star-<?= $e['id'] ?>-<?= $s ?>" title="<?= $s ?> 顆星">★</label>
        <?php endfor; ?>
      </div>
      <button type="submit" class="btn btn-sm">送出</button>
    </form>
  </div>
  <div class="exam-card-actions">
    <button class="btn-bookmark bookmarked"
            onclick="toggleBookmark(<?= $e['id'] ?>, this)">★</button>
    <a href="<?= APP_URL ?>/api/download.php?id=<?= $e['id'] ?>"
       class="btn btn-sm" target="_blank">下載</a>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<script>
function toggleBookmark(examId, btn) {
  fetch('<?= APP_URL ?>/api/bookmark.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({exam_id: examId})
  })
  .then(r => r.json())
  .then(() => {
    document.getElementById('exam-' + examId).remove();
  });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
