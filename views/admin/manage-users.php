<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$error = null;
$editUser = null;
global $pdo;

// إنشاء مستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
  verifyCsrf();
  $email = trim($_POST['email'] ?? '');
  $name = trim($_POST['name'] ?? '');
  $password = trim($_POST['password'] ?? '');
  $role = trim($_POST['role'] ?? 'student');

  if ($email === '' || $name === '' || $password === '') {
    $error = 'Email, name and password are required.';
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
      $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, name, is_email_verified, created_at) VALUES (:email, :hash, :name, 1, NOW())');
      $stmt->execute([':email' => $email, ':hash' => $hash, ':name' => $name]);
      $uid = (int)$pdo->lastInsertId();
      // attach role
      $r = $pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
      $r->execute([':name' => $role]);
      if ($rr = $r->fetch()) {
        $pdo->prepare('INSERT INTO user_role (user_id, role_id) VALUES (:uid, :rid)')->execute([':uid' => $uid, ':rid' => $rr['id']]);
      }
      header('Location: ' . APP_URL . '/admin/manage-users');
      exit;
    } catch (Throwable $e) {
      $error = 'Error: ' . $e->getMessage();
    }
  }
}

// تحديث مستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
  verifyCsrf();
  $id = (int)($_POST['id'] ?? 0);
  $email = trim($_POST['email'] ?? '');
  $name = trim($_POST['name'] ?? '');
  $password = trim($_POST['password'] ?? '');
  $role = trim($_POST['role'] ?? 'student');

  // prevent demoting last admin
  if ($role !== 'admin') {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM user_role ur JOIN roles r ON r.id=ur.role_id WHERE r.name='admin'");
    $stmt->execute();
    $c = (int)$stmt->fetch()['c'];

    $r = $pdo->prepare('SELECT r.name FROM user_role ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id = :id LIMIT 1');
    $r->execute([':id' => $id]);
    $isAdminNow = ($r->fetchColumn() === 'admin');
    if ($isAdminNow && $c <= 1) {
      $error = "لا يمكن خفض رتبة آخر مدير.";
    }
  }

  if (!$error) {
    try {
      if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET email = :email, name = :name, password_hash = :hash, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':email' => $email, ':name' => $name, ':hash' => $hash, ':id' => $id]);
      } else {
        $stmt = $pdo->prepare('UPDATE users SET email = :email, name = :name, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':email' => $email, ':name' => $name, ':id' => $id]);
      }
      // update role mapping
      $r = $pdo->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
      $r->execute([':name' => $role]);
      if ($rr = $r->fetch()) {
        $pdo->prepare('DELETE FROM user_role WHERE user_id = :uid')->execute([':uid' => $id]);
        $pdo->prepare('INSERT INTO user_role (user_id, role_id) VALUES (:uid, :rid)')->execute([':uid' => $id, ':rid' => $rr['id']]);
      }
      header('Location: ' . APP_URL . '/admin/manage-users');
      exit;
    } catch (Throwable $e) {
      $error = 'خطأ: ' . $e->getMessage();
    }
  }
}

// حذف مستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
  verifyCsrf();
  $id = (int)($_POST['id'] ?? 0);
  try {
    // check if deleting last admin
    $r = $pdo->prepare('SELECT r.name FROM user_role ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id = :id LIMIT 1');
    $r->execute([':id' => $id]);
    $roleName = $r->fetchColumn();
    if ($roleName === 'admin') {
      $c = (int)$pdo->query("SELECT COUNT(*) AS c FROM user_role ur JOIN roles r ON r.id=ur.role_id WHERE r.name='admin'")->fetch()['c'];
      if ($c <= 1) {
        $error = "لا يمكن حذف آخر مدير.";
      }
    }
    if (!$error) {
      $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
      $stmt->execute([':id' => $id]);
      header('Location: ' . APP_URL . '/admin/manage-users');
      exit;
    }
  } catch (Throwable $e) {
    $error = 'خطأ: ' . $e->getMessage();
  }
}

// جلب المستخدمين
// fetch users with primary role
$stmt = $pdo->query('SELECT u.*, (SELECT r.name FROM user_role ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id LIMIT 1) AS role_name FROM users u ORDER BY u.id DESC');
$users_rows = $stmt->fetchAll();

// جلب مستخدم للتحرير إن وُجد
if (($_GET['action'] ?? '') === 'edit') {
  $eid = (int)($_GET['id'] ?? 0);
  $stmt = $pdo->prepare('SELECT u.*, (SELECT r.name FROM user_role ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id = u.id LIMIT 1) AS role_name FROM users u WHERE u.id = :id LIMIT 1');
  $stmt->execute([':id' => $eid]);
  $editUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>👥 إدارة المستخدمين</title>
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
    .btn { border-radius: 10px; font-weight: bold; }
  </style>
</head>
<body>
<div class="container mt-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="page-title">👥 إدارة المستخدمين</h2>
    <div>
      <a href="<?= APP_URL ?>/admin/dashboard" class="btn btn-outline-secondary btn-sm">🏠 الرئيسية</a>
      <form method="post" action="<?= APP_URL ?>/auth/logout" class="d-inline"><?= csrfField() ?><button type="submit" class="btn btn-outline-danger btn-sm">🚪 خروج</button></form>
    </div>
  </div>

  <?php if (isset($error) && $error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-success text-white">➕ إضافة مستخدم جديد</div>
    <div class="card-body">
      <form method="post" class="row g-3">
<?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <div class="col-md-3">
          <label class="form-label">البريد الإلكتروني</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">الاسم</label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">كلمة المرور</label>
          <input type="text" name="password" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">الدور</label>
          <select name="role" class="form-select" required>
            <option value="admin">مدير</option>
            <option value="teacher">معلم</option>
            <option value="student" selected>طالب</option>
          </select>
        </div>
        <div class="col-12">
          <button class="btn btn-success mt-3">حفظ</button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($editUser): ?>
  <div class="card mb-4 shadow-sm">
    <div class="card-header bg-warning text-white">✏️ تعديل مستخدم</div>
    <div class="card-body">
      <form method="post" class="row g-3">
<?= csrfField() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
        <div class="col-md-3">
          <label class="form-label">الاسم</label>
          <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($editUser['name']) ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">كلمة المرور</label>
          <input type="text" name="password" class="form-control" value="<?= htmlspecialchars($editUser['password']) ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">البريد الإلكتروني</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editUser['email'] ?? '') ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">الدور</label>
          <select name="role" class="form-select" required>
            <option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>مدير</option>
            <option value="teacher" <?= ($editUser['role'] ?? '') === 'teacher' ? 'selected' : '' ?>>معلم</option>
            <option value="student" <?= ($editUser['role'] ?? '') === 'student' ? 'selected' : '' ?>>طالب</option>
          </select>
        </div>
        <div class="col-12 d-flex gap-2 mt-3">
          <button class="btn btn-warning">تحديث</button>
          <a href="<?= APP_URL ?>/admin/manage-users" class="btn btn-secondary">إلغاء</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">قائمة المستخدمين</div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
          <thead>
            <tr>
              <th>ID</th><th>الاسم</th><th>الهاتف</th><th>الدور</th><th>عمليات</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($users_rows)): ?>
              <?php foreach ($users_rows as $row): ?>
                <tr>
                  <td><?= (int)$row['id'] ?></td>
                  <td><?= htmlspecialchars($row['name']) ?></td>
                  <td><?= htmlspecialchars($row['phone']) ?></td>
                  <td><?= htmlspecialchars($row['role_name'] ?? '') ?></td>
                  <td class="d-flex gap-1">
                    <a href="<?= APP_URL ?>/admin/manage-users?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning">تعديل</a>
                    <form method="post" action="<?= APP_URL ?>/admin/manage-users" class="d-inline" onsubmit="return confirm('حذف المستخدم؟')"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button type="submit" class="btn btn-sm btn-danger">حذف</button></form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="5" class="text-center">لا توجد مستخدمين لعرضهم.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>
</body>
</html>
