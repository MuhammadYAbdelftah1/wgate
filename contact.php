<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = t('nav_contact');
$lang = current_lang();
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = true;
    flash('success', $lang === 'ar' ? 'تم استلام رسالتك — سنتواصل قريبًا.' : 'Message received — we will contact you soon.');
    redirect('/contact.php');
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:720px">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">WGATE</div>
        <h1 class="display"><?= e(t('nav_contact')) ?></h1>
        <p class="muted"><?= e($lang === 'ar' ? 'تواصل مع فريق بوابة الزقازيق العقارية.' : 'Contact the Zagazig Real Estate Portal team.') ?></p>
      </div>
    </div>
    <form class="auth-card reveal" method="post" style="width:100%;max-width:none">
      <div class="field">
        <label><?= e(t('name')) ?></label>
        <input class="input" name="name" required>
      </div>
      <div class="field">
        <label><?= e(t('email')) ?></label>
        <input class="input" type="email" name="email" required>
      </div>
      <div class="field">
        <label><?= e(t('phone')) ?></label>
        <input class="input" name="phone">
      </div>
      <div class="field">
        <label><?= e($lang === 'ar' ? 'الرسالة' : 'Message') ?></label>
        <textarea class="textarea" name="message" required></textarea>
      </div>
      <button class="btn btn-primary" type="submit"><?= e(t('submit')) ?></button>
    </form>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
