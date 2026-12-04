<?php
declare(strict_types=1);
$user = auth_user();
$role = $user['role'] ?? 'seeker';
$canList = in_array($role, ['admin', 'owner', 'marketer', 'office', 'developer', 'seeker'], true);
?>
<aside class="panel-side">
  <div style="margin-bottom:18px;padding:0 8px">
    <strong><?= e($user['name']) ?></strong>
    <div class="muted" style="color:rgba(250,247,238,.65);font-size:.85rem"><?= e(t('role_' . ($role === 'admin' ? 'seeker' : $role), $role)) ?></div>
  </div>
  <a href="<?= e(url('/dashboard/index.php')) ?>"><?= e(t('dash_overview')) ?></a>
  <?php if ($canList): ?>
    <a href="<?= e(url('/dashboard/listings.php')) ?>"><?= e(t('dash_my_listings')) ?></a>
    <a href="<?= e(url('/dashboard/listing-form.php')) ?>"><?= e(t('dash_add_listing')) ?></a>
    <a href="<?= e(url('/dashboard/units.php')) ?>"><?= e(t('dash_units')) ?></a>
        <a href="<?= e(url('/dashboard/banners.php')) ?>"><?= e(t('dash_banners')) ?></a>"
  <?php endif; ?>
  <a href="<?= e(url('/dashboard/favorites.php')) ?>"><?= e(t('dash_favorites')) ?></a>
  <?php if ($role === 'developer'): ?>
    <a href="<?= e(url('/dashboard/projects.php')) ?>"><?= e(t('dash_projects')) ?></a>
  <?php endif; ?>
  <a href="<?= e(url('/dashboard/profile.php')) ?>"><?= e(t('dash_profile')) ?></a>
  <a href="<?= e(url('/index.php')) ?>">← <?= e(t('site_name')) ?></a>
</aside>
