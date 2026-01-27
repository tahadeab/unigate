<?php
// Simple landing page for e-lecture platform

declare(strict_types=1);

$lang = $_GET['lang'] ?? ($_COOKIE['lang'] ?? 'ar');
if (!in_array($lang, ['ar', 'en'], true)) {
    $lang = 'ar';
}
setcookie('lang', $lang, time() + 60*60*24*30, '/');

function t(string $ar, string $en, string $lang): string {
    return $lang === 'ar' ? $ar : $en;
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo t('منصة المحاضرات الإلكترونية', 'E-Lecture Platform', $lang); ?></title>
  <link rel="stylesheet" href="landing.css">
</head>
<body>
<div class="page-root">
  <header class="topbar">
    <div class="logo">UniGate</div>
    <nav class="nav-actions">
      <button id="themeToggle" class="btn-ghost" type="button">🌓</button>
      <a href="?lang=ar" class="btn-link">AR</a>
      <a href="?lang=en" class="btn-link">EN</a>
      <a href="../auth/login.php" class="btn-primary"><?php echo t('تسجيل الدخول', 'Sign in', $lang); ?></a>
    </nav>
  </header>

  <main>
    <section class="hero">
      <div class="hero-text">
        <h1><?php echo t('منصتك الذكية للمحاضرات والمواد الجامعية', 'Your smart platform for university lectures', $lang); ?></h1>
        <p><?php echo t(
            'حمّل المحاضرات، تابع إشعارات المواد، واطّلع على تقارير التقدّم في مكان واحد.',
            'Upload lectures, receive smart notifications, and track reports in one place.',
            $lang
        ); ?></p>
        <div class="hero-actions">
          <a href="../auth/register.php" class="btn-primary">📚 <?php echo t('ابدأ كطالب', 'Start as student', $lang); ?></a>
          <a href="../auth/login.php" class="btn-secondary">🎓 <?php echo t('دخول كعضو هيئة تدريس', 'Professor login', $lang); ?></a>
        </div>
      </div>
      <div class="hero-illustration">
        <div class="card-hero">
          <span class="badge">PDF · DOCX · PPTX</span>
          <h2><?php echo t('رفع محاضرة في ثوانٍ', 'Upload a lecture in seconds', $lang); ?></h2>
          <p><?php echo t('اسحب الملف، حدّد المقرر والمستوى، وانتهيت.', 'Drop file, choose subject & level — done.', $lang); ?></p>
        </div>
      </div>
    </section>

    <section class="features">
      <h2><?php echo t('لماذا هذه المنصة؟', 'Why this platform?', $lang); ?></h2>
      <div class="features-grid">
        <article class="feature-card">
          <h3>⬆ <?php echo t('رفع المحاضرات بسهولة', 'Easy lecture uploads', $lang); ?></h3>
          <p><?php echo t(
              'يدعم ملفات PDF و Word و PowerPoint مع تنظيم حسب القسم والمستوى.',
              'Supports PDF, Word, and PowerPoint files organized by department and level.',
              $lang
          ); ?></p>
        </article>
        <article class="feature-card">
          <h3>🔔 <?php echo t('إشعارات ذكية', 'Smart notifications', $lang); ?></h3>
          <p><?php echo t(
              'يتلقّى الطلاب تنبيهات فورية عند نشر محاضرات جديدة في موادهم.',
              'Students receive instant alerts when new lectures are published.',
              $lang
          ); ?></p>
        </article>
        <article class="feature-card">
          <h3>📊 <?php echo t('تقارير ولوحة تحكم', 'Reports & dashboards', $lang); ?></h3>
          <p><?php echo t(
              'عرض نشاط المحاضرات والتحميلات والمواد الأكثر تفاعلاً في لوحة إدارة واحدة.',
              'See lecture activity, downloads, and most active subjects in a single admin dashboard.',
              $lang
          ); ?></p>
        </article>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="footer-inner">
      <span>© <?php echo date('Y'); ?> UniGate E-Lecture</span>
      <span class="sep">·</span>
      <a href="#" class="footer-link"><?php echo t('سياسة الخصوصية', 'Privacy Policy', $lang); ?></a>
      <span class="sep">·</span>
      <a href="#" class="footer-link"><?php echo t('الشروط والأحكام', 'Terms', $lang); ?></a>
    </div>
  </footer>
</div>

<script>
(function () {
  const body = document.body;
  const btn = document.getElementById('themeToggle');
  const saved = localStorage.getItem('landing-theme');
  if (saved === 'dark') {
    body.classList.add('dark');
  }
  if (btn) {
    btn.addEventListener('click', function () {
      body.classList.toggle('dark');
      localStorage.setItem('landing-theme', body.classList.contains('dark') ? 'dark' : 'light');
    });
  }
})();
</script>
</body>
</html>
