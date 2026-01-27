<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$me = current_user();

// إحصائيات مبسّطة
$teacher_id = (int)($me['id'] ?? 0);
// Use PDO via global $pdo
global $pdo;
$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM courses WHERE teacher_id = :tid');
$stmt->execute([':tid' => $teacher_id]);
$courses_count = (int)$stmt->fetch()['c'];

$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM assignments a JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = :tid');
$stmt->execute([':tid' => $teacher_id]);
$assign_open = (int)$stmt->fetch()['c'];

$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM submissions s JOIN assignments a ON a.id = s.assignment_id JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = :tid AND s.grade IS NULL');
$stmt->execute([':tid' => $teacher_id]);
$subs_new = (int)$stmt->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>لوحة تحكم المعلم</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
      body {
          font-family: "Cairo", sans-serif;
          background: #f4f6f9;
      }

      .dashboard-header {
          background: linear-gradient(45deg, #2d98da, #45aaf2);
          color: #fff;
          padding: 20px;
          border-radius: 15px;
          margin-bottom: 30px;
          box-shadow: 0 8px 20px rgba(0,0,0,0.15);
      }

      .dashboard-header h2 {
          font-size: 28px;
          font-weight: bold;
      }

      .card-custom {
          border-radius: 20px;
          border: none;
          background: #fff;
          box-shadow: 0 6px 15px rgba(0,0,0,0.1);
          transition: transform 0.3s;
      }

      .card-custom:hover {
          transform: translateY(-8px);
      }

      .card-custom h5 {
          font-weight: bold;
          color: #2d98da;
      }

      .card-custom .display-6 {
          font-size: 40px;
          font-weight: bold;
          color: #ff6b6b;
      }

      .btn-custom {
          border-radius: 12px;
          font-weight: bold;
          padding: 12px 20px;
          font-size: 16px;
      }

      .btn-primary {
          background: linear-gradient(45deg, #ff6b6b, #f7b733);
          border: none;
      }

      .btn-secondary {
          background: linear-gradient(45deg, #2d98da, #45aaf2);
          border: none;
      }

      .btn-outline-danger {
          border-radius: 8px;
          font-weight: bold;
      }
  </style>
</head>
<body>
<div class="container mt-4">

  <div class="dashboard-header d-flex justify-content-between align-items-center">
    <h2><i class="bi bi-mortarboard"></i> لوحة تحكم المعلم</h2>
    <div>
      <span class="me-3">👋 مرحباً، <?= htmlspecialchars($me['name']) ?></span>
      <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">🚪 خروج</a>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-md-4">
      <div class="card card-custom h-100 text-center p-3">
        <h5><i class="bi bi-journal-bookmark"></i> مقرراتي</h5>
        <div class="display-6"><?= $courses_count ?></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card card-custom h-100 text-center p-3">
        <h5><i class="bi bi-pencil-square"></i> الواجبات</h5>
        <div class="display-6"><?= $assign_open ?></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card card-custom h-100 text-center p-3">
        <h5><i class="bi bi-check2-circle"></i> تسليمات بانتظار التقييم</h5>
        <div class="display-6"><?= $subs_new ?></div>
      </div>
    </div>
  </div>

  <div class="mt-5 text-center">
    <a href="my_courses.php" class="btn btn-primary btn-custom me-2">
      <i class="bi bi-book"></i> مقرراتي
    </a>
    <a href="grades.php" class="btn btn-secondary btn-custom">
      <i class="bi bi-clipboard-check"></i> التقييمات
    </a>
  </div>
</div>
</body>
</html>
