<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$me = current_user();
$student_id = (int)($me['id'] ?? 0);
global $pdo;

$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM enrollments WHERE student_id = :sid');
$stmt->execute([':sid' => $student_id]);
$courses_count = (int)$stmt->fetch()['c'];

$stmt = $pdo->prepare('SELECT COUNT(*) AS c
    FROM assignments a
    JOIN enrollments e ON e.course_id = a.course_id
    WHERE e.student_id = :sid
      AND (a.due_date IS NOT NULL AND a.due_date >= NOW())');
$stmt->execute([':sid' => $student_id]);
$due_soon = (int)$stmt->fetch()['c'];

$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM submissions s WHERE s.student_id = :sid AND s.grade IS NOT NULL');
$stmt->execute([':sid' => $student_id]);
$graded = (int)$stmt->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>🎒 لوحة تحكم الطالب</title>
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
      transition: transform 0.2s, box-shadow 0.2s;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 25px rgba(0,0,0,0.2);
    }

    .card-body h5 {
      font-weight: bold;
      color: #2d98da;
    }

    .display-6 {
      font-size: 2.5rem;
      font-weight: bold;
      color: #ff6b6b;
    }

    .btn {
      border-radius: 10px;
      font-weight: bold;
      transition: transform 0.2s;
    }

    .btn:hover {
      transform: scale(1.05);
    }
  </style>
</head>
<body>
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">🎒 لوحة تحكم الطالب</h2>
    <div>
      <span class="me-3">مرحباً، <?= htmlspecialchars($me['name']) ?></span>
      <form method="post" action="<?= APP_URL ?>/auth/logout" class="d-inline"><?= csrfField() ?><button type="submit" class="btn btn-outline-danger btn-sm">🚪 خروج</button></form>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-4">
      <div class="card shadow-sm h-100 text-center">
        <div class="card-body">
          <h5>موادي المسجّلة</h5>
          <div class="display-6"><?= $courses_count ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm h-100 text-center">
        <div class="card-body">
          <h5>واجبات قادمة</h5>
          <div class="display-6"><?= $due_soon ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm h-100 text-center">
        <div class="card-body">
          <h5>درجات مُعلنة</h5>
          <div class="display-6"><?= $graded ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-4 d-flex gap-2">
    <a href="<?= APP_URL ?>/student/courses" class="btn btn-primary flex-fill">📚 مقرراتي</a>
    <a href="<?= APP_URL ?>/student/grades" class="btn btn-secondary flex-fill">📝 الدرجات</a>
  </div>
</div>
</body>
</html>
