<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$me = current_user();
$student_id = (int)($me['id'] ?? 0);

$uploadDir = UPLOAD_PATH . '/lectures';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }

global $pdo;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
  verifyCsrf();
  $course_id = (int)($_POST['course_id'] ?? 0);
  $check = $pdo->prepare('SELECT id FROM enrollments WHERE student_id = :sid AND course_id = :cid');
  $check->execute([':sid' => $student_id, ':cid' => $course_id]);
  if (!$check->fetch()) {
    $stmt = $pdo->prepare('INSERT INTO enrollments (student_id, course_id, enrolled_at) VALUES (:sid, :cid, NOW())');
    $stmt->execute([':sid' => $student_id, ':cid' => $course_id]);
  }
  header('Location: ' . APP_URL . '/student/courses');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_assignment') {
  verifyCsrf();
  $assignment_id = (int)($_POST['assignment_id'] ?? 0);
  $chk = $pdo->prepare('SELECT a.id FROM assignments a JOIN enrollments e ON e.course_id = a.course_id WHERE a.id = :aid AND e.student_id = :sid');
  $chk->execute([':aid' => $assignment_id, ':sid' => $student_id]);
  if ($chk->fetch()) {
    $path = null;
    if (!empty($_FILES['file']['name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
      $maxSize = 5 * 1024 * 1024; // 5MB
      if ($_FILES['file']['size'] <= $maxSize) {
        $allowedExt = ['c', 'cpp', 'txt', 'pdf', 'sql', 'doc', 'docx', 'zip'];
        $origName = $_FILES['file']['name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if (in_array($ext, $allowedExt, true)) {
          $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
          $mime = $finfo ? finfo_file($finfo, $_FILES['file']['tmp_name']) : null;
          if ($finfo) { finfo_close($finfo); }

          $allowedMime = [
            'text/plain',
            'application/pdf',
            'application/zip',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
          ];

          if ($mime === null || in_array($mime, $allowedMime, true)) {
            $random = bin2hex(random_bytes(16));
            $newName = $random . '.' . $ext;
            $dest = $uploadDir . '/' . $newName;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
              $path = '/uploads/lectures/' . $newName;
            }
          }
        }
      }
    }
    $stmt = $pdo->prepare('INSERT INTO submissions (assignment_id, student_id, file_path, submitted_at) VALUES (:aid, :sid, :path, NOW())');
    $stmt->execute([':aid' => $assignment_id, ':sid' => $student_id, ':path' => $path]);
  }
  header('Location: ' . APP_URL . '/student/courses');
  exit;
}

$stmt = $pdo->prepare('SELECT c.* FROM courses c JOIN enrollments e ON e.course_id = c.id WHERE e.student_id = :sid ORDER BY c.id DESC');
$stmt->execute([':sid' => $student_id]);
$my_courses = $stmt->fetchAll();

$stmt = $pdo->query('SELECT c.id, c.title FROM courses c ORDER BY c.title');
$all_courses = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT a.*, c.title AS course_title FROM assignments a JOIN enrollments e ON e.course_id=a.course_id JOIN courses c ON c.id=a.course_id WHERE e.student_id = :sid ORDER BY a.due_date IS NULL, a.due_date');
$stmt->execute([':sid' => $student_id]);
$assignments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>📚 موادي</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { font-family: "Cairo", sans-serif; background: #f5f7fa; }
    .page-title {
      font-size: 28px; font-weight: bold; padding: 10px 20px;
      border-radius: 12px; background: linear-gradient(45deg, #45aaf2, #2d98da); color: #fff; display: inline-block;
    }
    .card { border-radius: 16px; overflow: hidden; box-shadow: 0 8px 20px rgba(0,0,0,0.1); transition: transform 0.2s, box-shadow 0.2s; }
    .card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.2); }
    .card-body h5 { font-weight: bold; color: #2d98da; }
    .btn { border-radius: 10px; font-weight: bold; transition: transform 0.2s; }
    .btn:hover { transform: scale(1.05); }
    .list-group-item { border-radius: 10px; margin-bottom: 5px; }
    .table thead th { background: #2d98da; color: #fff; }
    .form-control, .form-select { border-radius: 10px; }
  </style>
</head>
<body>
<div class="container mt-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="page-title">📚 موادي</h2>
    <div>
      <a href="<?= APP_URL ?>/student/dashboard" class="btn btn-outline-secondary btn-sm">🏠 الرئيسية</a>
      <form method="post" action="<?= APP_URL ?>/auth/logout" class="d-inline"><?= csrfField() ?><button type="submit" class="btn btn-outline-danger btn-sm">🚪 خروج</button></form>
    </div>
  </div>

  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-success text-white">➕ تسجيل في مقرر (اختياري)</div>
    <div class="card-body">
      <form method="post" class="row g-3">
<?= csrfField() ?>
        <input type="hidden" name="action" value="enroll">
        <div class="col-md-8">
          <label class="form-label">اختر مقررًا</label>
          <select name="course_id" class="form-select">
            <?php foreach($all_courses as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4 d-flex align-items-end">
          <button class="btn btn-success w-100">تسجيل</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-primary text-white">مقرراتي</div>
    <div class="card-body">
      <ul class="list-group">
        <?php foreach($my_courses as $c): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span><?= htmlspecialchars($c['title']) ?></span>
            <small class="text-muted">ID: <?= (int)$c['id'] ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header bg-secondary text-white">واجبات يجب تسليمها</div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
          <thead>
          <tr>
            <th>المقرر</th><th>الواجب</th><th>الاستحقاق</th><th>تسليم</th>
          </tr>
          </thead>
          <tbody>
          <?php foreach($assignments as $a): ?>
            <tr>
              <td><?= htmlspecialchars($a['course_title']) ?></td>
              <td><?= htmlspecialchars($a['title']) ?></td>
              <td><?= htmlspecialchars($a['due_date'] ?? '—') ?></td>
              <td>
                <form method="post" enctype="multipart/form-data" class="d-flex gap-2">
<?= csrfField() ?>
                  <input type="hidden" name="action" value="submit_assignment">
                  <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
                  <input type="file" name="file" class="form-control form-control-sm" required>
                  <button class="btn btn-sm btn-primary">رفع</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>
</body>
</html>
