<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$user = auth_user();
$lang = current_lang();
$isBroker = in_array($user['role'] ?? '', ['owner', 'marketer', 'office', 'developer'], true);
$socialFields = ['facebook_url', 'instagram_url', 'tiktok_url', 'linkedin_url', 'youtube_url', 'x_url'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $company = trim($_POST['company_name'] ?? '');
    $socialVals = [];
    $expVal = null;
    $socialErr = '';
    if ($isBroker) {
        foreach ($socialFields as $f) {
            $u = trim($_POST[$f] ?? '');
            if ($u === '') { $socialVals[$f] = null; continue; }
            if (!filter_var($u, FILTER_VALIDATE_URL) || (stripos($u, 'http://') !== 0 && stripos($u, 'https://') !== 0)) { $socialErr = 'invalid_url'; break; }
            $socialVals[$f] = $u;
        }
        if ($socialErr === '') {
            $exp = trim($_POST['experience_years'] ?? '');
            if ($exp !== '' && (!ctype_digit($exp) || (int)$exp < 0 || (int)$exp > 100)) $socialErr = 'invalid_experience';
            elseif ($exp !== '') $expVal = (int)$exp;
        }
    }
    if ($socialErr !== '') {
        flash('error', t($socialErr));
        redirect('/dashboard/profile.php');
    }
    db()->prepare('UPDATE users SET name=?, phone=?, company_name=? WHERE id=?')->execute([$name, $phone ?: null, $company ?: null, (int)$user['id']]);
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['phone'] = $phone;
    $_SESSION['user']['company_name'] = $company;
    if ($isBroker) {
        db()->prepare('UPDATE users SET facebook_url=?, instagram_url=?, tiktok_url=?, linkedin_url=?, youtube_url=?, x_url=?, experience_years=? WHERE id=?')->execute([$socialVals['facebook_url'], $socialVals['instagram_url'], $socialVals['tiktok_url'], $socialVals['linkedin_url'], $socialVals['youtube_url'], $socialVals['x_url'], $expVal, (int)$user['id']]);
        foreach ($socialFields as $f) $_SESSION['user'][$f] = $socialVals[$f];
        $_SESSION['user']['experience_years'] = $expVal;
    }
    if (!empty($_POST['password'])) {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([$hash, (int)$user['id']]);
    }
    flash('success', $lang === 'ar' ? 'تم حفظ الملف' : 'Profile saved');
    redirect('/dashboard/profile.php');
}
$pageTitle = t('dash_profile');
require __DIR__ . '/../includes/header.php';
?>
<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('dash_profile')) ?></h1>
    <?php if ($m = flash('error')): ?><div class="alert alert-error"><?= e($m) ?></div><?php endif; ?>
    <form method="post" class="auth-card" style="width:100%;max-width:520px">
      <div class="field"><label><?= e(t('name')) ?></label><input class="input" name="name" value="<?= e($user['name']) ?>" required></div>
      <div class="field"><label><?= e(t('email')) ?></label><input class="input" value="<?= e($user['email']) ?>" disabled></div>
      <div class="field"><label><?= e(t('phone')) ?></label><input class="input" name="phone" value="<?= e($user['phone'] ?? '') ?>"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'الشركة' : 'Company') ?></label><input class="input" name="company_name" value="<?= e($user['company_name'] ?? '') ?>"></div>
      <?php if ($isBroker): ?>
      <h2 style="margin:18px 0 8px"><?= e(t('profile_social')) ?></h2>
      <div class="field"><label>Facebook</label><input class="input" type="url" name="facebook_url" value="<?= e($user['facebook_url'] ?? '') ?>"></div>
      <div class="field"><label>Instagram</label><input class="input" type="url" name="instagram_url" value="<?= e($user['instagram_url'] ?? '') ?>"></div>
      <div class="field"><label>TikTok</label><input class="input" type="url" name="tiktok_url" value="<?= e($user['tiktok_url'] ?? '') ?>"></div>
      <div class="field"><label>LinkedIn</label><input class="input" type="url" name="linkedin_url" value="<?= e($user['linkedin_url'] ?? '') ?>"></div>
      <div class="field"><label>YouTube</label><input class="input" type="url" name="youtube_url" value="<?= e($user['youtube_url'] ?? '') ?>"></div>
      <div class="field"><label>X</label><input class="input" type="url" name="x_url" value="<?= e($user['x_url'] ?? '') ?>"></div>
      <div class="field"><label><?= e(t('profile_experience')) ?></label><input class="input" type="number" name="experience_years" min="0" max="100" step="1" value="<?= e((string)($user['experience_years'] ?? '')) ?>"></div>
      <?php endif; ?>
      <div class="field"><label><?= e($lang === 'ar' ? 'كلمة مرور جديدة (اختياري)' : 'New password (optional)') ?></label><input class="input" type="password" name="password"></div>
      <button class="btn btn-primary" type="submit"><?= e(t('save')) ?></button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
