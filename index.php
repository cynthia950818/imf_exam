<?php
// index.php — 考古題瀏覽主頁（功能一：搜尋與瀏覽 - 登入鎖定安全版）
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_guard.php';
requireLogin(); // 🎯 關鍵防線：只要沒登入，這行就會直接把人無情踢回登入畫面！

$pdo = db();

// --- 篩選參數（白名單驗證）---
$allowedTypes = ['', 'midterm', 'final', 'quiz', 'homework'];
$type      = in_array($_GET['type'] ?? '', $allowedTypes) ? ($_GET['type'] ?? '') : '';
$courseId  = (int)($_GET['course'] ?? 0);
$year      = (int)($_GET['year']   ?? 0);
$hasSol    = isset($_GET['solution']) ? 1 : null;
$q         = trim($_GET['q'] ?? '');

// --- 動態組 SQL ---
$where  = ['e.status = "approved"'];
$params = [];

if ($type)     { $where[] = 'e.exam_type = ?';      $params[] = $type; }
if ($courseId) { $where[] = 'e.course_id = ?';      $params[] = $courseId; }
if ($year)     { $where[] = 'e.academic_year = ?';  $params[] = $year; }
if ($hasSol)   { $where[] = 'e.has_solution = 1'; }
if ($q) { 
    $typeMap = ['期中考' => 'midterm', '期中' => 'midterm', '期末考' => 'final', '期末' => 'final', '小考' => 'quiz', '作業' => 'homework'];
    $searchType = $typeMap[$q] ?? $q;
    $where[] = '(c.name LIKE ? OR e.professor LIKE ? OR e.exam_type LIKE ? OR e.description LIKE ?)';
    $likeParam = "%$q%";
    $params[] = $likeParam; 
    $params[] = $likeParam; 
    $params[] = $searchType; 
    $params[] = $likeParam; 
}

$sql = 'SELECT e.*, c.name AS course_name,
               COALESCE(AVG(r.score),0) AS avg_rating,
               COUNT(DISTINCT r.id)     AS rating_count
        FROM exams e
        JOIN courses c  ON e.course_id  = c.id
        LEFT JOIN ratings r ON r.exam_id = e.id
        WHERE ' . implode(' AND ', $where) . '
        GROUP BY e.id
        ORDER BY e.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exams = $stmt->fetchAll();

// --- 書籤 id set（已登入才查）---
$bookmarkedIds = [];
if (isLoggedIn()) {
    $bStmt = $pdo->prepare('SELECT exam_id FROM bookmarks WHERE user_id = ?');
    $bStmt->execute([currentUser()['id']]);
    $bookmarkedIds = array_column($bStmt->fetchAll(), 'exam_id');
}

// --- 側邊欄資料 ---
$courses = $pdo->query('SELECT id, name, category FROM courses ORDER BY name')->fetchAll();
$years   = $pdo->query('SELECT DISTINCT academic_year FROM exams WHERE status="approved" ORDER BY academic_year DESC')->fetchAll(PDO::FETCH_COLUMN);

$typeLabels = ['midterm'=>'期中考','final'=>'期末考','quiz'=>'小考','homework'=>'作業'];

include __DIR__ . '/includes/header.php';
?>

<div class="layout-browse">

  <aside class="sidebar">
    <form method="get" id="filter-form">
      <div class="sidebar-section">
      <div class="sidebar-item <?= !$courseId ? 'active':'' ?>">
        <a href="?" style="font-weight: bold;">📚 全部科目</a>
      </div>
        
        <?php
        $groupedCourses = [];
        foreach ($courses as $c) {
            $groupedCourses[$c['category']][] = $c;
        }
        $categoryOrder = ['大一必修', '大二必修', '大三必修', '大四必修', '通識'];

        foreach ($categoryOrder as $cat):
            if (!isset($groupedCourses[$cat])) continue;
            
            $isCurrentCat = false;
            foreach ($groupedCourses[$cat] as $c) {
                if ($courseId == $c['id']) { $isCurrentCat = true; break; }
            }
        ?>
            <div class="sidebar-category-title" style="margin-top: 15px; color: #4f46e5; font-weight: bold; font-size: 13px; cursor: pointer; user-select: none;">
                🔹 <?= htmlspecialchars($cat) ?> 
                <span class="arrow" style="font-size: 10px; float: right; margin-right: 10px;"><?= $isCurrentCat ? '▼' : '▶' ?></span>
            </div>
            
            <div class="sidebar-sub-items" style="display: <?= $isCurrentCat ? 'block' : 'none' ?>; padding-left: 10px;">
              <?php foreach ($groupedCourses[$cat] as $c): ?>
              <div class="sidebar-item <?= $courseId == $c['id'] ? 'active':'' ?>">
                <a href="?course=<?= $c['id'] ?>">
                  <?= htmlspecialchars($c['name']) ?>
                </a>
              </div>
              <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
      </div>

      <div class="sidebar-section" style="margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px;">
        <div class="sidebar-label">學年度</div>
        <div class="sidebar-item <?= !$year ? 'active':'' ?>">
          <a href="?<?= http_build_query(array_merge($_GET,['year'=>''])) ?>">全部學年</a>
        </div>
        <?php foreach ($years as $y): ?>
        <div class="sidebar-item <?= $year==$y ? 'active':'' ?>">
          <a href="?<?= http_build_query(array_merge($_GET,['year'=>$y])) ?>"><?= $y ?>學年</a>
        </div>
        <?php endforeach; ?>
      </div>
    </form>
  </aside>

  <script>
  // 橫直箭頭（▶ 與 ▼）動態控制邏輯
  document.querySelectorAll('.sidebar-category-title').forEach(title => {
      title.addEventListener('click', () => {
          const subItems = title.nextElementSibling;
          const arrow = title.querySelector('.arrow');
          
          if (subItems.style.display === 'none') {
              subItems.style.display = 'block';
              arrow.textContent = '▼'; // 展開向下
          } else {
              subItems.style.display = 'none';
              arrow.textContent = '▶'; // 折疊向右
          }
      });
  });
  </script>

  <section class="exam-list">

    <form method="get" class="search-bar">
      <?php if($courseId): ?><input type="hidden" name="course" value="<?= $courseId ?>"> <?php endif; ?>
      <?php if($year):     ?><input type="hidden" name="year"   value="<?= $year ?>">     <?php endif; ?>
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="搜尋科目、教授…">
      <button type="submit" class="btn btn-primary">搜尋</button>
    </form>

    <div class="chips-row">
      <?php
      $typeOptions = ['' => '全部', 'midterm'=>'期中考', 'final'=>'期末考', 'quiz'=>'小考', 'homework'=>'作業'];
      foreach ($typeOptions as $val => $label):
        $active = ($type === $val) ? 'active' : '';
        $href = '?' . http_build_query(array_merge($_GET, ['type' => $val]));
      ?>
      <a href="<?= $href ?>" class="chip <?= $active ?>"><?= $label ?></a>
      <?php endforeach; ?>
      <?php
        $solHref = '?' . http_build_query(array_merge($_GET, $hasSol ? [] : ['solution'=>1]));
        $solClass = $hasSol ? 'active' : '';
      ?>
      <a href="<?= $solHref ?>" class="chip <?= $solClass ?>">附解答</a>
    </div>

    <p class="results-meta">找到 <?= count($exams) ?> 筆考古題</p>

    <?php if (empty($exams)): ?>
    <div class="empty-state">
      <p>找不到符合條件的考古題</p>
      <?php if (isLoggedIn()): ?>
      <a href="<?= APP_URL ?>/upload.php" class="btn btn-primary">上傳考古題</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php foreach ($exams as $e):
      $bookmarked = in_array($e['id'], $bookmarkedIds);
    ?>
    <div class="exam-card" id="exam-<?= $e['id'] ?>">
      <div class="exam-card-icon <?= $e['file_type'] === 'pdf' ? 'pdf' : 'img' ?>">
        <?= $e['file_type'] === 'pdf' ? '📄' : '🖼' ?>
      </div>
      <div class="exam-card-body">
      <div class="exam-title">
        <?= htmlspecialchars($e['course_name']) ?>
        <span class="semester-label">
          <?= $e['academic_year'] ?>學年 第<?= $e['semester'] ?>學期
          
          <?php 
            $englishYear = $e['academic_year'] + 1911;
            $englishTerm = ($e['semester'] == 1) ? 'fall' : 'spring';
            echo " ({$englishYear} {$englishTerm})";
          ?>
        </span>
      </div>
        <div class="exam-meta">
          <?php if ($e['professor']): ?>
          <span>👤 <?= htmlspecialchars($e['professor']) ?></span>
          <?php endif; ?>
          <span>👁 <?= number_format($e['view_count']) ?> 次</span>
          <?php if ($e['rating_count'] > 0): ?>
          <span>⭐ <?= number_format($e['avg_rating'],1) ?> (<?= $e['rating_count'] ?>)</span>
          <?php endif; ?>
        </div>
        <div class="exam-tags">
          <span class="tag tag-<?= $e['exam_type'] ?>"><?= $typeLabels[$e['exam_type']] ?></span>
          <?php if ($e['has_solution']): ?>
          <span class="tag tag-solution">附解答</span>
          <?php endif; ?>
        </div>
        <?php if (!empty($e['description'])): ?>
        <div class="exam-description" style="font-size: 12px; color: #666; margin-top: 8px; background: #f9fafb; padding: 4px 8px; border-radius: 4px; display: inline-block;">
          <?= htmlspecialchars($e['description']) ?>
        </div>
        <?php endif; ?>
      </div>
      <div class="exam-card-actions">
        <?php if (isLoggedIn()): ?>
        <button class="btn-bookmark <?= $bookmarked ? 'bookmarked':'' ?>"
                onclick="toggleBookmark(<?= $e['id'] ?>, this)"
                title="<?= $bookmarked ? '取消收藏':'收藏' ?>">
          <?= $bookmarked ? '★':'☆' ?>
        </button>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/api/download.php?id=<?= $e['id'] ?>"
           class="btn btn-sm" target="_blank">下載</a>
      </div>
    </div>
    <?php endforeach; ?>

  </section>
</div>

<script>
function toggleBookmark(examId, btn) {
  fetch('<?= APP_URL ?>/api/bookmark.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({exam_id: examId})
  })
  .then(r => r.json())
  .then(data => {
    if (data.bookmarked) {
      btn.textContent = '★'; btn.classList.add('bookmarked');
    } else {
      btn.textContent = '☆'; btn.classList.remove('bookmarked');
    }
  });
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>