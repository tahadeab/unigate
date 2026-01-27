<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$me = current_user();
$teacher_id = (int)($me['id'] ?? 0);
global $pdo;

// إنشاء واجب جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_assignment') {
    $course_id = (int)($_POST['course_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $due_date = trim($_POST['due_date'] ?? null);

    // التأكد أن المقرر يخص هذا المعلم (PDO)
    $chk = $pdo->prepare('SELECT id FROM courses WHERE id = :cid AND teacher_id = :tid LIMIT 1');
    $chk->execute([':cid' => $course_id, ':tid' => $teacher_id]);
    if ($chk->fetch()) {
      $stmt = $pdo->prepare('INSERT INTO assignments (title, description, course_id, due_date, created_at) VALUES (:title, :desc, :cid, :due, NOW())');
      $stmt->execute([
        ':title' => $title,
        ':desc' => $description,
        ':cid' => $course_id,
        ':due' => $due_date ?: null,
      ]);
    }
    header('Location: my_courses.php');
    exit;
}

// جلب المقررات والواجبات باستخدام تجميع السلاسل لتجنب مشاكل التحليل
$stmt = $pdo->prepare('SELECT * FROM courses WHERE teacher_id = :tid ORDER BY id DESC');
$stmt->execute([':tid' => $teacher_id]);
$courses = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT a.*, c.title AS course_title FROM assignments a JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = :tid ORDER BY a.id DESC');
$stmt->execute([':tid' => $teacher_id]);
$assignments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>📚 مقرراتي</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-family: "Cairo", sans-serif;
      background: #f5f7fa;
      margin: 0;
      padding: 0;
    }

    .page-title {
      font-size: 28px;
      font-weight: bold;
      padding: 10px 20px;
      border-radius: 12px;
      background: linear-gradient(45deg, #45aaf2, #2d98da);
      color: #fff;
      display: inline-block;
    }

    .card {
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
      border: none;
    }

    .card-header {
      font-weight: bold;
      font-size: 18px;
    }

    .btn {
      border-radius: 10px;
      font-weight: bold;
      transition: transform 0.2s;
    }

    .btn:hover {
      transform: scale(1.05);
    }

    table {
      text-align: center;
      vertical-align: middle;
      background: #fff;
    }

    thead th {
      background: #2d98da;
      color: #fff;
      text-align: center;
      vertical-align: middle;
      font-weight: 700;
    }

    tbody td {
      vertical-align: middle;
      text-align: center;
    }

    .form-control, .form-select, .form-control-sm {
      border-radius: 10px;
    }

    .form-control:focus, .form-select:focus {
      box-shadow: 0 0 8px rgba(45,152,218,0.18);
      border-color: #2d98da;
    }

    .empty-state {
      text-align: center;
      padding: 30px;
      color: #666;
    }
  </style>
</head>
<body>
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">📚 مقرراتي</h2>
    <div>
      <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">🏠 الرئيسية</a>
      <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">🚪 خروج</a>
    </div>
  </div>

  <!-- إنشاء واجب جديد -->
  <div class="card mb-4">
    <div class="card-header bg-success text-white">➕ إنشاء واجب جديد</div>
    <div class="card-body">
      <form method="post">
        <input type="hidden" name="action" value="create_assignment">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">المقرر</label>
            <select name="course_id" class="form-select" required>
              <?php foreach ($courses as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">عنوان الواجب</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">تاريخ الاستحقاق</label>
            <input type="datetime-local" name="due_date" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label">الوصف</label>
            <textarea name="description" class="form-control" rows="2"></textarea>
          </div>
        </div>
        <button class="btn btn-success mt-3">💾 حفظ</button>
      </form>
    </div>
  </div>

  <!-- قائمة الواجبات -->
  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">📑 قائمة الواجبات</div>
    <div class="card-body">
      <div class="table-responsive">
        <?php if (!empty($assignments)): ?>
        <table class="table table-bordered table-hover align-middle">
          <thead>
          <tr>
            <th style="width:8%;">ID</th>
            <th>المقرر</th>
            <th>العنوان</th>
            <th>الاستحقاق</th>
            <th>أُنشئ</th>
          </tr>
          </thead>
          <tbody>
          <?php foreach ($assignments as $a): ?>
            <tr>
              <td><?= (int)$a['id'] ?></td>
              <td><?= htmlspecialchars($a['course_title']) ?></td>
              <td><?= htmlspecialchars($a['title']) ?></td>
              <td><?= htmlspecialchars($a['due_date']) ?></td>
              <td><?= htmlspecialchars($a['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
          <div class="empty-state">لا توجد واجبات حتى الآن.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
</body>
</html>
