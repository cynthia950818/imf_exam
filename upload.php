<?php
// upload.php — 上傳考古題
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth_guard.php';
requireLogin();  

$error = '';

// --- 處理上傳 POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db();
    
    // 接收原本的欄位
    $year        = intval($_POST['academic_year'] ?? 0);
    $semester    = intval($_POST['semester'] ?? 0);
    $examType    = $_POST['exam_type'] ?? '';
    $professor   = trim($_POST['professor'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $hasSolution = isset($_POST['has_solution']) ? 1 : 0;
    
    $courseId    = $_POST['course_id'] ?? '';
    $isCustom    = isset($_POST['is_custom_course']) && $_POST['is_custom_course'] === '1';
    $customName  = trim($_POST['custom_course_name'] ?? '');
    $category    = $_POST['category_select'] ?? '';

    if ($isCustom) {
        if (empty($customName) || empty($category)) {
            $error = '請填寫自訂科目名稱與課程類別！';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM courses WHERE name = ? AND category = ?');
            $stmt->execute([$customName, $category]);
            $existingCourse = $stmt->fetch();

            if ($existingCourse) {
                $courseId = $existingCourse['id'];
            } else {
                $stmt = $pdo->prepare('INSERT INTO courses (name, category) VALUES (?, ?)');
                $stmt->execute([$customName, $category]);
                $courseId = $pdo->lastInsertId();
            }
        }
    }

    // 考古題欄位防呆驗證
    $validTypes = ['midterm', 'final', 'quiz', 'homework'];
    if (empty($error)) {
        if (!$courseId || !$year || !in_array($semester, [1, 2]) || !in_array($examType, $validTypes) || empty($professor)) {
            $error = '請填寫所有必填欄位！';
        } elseif (!isset($_FILES['exam_file']) || $_FILES['exam_file']['error'] !== UPLOAD_ERR_OK) {
            $error = '請選擇要上傳的考古題檔案！';
        } else {
            // --- 處理實體檔案上傳 ---
            $file = $_FILES['exam_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            // 允許的檔案格式
            $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowedExts)) {
                $error = '不支援的檔案格式！只允許 PDF 或圖片。';
            } else {
                $newFilename = 'exam_' . uniqid('', true) . '.' . $ext;
                $uploadDir = __DIR__ . '/uploads/';
                
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newFilename)) {
                    $user = currentUser();
                    $userId = $user['id'] ?? 1;
                    
                    $stmt = $pdo->prepare('INSERT INTO exams 
                        (course_id, uploader_id, academic_year, semester, exam_type, professor, has_solution, file_path, description, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")');
                        
                    if ($stmt->execute([$courseId, $userId, $year, $semester, $examType, $professor, $hasSolution, $newFilename, $description])) {
                        header('Location: ' . APP_URL . '/upload.php?success=1');
                        exit;
                    } else {
                        $error = '資料庫紀錄失敗，請聯絡管理員。';
                    }
                } else {
                    $error = '檔案儲存失敗，請檢查資料夾權限。';
                }
            }
        }
    }
}

// 撈取現有科目
$courses = db()->query('SELECT id, name, category FROM courses ORDER BY name')->fetchAll();
$currentYear = (int)date('Y') - 1911;  

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <h1>上傳考古題</h1>
  <p>請確認內容正確，核准後將自動公開</p>
</div>

<?php if ($error):   echo '<div class="alert alert-danger">⚠️ '  . htmlspecialchars($error)   . '</div>'; endif; ?>
<?php if (isset($_GET['success']) && $_GET['success'] == 1): echo '<div class="alert alert-success">🎉 考古題上傳成功！🎉</div>'; endif; ?>

<div class="form-container" style="max-width: 600px; margin: 0 auto;">
  <form method="post" enctype="multipart/form-data">
    
    <div class="form-group" style="margin-bottom: 15px;">
      <label class="form-label">課程類別 <span class="required">*</span></label>
      <select id="category_select" name="category_select" class="form-control" required>
        <option value="">-- 請選擇類別 --</option>
        <option value="大一必修">大一必修</option>
        <option value="大二必修">大二必修</option>
        <option value="大三必修">大三必修</option>
        <option value="大四必修">大四必修</option>
        <option value="通識">通識</option>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 20px;" id="course_select_wrapper">
      <label class="form-label">科目名稱 <span class="required">*</span></label>
      <select id="course_select" name="course_id" class="form-control" required disabled>
        <option value="">-- 請先選擇上方類別 --</option>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 25px; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px dashed #cbd5e1;">
      <label class="form-label" style="font-size: 14px; color: #4f46e5; font-weight: bold; margin-bottom: 5px;">
        💡 找不到科目？在這裡輸入直接新增至上方選單：
      </label>
      <div style="display: flex; gap: 10px; margin-top: 8px;">
        <input type="text" id="custom_course_name" class="form-control" placeholder="例如：Python應用概論" style="flex: 1; margin-bottom: 0;">
        <button type="button" id="btn_add_course_instantly" class="btn" style="background: #4f46e5; color: white; padding: 0 15px; border-radius: 6px; border: none; cursor: pointer; white-space: nowrap; font-weight: 500;">
          確認新增
        </button>
      </div>
      
      <input type="hidden" id="is_custom_course" name="is_custom_course" value="0">
      <input type="hidden" id="real_custom_course_name" name="custom_course_name" value="">
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label">學年度 <span class="required">*</span></label>
        <select name="academic_year" class="form-control" required>
          <?php for ($y = $currentYear; $y >= $currentYear - 5; $y--): ?>
          <option value="<?= $y ?>"><?= $y ?> 學年</option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">學期 <span class="required">*</span></label>
        <select name="semester" class="form-control" required>
          <option value="1">第一學期</option>
          <option value="2">第二學期</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">考試類型 <span class="required">*</span></label>
      <div class="radio-group">
        <?php foreach (['midterm'=>'期中考','final'=>'期末考','quiz'=>'小考','homework'=>'作業'] as $v => $l): ?>
        <label class="radio-label">
          <input type="radio" name="exam_type" value="<?= $v ?>"
                 <?= (($_POST['exam_type']??'')===$v)?'checked':'' ?> required> <?= $l ?>
        </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">任課教授 <span class="required">*</span></label>
      <input type="text" name="professor" class="form-control" required
             placeholder="請輸入教授姓名"
             value="<?= htmlspecialchars($_POST['professor'] ?? '') ?>">
    </div>

    <div class="form-group">
      <label class="form-label" style="cursor: pointer; user-select: none;">
        <input type="checkbox" name="has_solution" value="1"
               <?= isset($_POST['has_solution']) ? 'checked' : '' ?>>
        這份題目附有解答
      </label>
    </div>

    <div class="form-group">
      <label class="form-label">備註說明</label>
      <textarea name="description" class="form-control" rows="3"
                placeholder="補充說明（如：第一次期中考）"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
      <label class="form-label">檔案 <span class="required">*</span></label>
      <div class="upload-zone" onclick="document.getElementById('file-input').click()" style="cursor: pointer;">
        <div id="upload-hint">
          📂 點擊選擇 PDF 或圖片<br>
          <small>最大 20MB</small>
        </div>
        <input type="file" id="file-input" name="exam_file"
               accept=".pdf,.jpg,.jpeg,.png,.webp"
               style="display:none" onchange="showFilename(this)" required>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block" style="width: 100%; margin-top: 20px;">提交審核</button>
  </form>
</div>

<script>
const courseData = <?php 
    $jsCourses = [];
    foreach ($courses as $c) {
        $jsCourses[] = ['id' => $c['id'], 'name' => $c['name'], 'category' => $c['category']];
    }
    echo json_encode($jsCourses, JSON_UNESCAPED_UNICODE);
?>;

const categorySelect        = document.getElementById('category_select');
const courseSelect          = document.getElementById('course_select');
const btnAddCourseInstantly = document.getElementById('btn_add_course_instantly');
const customCourseInput     = document.getElementById('custom_course_name');
const isCustomInput         = document.getElementById('is_custom_course');
const realCustomCourseName  = document.getElementById('real_custom_course_name');

categorySelect.addEventListener('change', function() {
    const selectedCat = this.value;
    courseSelect.innerHTML = '<option value="">-- 請選擇科目 --</option>';
    if (!selectedCat) { courseSelect.disabled = true; return; }

    const filtered = courseData.filter(c => c.category === selectedCat);
    filtered.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.name;
        courseSelect.appendChild(opt);
    });
    courseSelect.disabled = false; 
});

btnAddCourseInstantly.addEventListener('click', function() {
    const newCourseName = customCourseInput.value.trim();
    const selectedCat   = categorySelect.value;

    if (!selectedCat) {
        alert('請先在最上方選擇「課程類別」（如：通識），才能新增科目喔！');
        categorySelect.focus();
        return;
    }
    if (!newCourseName) {
        alert('請輸入想要新增的科目名稱！');
        customCourseInput.focus();
        return;
    }

    let isDuplicate = false;
    for (let i = 0; i < courseSelect.options.length; i++) {
        if (courseSelect.options[i].text === newCourseName) {
            isDuplicate = true;
            courseSelect.selectedIndex = i; 
            break;
        }
    }

    if (!isDuplicate) {
        const newOpt = document.createElement('option');
        newOpt.value = newCourseName; 
        newOpt.textContent = newCourseName;
        newOpt.selected = true; 
        
        courseSelect.appendChild(newOpt);
        courseSelect.disabled = false;
    }

    isCustomInput.value = '1';
    realCustomCourseName.value = newCourseName;

    alert(`成功將「${newCourseName}」加入【${selectedCat}】選單，並已自動為您選取！`);
    customCourseInput.value = '';
});

function showFilename(input) {
  if (input.files.length > 0) {
    document.getElementById('upload-hint').innerHTML =
      '<span style="color: #22c55e; font-weight: bold;">✅ 已選擇：' + input.files[0].name + '</span>';
  }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>