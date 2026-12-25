<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$me = current_user();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>👨‍💻 لوحة تحكم المدير</title>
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

    .card-body h4 {
      font-weight: bold;
      color: #2d98da;
    }

    .card-body p {
      color: #555;
    }

    .btn {
      border-radius: 10px;
      font-weight: bold;
      transition: transform 0.2s;
    }

    .btn:hover {
      transform: scale(1.05);
    }

    a.text-decoration-none:hover {
      text-decoration: none;
    }
  </style>
</head>
<body>
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="page-title">👨‍💻 لوحة تحكم المدير</h2>
    <div>
      <span class="me-3">مرحباً، <?= htmlspecialchars($me['name']) ?> (<?= htmlspecialchars($_SESSION['role'] ?? '') ?>)</span>
      <form method="post" action="<?= APP_URL ?>/auth/logout" class="d-inline"><?= csrfField() ?><button type="submit" class="btn btn-outline-danger btn-sm">🚪 تسجيل الخروج</button></form>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-md-6">
      <a href="<?= APP_URL ?>/admin/manage-users" class="text-decoration-none">
        <div class="card shadow-sm h-100">
          <div class="card-body text-center">
            <h4>👥 إدارة المستخدمين</h4>
            <p class="mb-0">إضافة / تعديل / حذف + تعيين الأدوار</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-6">
      <a href="<?= APP_URL ?>/admin/manage-courses" class="text-decoration-none">
        <div class="card shadow-sm h-100">
          <div class="card-body text-center">
            <h4>📚 إدارة المواد</h4>
            <p class="mb-0">إضافة / تعديل / حذف وربطها بالمعلمين</p>
          </div>
        </div>
      </a>
    </div>
  </div>
  <div class="row g-3 mt-3">
    <div class="col-md-6">
      <a href="<?= APP_URL ?>/departments" class="text-decoration-none">
        <div class="card shadow-sm h-100">
          <div class="card-body text-center">
            <h4>🏛️ إدارة الأقسام</h4>
            <p class="mb-0">إضافة / تعديل / حذف منطقي للأقسام</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-6">
      <a href="<?= APP_URL ?>/subjects" class="text-decoration-none">
        <div class="card shadow-sm h-100">
          <div class="card-body text-center">
            <h4>📘 إدارة المواد (جديد)</h4>
            <p class="mb-0">ربط المواد بالأقسام والمستوى والمعلم (RBAC)</p>
          </div>
        </div>
      </a>
    </div>
  </div>
</div>
</body>
</html>
