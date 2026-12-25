<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
$me = current_user();
$student_id = (int)($me['id'] ?? 0);
global $pdo;
$stmt = $pdo->prepare('SELECT a.title AS assignment_title, c.title AS course_title, s.grade, s.submitted_at
  FROM submissions s
  JOIN assignments a ON a.id = s.assignment_id
  JOIN courses c ON c.id = a.course_id
  WHERE s.student_id = :sid
  ORDER BY s.submitted_at DESC');
$stmt->execute([':sid' => $student_id]);
$grades = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>📝 درجاتي</title>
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
    .table thead th { background: #2d98da; color: #fff; }
  </style>
</head>
<body>
<div class="container mt-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="page-title">📝 الدرجات</h2>
    <div>
      <a href="<?= APP_URL ?>/student/dashboard" class="btn btn-outline-secondary btn-sm">🏠 الرئيسية</a>
      <form method="post" action="<?= APP_URL ?>/auth/logout" class="d-inline"><?= csrfField() ?><button type="submit" class="btn btn-outline-danger btn-sm">🚪 خروج</button></form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">سجل التقييمات</div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
          <thead>
            <tr>
              <th>المقرر</th><th>الواجب</th><th>التاريخ</th><th>الدرجة</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($grades as $g): ?>
              <tr>
                <td><?= htmlspecialchars($g['course_title']) ?></td>
                <td><?= htmlspecialchars($g['assignment_title']) ?></td>
                <td><?= htmlspecialchars($g['submitted_at']) ?></td>
                <td><?= $g['grade'] !== null ? htmlspecialchars($g['grade']) : '—' ?></td>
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
