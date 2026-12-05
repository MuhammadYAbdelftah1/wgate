<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
if (auth_user()['role'] === 'admin') {
    redirect('/admin/index.php');
}

$user = auth_user();
$lang = current_lang();
$stats = ['listings' => 0, 'published' => 0, 'favorites' => 0, 'pending' => 0];

try {
    $pdo = db();
    $uid = (int)$user['id'];
    $stats['listings'] = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE publisher_user_id={$uid}")->fetchColumn();
    $stats['published'] = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE publisher_user_id={$uid} AND status='published'")->fetchColumn();
    $stats['pending'] = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE publisher_user_id={$uid} AND status='pending'")->fetchColumn();
    $stats['favorites'] = (int)$pdo->query("SELECT COUNT(*) FROM favorites WHERE user_id={$uid}")->fetchColumn();
} catch (Throwable $e) {
}

$pageTitle = t('nav_dashboard');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('dash_overview')) ?></h1>
    <div class="stat-grid">
      <div class="stat-card"><div class="n"><?= $stats['listings'] ?></div><div class="l"><?= e(t('dash_my_listings')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['published'] ?></div><div class="l"><?= e(t('st_published')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['pending'] ?></div><div class="l"><?= e(t('st_pending')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['favorites'] ?></div><div class="l"><?= e(t('favorites')) ?></div></div>
    </div>
<div class="shortcuts">
    <?php if (is_publisher($user)): ?>
    <a class="shortcut-card" href="<?= e(url('/dashboard/listings.php')) ?>"><span class="shortcut-ico">🏠</span><span class="shortcut-t"><?= e(t('dash_my_listings')) ?></span><span class="shortcut-s"><?= e(t('shortcut_my_listings')) ?></span></a>
    <a class="shortcut-card" href="<?= e(url('/dashboard/add-flow.php?goal=listing&return=dash_listings&reset=1')) ?>"><span class="shortcut-ico">➕</span><span class="shortcut-t"><?= e(t('dash_add_listing')) ?></span><span class="shortcut-s"><?= e(t('shortcut_add_listing')) ?></span></a>
    <a class="shortcut-card" href="<?= e(url('/dashboard/add-flow.php?goal=unit&return=dash_units&reset=1')) ?>"><span class="shortcut-ico">🏢</span><span class="shortcut-t"><?= e(t('dash_units')) ?></span><span class="shortcut-s"><?= e(t('shortcut_units')) ?></span></a>
    <a class="shortcut-card" href="<?= e(url('/dashboard/banners.php')) ?>"><span class="shortcut-ico">📢</span><span class="shortcut-t"><?= e(t('dash_banners')) ?></span><span class="shortcut-s"><?= e(t('shortcut_banners')) ?></span></a>
    <?php endif; ?>
    <a class="shortcut-card" href="<?= e(url('/dashboard/favorites.php')) ?>"><span class="shortcut-ico">⭐</span><span class="shortcut-t"><?= e(t('dash_favorites')) ?></span><span class="shortcut-s"><?= e(t('shortcut_favorites')) ?></span></a>
    <a class="shortcut-card" href="<?= e(url('/dashboard/profile.php')) ?>"><span class="shortcut-ico">👤</span><span class="shortcut-t"><?= e(t('dash_profile')) ?></span><span class="shortcut-s"><?= e(t('shortcut_profile')) ?></span></a>
</div>
    <p class="muted"><?= e($lang === 'ar' ? 'مرحباً بك في لوحة التحكم. أضف إعلانك أو تابع مفضلتك.' : 'Welcome to your dashboard. Add a listing or manage favorites.') ?></p>
    
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
