<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
$me = current_user();
$teacher_id = (int)($me['id'] ?? 0);
global $pdo;

// تحديث درجة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'grade') {
    $submission_id = (int)($_POST['submission_id'] ?? 0);
    $grade = $_POST['grade'] !== '' ? (float)$_POST['grade'] : null;

    // تأكد أن التسليم يخص واجبًا ضمن مقررات هذا المعلم
    $chk = $pdo->prepare('SELECT s.id
      FROM submissions s
      JOIN assignments a ON a.id = s.assignment_id
      JOIN courses c ON c.id = a.course_id
      WHERE s.id = :sid AND c.teacher_id = :tid LIMIT 1');
    $chk->execute([':sid' => $submission_id, ':tid' => $teacher_id]);
    if ($chk->fetch()) {
      $stmt = $pdo->prepare('UPDATE submissions SET grade = :grade WHERE id = :id');
      $stmt->execute([':grade' => $grade, ':id' => $submission_id]);
    }
    header('Location: grades.php');
    exit;
}

// جلب التسليمات (نستخدم konkatenation لتجنب تعارضات التوسع داخل سلسلة)
$stmt = $pdo->prepare('SELECT s.*, a.title AS assignment_title, u.name AS student_name
  FROM submissions s
  JOIN assignments a ON a.id = s.assignment_id
  JOIN courses c ON c.id = a.course_id
  JOIN users u ON u.id = s.student_id
  WHERE c.teacher_id = :tid
  ORDER BY s.submitted_at DESC');
$stmt->execute([':tid' => $teacher_id]);
$subs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>التقييمات</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <style>
    body {
      font-family: "Cairo", sans-serif;
      background: #f0f4f8;
      margin: 0;
      padding: 0;
    }

    .page-header {
      background: linear-gradient(45deg, #2d98da, #45aaf2);
      color: #fff;
      padding: 20px;
      border-radius: 15px;
      margin-bottom: 25px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.15);
    }

    .page-header h2 {
      margin: 0;
      font-size: 28px;
      font-weight: bold;
    }

    .card {
      border-radius: 15px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    }

    .card-header {
      border-radius: 15px 15px 0 0;
      font-weight: bold;
      font-size: 18px;
    }

    table {
      border-radius: 12px;
      overflow: hidden;
    }

    thead th {
      background: #2d98da !important;
      color: #fff !important;
      text-align: center;
    }

    tbody td {
      vertical-align: middle;
      text-align: center;
    }

    .btn-primary {
      background: linear-gradient(45deg, #45aaf2, #2d98da);
      border: none;
      font-weight: bold;
    }

    .btn-primary:hover {
      background: linear-gradient(45deg, #2d98da, #45aaf2);
      transform: scale(1.05);
    }

    .btn-outline-secondary, .btn-outline-danger {
      font-weight: bold;
    }

    .form-control-sm {
      border-radius: 8px;
      text-align: center;
    }
  </style>
</head>
<body>
<div class="container mt-4">
  <div class="page-header d-flex justify-content-between align-items-center">
    <h2>📝 التقييمات</h2>
    <div>
      <a href="dashboard.php" class="btn btn-outline-light btn-sm">🏠 الرئيسية</a>
      <a href="../auth/logout.php" class="btn btn-outline-danger btn-sm">🚪 خروج</a>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">تسليمات الطلاب</div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
          <thead>
          <tr>
            <th>الطالب</th>
            <th>الواجب</th>
            <th>الملف</th>
            <th>التاريخ</th>
            <th>الدرجة</th>
            <th>إجراء</th>
          </tr>
          </thead>
          <tbody>
          <?php foreach($subs as $s): ?>
            <tr>
              <td><?= htmlspecialchars($s['student_name']) ?></td>
              <td><?= htmlspecialchars($s['assignment_title']) ?></td>
              <td>
                <?php if ($s['file_path']): ?>
                  <a href="<?= htmlspecialchars($s['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">📂 عرض</a>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($s['submitted_at']) ?></td>
              <td><?= $s['grade'] !== null ? htmlspecialchars($s['grade']) : '—' ?></td>
              <td>
                <form method="post" class="d-flex gap-2 justify-content-center">
                  <input type="hidden" name="action" value="grade">
                  <input type="hidden" name="submission_id" value="<?= (int)$s['id'] ?>">
                  <input type="number" step="0.01" min="0" max="100" name="grade"
                         class="form-control form-control-sm"
                         placeholder="درجة"
                         value="<?= $s['grade'] !== null ? htmlspecialchars($s['grade']) : '' ?>">
                  <button class="btn btn-sm btn-primary">💾 حفظ</button>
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
