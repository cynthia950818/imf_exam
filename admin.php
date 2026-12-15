<?php
// admin.php — 管理後台（審核 + 科目與檔案巢狀聯動最終極簡版）
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_guard.php';
requireAdmin(); // 權限驗證

$pdo = db();
$courseError   = '';
$courseSuccess = '';

// ---- 審核動作 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['exam_id'])) {
    $examId = (int)$_POST['exam_id'];
    $action = $_POST['action'];
    if (in_array($action, ['approved', 'rejected'])) {
        $pdo->prepare('UPDATE exams SET status = ? WHERE id = ?')->execute([$action, $examId]);
    }
    header('Location: ' . APP_URL . '/admin.php');
    exit;
}

// ---- 管理員編輯「某份考古題內容」 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_exam_content'])) {
    $examId   = (int)$_POST['exam_id'];
    $courseId = (int)$_POST['course_id'];
    $year     = (int)$_POST['academic_year'];
    $semester = (int)$_POST['semester'];
    $type     = trim($_POST['exam_type'] ?? 'midterm');
    $prof     = trim($_POST['professor'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $hasSol   = isset($_POST['has_solution']) ? 1 : 0;

    try {
        $pdo->prepare('
            UPDATE exams 
            SET course_id = ?, academic_year = ?, semester = ?, exam_type = ?, professor = ?, description = ?, has_solution = ?
            WHERE id = ?
        ')->execute([$courseId, $year, $semester, $type, $prof, $desc, $hasSol, $examId]);

        // 儲存成功後，帶回原本正在檢視的科目頁面，框框自動收起
        header('Location: ' . APP_URL . '/admin.php?view_course_exams=' . $courseId . '&success_msg=' . urlencode("考古題內容已成功更新！"));
        exit;
    } catch (PDOException $ex) {
        $courseError = '考古題更新失敗：' . $ex->getMessage();
    }
}

// ---- 新增科目 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $name     = trim($_POST['name']     ?? '');
    $category = trim($_POST['category'] ?? '通識');
    if (!$name) {
        $courseError = '科目名稱不能為空';
    } else {
        try {
            $pdo->prepare('INSERT INTO courses (name, category) VALUES (?,?)')
                ->execute([$name, $category]);
            $courseSuccess = "科目「{$name}」已新增！";
        } catch (PDOException $ex) {
            $courseError = '新增失敗：' . $ex->getMessage();
        }
    }
}

// ---- 編輯科目名稱/分類 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_course'])) {
    $cid      = (int)$_POST['course_id'];
    $name     = trim($_POST['name']     ?? '');
    $category = trim($_POST['category'] ?? '通識');
    if (!$name) {
        $courseError = '科目名稱不能為空';
    } else {
        try {
            $pdo->prepare('UPDATE courses SET name=?, category=? WHERE id=?')
                ->execute([$name, $category, $cid]);
            header('Location: ' . APP_URL . '/admin.php?success_msg=' . urlencode("科目「{$name}」已更新！"));
            exit; 
        } catch (PDOException $ex) {
            $courseError = '更新失敗：' . $ex->getMessage();
        }
    }
}

// ---- 刪除科目 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course'])) {
    $cid   = (int)$_POST['course_id'];
    $count = $pdo->prepare('SELECT COUNT(*) FROM exams WHERE course_id = ?');
    $count->execute([$cid]);
    if ($count->fetchColumn() > 0) {
        $courseError = '此科目仍有考古題，無法刪除';
    } else {
        $pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$cid]);
        $courseSuccess = '科目已刪除';
    }
}

// ---- 刪除/下架考古題 ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_exam'])) {
    $examId   = (int)$_POST['exam_id'];
    $courseId = (int)$_POST['current_course_id'];
    $pdo->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
    header('Location: ' . APP_URL . '/admin.php?view_course_exams=' . $courseId . '&success_msg=' . urlencode("考古題已成功下架刪除！"));
    exit;
}

// ---- 資料查詢 ----
$pending = $pdo->query('
    SELECT e.*, c.name AS course_name, u.nycu_id AS uploader
    FROM exams e
    JOIN courses c ON c.id = e.course_id
    JOIN users   u ON u.id = e.uploader_id
    WHERE e.status = "pending"
    ORDER BY e.created_at ASC
')->fetchAll();

$stats = $pdo->query('SELECT status, COUNT(*) AS cnt FROM exams GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

// 撈取科目與其各自擁有的考古題數量
$courses = $pdo->query('
    SELECT c.*, (SELECT COUNT(*) FROM exams e WHERE e.course_id = c.id AND e.status="approved") AS exam_count
    FROM courses c 
    ORDER BY FIELD(c.category, "大一必修", "大二必修", "大三必修", "大四必修", "通識"), c.name
')->fetchAll();

$typeLabels  = ['midterm'=>'期中考','final'=>'期末考','quiz'=>'小考','homework'=>'作業'];
$categoryOptions = ['大一必修', '大二必修', '大三必修', '大四必修', '通識'];

// 1. 正在編輯的科目名稱 (id)
$editId = (int)($_GET['edit'] ?? 0);
$editCourse = null;
if ($editId) {
    foreach ($courses as $c) {
        if ($c['id'] === $editId) { $editCourse = $c; break; }
    }
}

// 2. 核心巢狀控制：管理員「指定要看哪一門學科」的現有檔案
$viewCourseId = (int)($_GET['view_course_exams'] ?? 0);
$currentViewCourseName = '';
$specificExams = [];
if ($viewCourseId) {
    foreach ($courses as $c) {
        if ($c['id'] === $viewCourseId) { $currentViewCourseName = $c['name']; break; }
    }
    // 只精準抓出該科目的已核准考古題
    $eStmt = $pdo->prepare('
        SELECT e.*, u.nycu_id AS uploader 
        FROM exams e 
        JOIN users u ON u.id = e.uploader_id 
        WHERE e.course_id = ? AND e.status = "approved"
        ORDER BY e.created_at DESC
    ');
    $eStmt->execute([$viewCourseId]);
    $specificExams = $eStmt->fetchAll();
}

// 3. 正在編輯的某個特定考古題檔案內容
$editExamId = (int)($_GET['edit_exam'] ?? 0);
$editExam = null;
if ($editExamId) {
    $eeStmt = $pdo->prepare('SELECT * FROM exams WHERE id = ?');
    $eeStmt->execute([$editExamId]);
    $editExam = $eeStmt->fetch();
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header"><h1>管理後台</h1></div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">待審核</div><div class="stat-value" style="color:#BA7517"><?= $stats['pending'] ?? 0 ?></div></div>
  <div class="stat-card"><div class="stat-label">已核准</div><div class="stat-value" style="color:#3B6D11"><?= $stats['approved'] ?? 0 ?></div></div>
  <div class="stat-card"><div class="stat-label">已拒絕</div><div class="stat-value" style="color:#993C1D"><?= $stats['rejected'] ?? 0 ?></div></div>
</div>

<?php if ($courseError): echo '<div class="alert alert-danger">⚠️ ' . htmlspecialchars($courseError) . '</div>'; endif; ?>
<?php 
$msg = $_GET['success_msg'] ?? $courseSuccess;
if ($msg): echo '<div class="alert alert-success">🎉 ' . htmlspecialchars($msg) . '</div>'; endif; 
?>

<h2 style="margin:28px 0 12px;font-size:16px;font-weight:600">待審核題目 (<?= count($pending) ?>)</h2>
<?php if (empty($pending)): ?><div class="empty-state"><p>🎉 目前沒有待審核的題目</p></div><?php endif; ?>
<?php foreach ($pending as $e): ?>
<div class="exam-card" style="align-items:flex-start; margin-bottom:12px;">
  <div class="exam-card-body">
    <div class="exam-title"><?= htmlspecialchars($e['course_name']) ?> — <?= $typeLabels[$e['exam_type']] ?? '考古題' ?> (<?= $e['academic_year'] ?> 學年 第<?= $e['semester'] ?> 學期)</div>
    <div class="exam-meta"><span>上傳者：<?= htmlspecialchars($e['uploader']) ?></span><?php if ($e['professor']): ?><span>教授：<?= htmlspecialchars($e['professor']) ?></span><?php endif; ?><span><?= date('Y/m/d H:i', strtotime($e['created_at'])) ?></span></div>
    <div style="margin-top:10px;display:flex;gap:8px">
      <a href="<?= APP_URL ?>/uploads/<?= htmlspecialchars($e['file_path']) ?>" target="_blank" class="btn btn-sm">預覽</a>
      <form method="post" style="display:inline"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><input type="hidden" name="action" value="approved"><button class="btn btn-sm btn-success">✅ 核准</button></form>
      <form method="post" style="display:inline"><input type="hidden" name="exam_id" value="<?= $e['id'] ?>"><input type="hidden" name="action" value="rejected"><button class="btn btn-sm btn-danger">❌ 拒絕</button></form>
    </div>
  </div>
</div>
<?php endforeach; ?>


<?php if ($editExam): ?>
<div class="form-card" id="edit-exam-panel" style="margin:24px 0; border:2px solid var(--purple-border); background: #fdfbff;">
  <h3 style="font-size:14px; font-weight:600; margin-bottom:16px; color:var(--purple-dark);">✏️ 正在編輯考古題詳細資訊</h3>
  <form method="post">
    <input type="hidden" name="update_exam_content" value="1">
    <input type="hidden" name="exam_id" value="<?= $editExam['id'] ?>">
    <input type="hidden" name="course_id" value="<?= $editExam['course_id'] ?>">
    
    <div class="form-row" style="display:flex; gap:12px; margin-bottom:12px;">
      <div class="form-group" style="flex:1;"><label class="form-label">任課教授</label><input type="text" name="professor" class="form-control" style="width:100%;" value="<?= htmlspecialchars($editExam['professor']) ?>"></div>
      <div class="form-group" style="flex:1;"><label class="form-label">學年度</label><input type="number" name="academic_year" class="form-control" style="width:100%;" required value="<?= $editExam['academic_year'] ?>"></div>
    </div>
    <div class="form-row" style="display:flex; gap:12px; margin-bottom:12px;">
      <div class="form-group" style="flex:1;"><label class="form-label">學期</label><select name="semester" class="form-control" style="width:100%;"><option value="1" <?= $editExam['semester'] == 1 ? 'selected':'' ?>>第一學期</option><option value="2" <?= $editExam['semester'] == 2 ? 'selected':'' ?>>第二學期</option></select></div>
      <div class="form-group" style="flex:1;"><label class="form-label">考試類型</label><select name="exam_type" class="form-control" style="width:100%;"><?php foreach ($typeLabels as $val => $lbl): ?><option value="<?= $val ?>" <?= $editExam['exam_type'] === $val ? 'selected':'' ?>><?= $lbl ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-group" style="margin-bottom:12px;"><label class="form-label">備註描述（可輸入「第二次期中考」）</label><input type="text" name="description" class="form-control" style="width:100%;" placeholder="e.g. Midterm 2" value="<?= htmlspecialchars($editExam['description']) ?>"></div>
    <div class="form-group" style="margin-bottom:16px;"><label style="cursor:pointer;"><input type="checkbox" name="has_solution" value="1" <?= $editExam['has_solution'] ? 'checked':'' ?>> 附解答</label></div>
    <div style="display:flex; gap:8px;"><button type="submit" class="btn btn-primary">💾 儲存變更</button><a href="<?= APP_URL ?>/admin.php?view_course_exams=<?= $editExam['course_id'] ?>" class="btn" style="background:var(--surface); border:1px solid var(--border); text-decoration:none; padding:6px 12px; font-size:13px; border-radius:4px;">取消</a></div>
  </form>
</div>
<?php endif; ?>


<?php if ($viewCourseId): ?>
<div class="form-card" id="course-exams-box" style="margin:24px 0;">
  <h3 style="font-size:14px; font-weight:600; margin-bottom:16px;">📁 「<?= htmlspecialchars($currentViewCourseName) ?>」現有資料 (<?= count($specificExams) ?>)</h3>
  <?php if (empty($specificExams)): ?>
    <p style="font-size:13px; color:#666; margin:0;">該科目目前尚無資料。</p>
  <?php else: ?>
    <table style="width:100%; border-collapse:collapse; font-size:13px;">
      <thead>
        <tr style="border-bottom:2px solid var(--border);">
          <th style="padding:12px 8px; text-align:left;">學期/類型/教授</th>
          <th style="padding:12px 8px; text-align:left;">備註描述</th>
          <th style="padding:12px 8px; text-align:left; padding-left:15px;">管理操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($specificExams as $se): ?>
        <tr style="border-bottom:1px solid var(--border); <?= $se['id'] === $editExamId ? 'background:var(--purple-light);':'' ?>">
          <td style="padding:12px 8px;"><strong><?= $se['academic_year'] ?>-<?= $se['semester'] ?></strong> | <?= $typeLabels[$se['exam_type']] ?> | <span style="color:#4f46e5; font-weight:500;">👤 <?= htmlspecialchars($se['professor']?:'未指定') ?></span></td>
          <td style="padding:12px 8px; color:#555;"><?= htmlspecialchars($se['description'] ?: '—') ?></td>
          
          <td style="padding:12px 8px; padding-left:15px; text-align:left; white-space:nowrap;">
            <div style="display: inline-flex; gap: 8px; align-items: center;">
              <a href="<?= APP_URL ?>/admin.php?view_course_exams=<?= $viewCourseId ?>&edit_exam=<?= $se['id'] ?>#edit-exam-panel" class="btn btn-sm">
                ✏️ 編輯內容
              </a>
              <form method="post" style="display:inline-block; margin:0;" onsubmit="return confirm('確定永久刪除此檔案？')">
                <input type="hidden" name="delete_exam" value="1">
                <input type="hidden" name="exam_id" value="<?= $se['id'] ?>">
                <input type="hidden" name="current_course_id" value="<?= $viewCourseId ?>">
                <button type="submit" class="btn btn-sm btn-danger">下架</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <div style="margin-top:16px;"><a href="<?= APP_URL ?>/admin.php" style="font-size:13px; color:#4f46e5; text-decoration:none; font-weight:600;">關閉檔案列表 ✕</a></div>
</div>
<?php endif; ?>


<h2 style="margin:40px 0 12px;font-size:16px;font-weight:600">科目管理</h2>

<?php if ($editCourse): ?>
<div class="form-card" style="margin-bottom:24px;border:2px solid var(--purple-border)">
  <h3 style="font-size:14px;font-weight:600;margin-bottom:16px">✏️ 編輯科目：<?= htmlspecialchars($editCourse['name']) ?></h3>
  <form method="post">
    <input type="hidden" name="edit_course" value="1"><input type="hidden" name="course_id" value="<?= $editCourse['id'] ?>">
    <div class="form-row">
      <div class="form-group" style="flex: 1;"><label class="form-label">科目名稱 *</label><input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editCourse['name']) ?>"></div>
      <div class="form-group" style="flex: 1;"><label class="form-label">課程類別</label><select name="category" class="form-control"><?php foreach ($categoryOptions as $cat): ?><option value="<?= $cat ?>" <?= ($editCourse['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option><?php endforeach; ?></select></div>
    </div>
    <div style="display:flex;gap:8px;margin-top: 5px;"><button type="submit" class="btn btn-primary">💾 儲存變更</button><a href="<?= APP_URL ?>/admin.php" class="btn" style="background:var(--surface);border:1px solid var(--border)">取消</a></div>
  </form>
</div>
<?php endif; ?>

<div class="form-card" style="margin-bottom:24px">
  <h3 style="font-size:14px;font-weight:600;margin-bottom:16px">➕ 新增科目</h3>
  <form method="post">
    <input type="hidden" name="add_course" value="1">
    <div class="form-row">
      <div class="form-group" style="flex: 1;"><label class="form-label">科目名稱 *</label><input type="text" name="name" class="form-control" placeholder="e.g. 資料庫管理" required></div>
      <div class="form-group" style="flex: 1;"><label class="form-label">課程類別</label><select name="category" class="form-control"><?php foreach ($categoryOptions as $cat): ?><option value="<?= $cat ?>"><?= $cat ?></option><?php endforeach; ?></select></div>
    </div>
    <button type="submit" class="btn btn-primary" style="margin-top: 15px;">新增科目</button>
  </form>
</div>

<div class="form-card">
  <h3 style="font-size:14px;font-weight:600;margin-bottom:16px">現有科目列表 (<?= count($courses) ?>)</h3>
  <table style="width:100%;border-collapse:collapse;font-size:13px">
    <thead>
      <tr style="border-bottom:2px solid var(--border)">
        <th style="text-align:left;padding:12px 8px">科目名稱</th>
        <th style="text-align:left;padding:12px 8px">課程類別</th>
        <th style="text-align:center;padding:12px 8px">已核准檔案</th>
        <th style="text-align:left;padding:12px 8px;padding-left:15px;">管理操作</th>
      </tr>
    </thead>

    <tbody>
      <?php 
      // 定義每個類別專屬的文字顏色與背景色
      $catColors = [
          '大一必修' => ['color' => '#065f46', 'bg' => '#d1fae5'], 
          '大二必修' => ['color' => '#1e3a8a', 'bg' => '#dbeafe'], 
          '大三必修' => ['color' => '#9a3412', 'bg' => '#ffedd5'], 
          '大四必修' => ['color' => '#5b21b6', 'bg' => '#f3e8ff'], 
          '通識'     => ['color' => '#374151', 'bg' => '#f3f4f6']  
      ];
      
      foreach ($courses as $c): 
          $cat = $c['category'] ?? '通識';
          $colors = $catColors[$cat] ?? $catColors['通識'];
      ?>
      <tr style="border-bottom:1px solid var(--border); <?= $c['id'] === $editId || $c['id'] === $viewCourseId ? 'background:var(--purple-light)' : '' ?>">
        <td style="padding:12px 8px;font-weight:500"><?= htmlspecialchars($c['name']) ?></td>
        
        <td style="padding:12px 8px;">
          <span class="badge" style="color: <?= $colors['color'] ?>; background: <?= $colors['bg'] ?>; padding:4px 8px; border-radius:4px; font-size:12px; font-weight:500;">
            <?= htmlspecialchars($cat) ?>
          </span>
        </td>
        
        <td style="padding:12px 8px;text-align:center;font-weight:bold;"><?= $c['exam_count'] ?> 份</td>
        
        <td style="padding:12px 8px;padding-left:15px;text-align:left;white-space:nowrap">
          <div style="display: inline-flex; gap: 8px; align-items: center;">
            <a href="<?= APP_URL ?>/admin.php?view_course_exams=<?= $c['id'] ?>#course-exams-box" class="btn btn-sm">
              🔍 管理檔案
            </a>
            
            <a href="<?= APP_URL ?>/admin.php?edit=<?= $c['id'] ?>#edit" class="btn btn-sm">
              ✏️ 修改
            </a>
            
            <?php if (($c['exam_count'] ?? 0) == 0): ?>
            <form method="post" style="display:inline-block; margin:0;" onsubmit="return confirm('確定刪除「<?= htmlspecialchars($c['name']) ?>」？')">
              <input type="hidden" name="delete_course" value="1">
              <input type="hidden" name="course_id"     value="<?= $c['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">刪除</button>
            </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>

  </table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>