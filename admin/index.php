<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('stats.view');

$stats = [
    'users' => 0,
    'listings' => 0,
    'pending' => 0,
    'published' => 0,
    'reports' => 0,
    'properties' => 0,
];

try {
    $pdo = db();
    $stats['users'] = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['listings'] = (int)$pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
    $stats['pending'] = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status='pending'")->fetchColumn();
    $stats['published'] = (int)$pdo->query("SELECT COUNT(*) FROM listings WHERE status='published'")->fetchColumn();
    $stats['reports'] = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn();
    $stats['properties'] = (int)$pdo->query('SELECT COUNT(*) FROM properties')->fetchColumn();
} catch (Throwable $e) {
}

$pageTitle = t('nav_admin');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('admin_stats')) ?></h1>
    <div class="stat-grid">
      <div class="stat-card"><div class="n"><?= $stats['users'] ?></div><div class="l"><?= e(t('admin_users')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['properties'] ?></div><div class="l"><?= e(t('admin_properties')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['pending'] ?></div><div class="l"><?= e(t('st_pending')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['published'] ?></div><div class="l"><?= e(t('st_published')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['reports'] ?></div><div class="l"><?= e(t('admin_reports')) ?></div></div>
      <div class="stat-card"><div class="n"><?= $stats['listings'] ?></div><div class="l"><?= e(t('admin_listings')) ?></div></div>
    </div>
    <p class="muted"><?= e(current_lang() === 'ar' ? 'راجع الإعلانات المعلّقة والبلاغات للحفاظ على جودة البيانات.' : 'Review pending listings and reports to keep data quality high.') ?></p>
    <a class="btn btn-primary" href="<?= e(url('/admin/listings.php?status=pending')) ?>"><?= e(t('st_pending')) ?></a>
    <div class="shortcuts">
        <?php $cards = [
                ['/admin/listings.php', '🏠', 'dash_my_listings', 'shortcut_my_listings'],
                    ['/dashboard/add-flow.php?goal=listing&return=admin_listings&reset=1', '➕', 'dash_add_listing', 'shortcut_add_listing'],
                        ['/dashboard/add-flow.php?goal=unit&return=admin_units&reset=1', '🏢', 'dash_units', 'shortcut_units'],
                            ['/admin/banners.php', '📢', 'dash_banners', 'shortcut_banners'],
                                ['/dashboard/favorites.php', '⭐', 'dash_favorites', 'shortcut_favorites'],
                                    ['/dashboard/profile.php', '👤', 'dash_profile', 'shortcut_profile'],
                                    ]; ?>
                                    <?php foreach ($cards as [$href, $ico, $label, $sub]): ?>
                                    <a class="shortcut-card" href="<?= e(url($href)) ?>"><span class="shortcut-ico"><?= $ico ?></span><span class="shortcut-t"><?= e(t($label)) ?></span><span class="shortcut-s"><?= e(t($sub)) ?></span></a>
                                    <?php endforeach; ?>
                                    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
