<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
global $pdo;

// جلب المعلمين لقائمة الاختيار (اعتمادًا على جدول user_role)
$teachersStmt = $pdo->prepare("SELECT u.id, u.name FROM users u JOIN user_role ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id WHERE r.name = 'teacher' ORDER BY u.name");
$teachersStmt->execute();
$teachers = $teachersStmt->fetchAll();

// إنشاء مادة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    verifyCsrf();
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $teacher_id = (int)($_POST['teacher_id'] ?? 0);

    try {
      $stmt = $pdo->prepare('INSERT INTO courses (title, description, teacher_id, created_at) VALUES (:title, :desc, :tid, NOW())');
      $stmt->execute([':title' => $title, ':desc' => $description, ':tid' => $teacher_id ?: null]);
      header('Location: ' . APP_URL . '/admin/manage-courses');
      exit;
    } catch (Throwable $e) {
      $error = 'خطأ: ' . $e->getMessage();
    }
}

// تحديث مادة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    verifyCsrf();
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $teacher_id = (int)($_POST['teacher_id'] ?? 0);

    try {
      $stmt = $pdo->prepare('UPDATE courses SET title = :title, description = :desc, teacher_id = :tid, updated_at = NOW() WHERE id = :id');
      $stmt->execute([':title' => $title, ':desc' => $description, ':tid' => $teacher_id ?: null, ':id' => $id]);
      header('Location: ' . APP_URL . '/admin/manage-courses');
      exit;
    } catch (Throwable $e) {
      $error = 'خطأ: ' . $e->getMessage();
    }
}

// حذف مادة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verifyCsrf();
    $id = (int)($_POST['id'] ?? 0);
    try {
      $stmt = $pdo->prepare('DELETE FROM courses WHERE id = :id');
      $stmt->execute([':id' => $id]);
      header('Location: ' . APP_URL . '/admin/manage-courses');
      exit;
    } catch (Throwable $e) {
      $error = 'خطأ: ' . $e->getMessage();
    }
}

// تحرير مادة
$editCourse = null;
if (($_GET['action'] ?? '') === 'edit') {
    $eid = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $eid]);
    $editCourse = $stmt->fetch();
}

// جلب كل المواد
$stmt = $pdo->query("SELECT c.*, u.name AS teacher_name
                         FROM courses c
                         LEFT JOIN users u ON u.id = c.teacher_id
                         ORDER BY c.id DESC");
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>📚 إدارة المواد</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* تصميم عام موحد */
    body {
      font-family: "Cairo", sans-serif;
      background: #f5f7fa;
      margin: 0;
      padding: 0;
    }

    .page-title {
      font-size: 28px;
      font-weight: 700;
      padding: 10px 20px;
      border-radius: 12px;
      background: linear-gradient(45deg, #45aaf2, #2d98da);
      color: #fff;
      display: inline-block;
    }

    .card {
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(0,0,0,0.08);
      border: none;
      transition: transform 0.18s, box-shadow 0.18s;
    }

    .card:hover {
      transform: translateY(-6px);
      box-shadow: 0 14px 30px rgba(0,0,0,0.12);
    }

    .card-header {
      font-weight: 700;
      font-size: 16px;
    }

    .btn {
      border-radius: 10px;
      font-weight: 700;
      transition: transform 0.15s;
    }

    .btn:hover { transform: translateY(-3px); }

    .btn-success {
      background: linear-gradient(45deg, #34c759, #2fa84f);
      border: none;
      color: #fff;
    }

    .btn-warning {
      background: linear-gradient(45deg, #ffb84d, #ff9b3a);
      border: none;
      color: #fff;
    }

    .btn-outline-secondary, .btn-outline-danger {
      font-weight: 700;
    }

    .form-control, .form-select {
      border-radius: 10px;
    }

    .table thead th {
      background: #2d98da;
      color: #fff;
      text-align: center;
      vertical-align: middle;
    }

    table tbody td {
      vertical-align: middle;
      text-align: center;
    }

    .empty-state {
      text-align: center;
      padding: 30px;
      color: #6c757d;
    }

    @media (min-width: 768px) {
      .page-title { font-size: 30px; }
    }
  </style>
</head>
<body>
<div class="container mt-4 mb-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="page-title">📚 إدارة المواد</h2>
    <div>
      <a href="<?= APP_URL ?>/admin/dashboard" class="btn btn-outline-secondary btn-sm">🏠 الرئيسية</a>
      <form method="post" action="<?= APP_URL ?>/auth/logout" class="d-inline"><?= csrfField() ?><button type="submit" class="btn btn-outline-danger btn-sm">🚪 خروج</button></form>
    </div>
  </div>

  <?php if (isset($error) && $error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- إضافة مادة -->
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-success text-white">➕ إضافة مادة جديدة</div>
    <div class="card-body">
      <form method="post" class="row g-3">
<?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <div class="col-md-4">
          <label class="form-label">العنوان</label>
          <input type="text" name="title" class="form-control" required>
        </div>
        <div class="col-md-5">
          <label class="form-label">الوصف</label>
          <input type="text" name="description" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label">المعلم</label>
          <select name="teacher_id" class="form-select">
            <option value="0">— غير محدد —</option>
            <?php foreach($teachers as $t): ?>
              <option value="<?= (int)$t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <button class="btn btn-success mt-2">💾 حفظ</button>
        </div>
      </form>
    </div>
  </div>

  <!-- تحرير مادة -->
  <?php if ($editCourse): ?>
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-warning text-white">✏️ تعديل مادة</div>
    <div class="card-body">
      <form method="post" class="row g-3">
<?= csrfField() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$editCourse['id'] ?>">
        <div class="col-md-4">
          <label class="form-label">العنوان</label>
          <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($editCourse['title']) ?>" required>
        </div>
        <div class="col-md-5">
          <label class="form-label">الوصف</label>
          <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($editCourse['description']) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">المعلم</label>
          <select name="teacher_id" class="form-select">
            <option value="0">— غير محدد —</option>
            <?php foreach($teachers as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= ((int)$editCourse['teacher_id'] === (int)$t['id']) ? 'selected' : ''; ?> >
                <?= htmlspecialchars($t['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <button class="btn btn-warning mt-2">🔄 تحديث</button>
          <a href="<?= APP_URL ?>/admin/manage-courses" class="btn btn-secondary mt-2">إلغاء</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- قائمة المواد -->
  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">قائمة المواد</div>
    <div class="card-body">
      <div class="table-responsive">
        <?php if (!empty($courses)): ?>
        <table class="table table-bordered table-striped table-hover align-middle">
          <thead>
            <tr>
              <th style="width:8%;">ID</th>
              <th>العنوان</th>
              <th>المعلم</th>
              <th>تاريخ الإنشاء</th>
              <th>عمليات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($courses as $c): ?>
              <tr>
                <td><?= (int)$c['id'] ?></td>
                <td><?= htmlspecialchars($c['title']) ?></td>
                <td><?= htmlspecialchars($c['teacher_name'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['created_at']) ?></td>
                <td class="d-flex gap-1 justify-content-center">
                  <a href="<?= APP_URL ?>/admin/manage-courses?action=edit&id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-warning">تعديل</a>
                  <form method="post" action="<?= APP_URL ?>/admin/manage-courses" class="d-inline" onsubmit="return confirm('حذف المادة؟')"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button type="submit" class="btn btn-sm btn-danger">حذف</button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
          <div class="empty-state">لا توجد مواد للعرض.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>
</body>
</html>
