<?php
declare(strict_types=1);
$user = auth_user();
$lang = current_lang();
$dir = lang_dir();
$pageTitle = $pageTitle ?? t('site_name');
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> · WGATE</title>
  <meta name="description" content="<?= e(t('tagline')) ?>">
  <link rel="icon" href="<?= e(asset('img/logo.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
</head>
<body>
<?php render_banners('topbar'); ?>
<header class="site-header" id="siteHeader">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('/index.php')) ?>">
      <img src="<?= e(asset('img/logo.png')) ?>" alt="WGATE">
      <span class="brand-text">
        <strong><?= $lang === 'ar' ? 'بوابة الزقازيق' : 'WGATE' ?></strong>
        <span><?= $lang === 'ar' ? 'العقارية' : 'REAL ESTATE' ?></span>
      </span>
    </a>

    <nav class="nav" aria-label="Main">
      <a href="<?= e(url('/listings.php?deal=sale')) ?>"><?= e(t('nav_buy')) ?></a>
      <a href="<?= e(url('/listings.php?deal=rent')) ?>"><?= e(t('nav_rent')) ?></a>
      <a href="<?= e(url('/projects.php')) ?>"><?= e(t('nav_projects')) ?></a>
  <a href="<?= e(url('/brokers.php')) ?>"><?= e(t('nav_brokers')) ?></a>
      <a href="<?= e(url('/areas.php')) ?>"><?= e(t('nav_areas')) ?></a>
      <a href="<?= e(url('/market.php')) ?>"><?= e(t('nav_market')) ?></a>
      <a href="<?= e(url('/valuation.php')) ?>"><?= e(t('nav_valuation')) ?></a>
      <a href="<?= e(url('/contact.php')) ?>"><?= e(t('nav_contact')) ?></a>
    </nav>

    <div class="nav-actions">
      <div class="lang-switch">
        <a class="<?= $lang === 'ar' ? 'active' : '' ?>" href="?lang=ar">ع</a>
        <a class="<?= $lang === 'en' ? 'active' : '' ?>" href="?lang=en">EN</a>
      </div>
      <?php if ($user): ?>
        <?php if ($user['role'] === 'admin'): ?>
          <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/index.php')) ?>"><?= e(t('nav_admin')) ?></a>
        <?php else: ?>
          <a class="btn btn-outline btn-sm" href="<?= e(url('/dashboard/index.php')) ?>"><?= e(t('nav_dashboard')) ?></a>
        <?php endif; ?>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/auth/logout.php')) ?>"><?= e(t('nav_logout')) ?></a>
      <?php else: ?>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/auth/login.php')) ?>"><?= e(t('nav_login')) ?></a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/auth/register.php')) ?>"><?= e(t('nav_register')) ?></a>
      <?php endif; ?>
    </div>

    <button class="menu-toggle" id="menuToggle" type="button" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>
<main>
<?php
$flash = get_flash();
if ($flash):
?>
  <div class="container" style="padding-top:16px">
    <div class="alert alert-<?= e($flash['type'] === 'error' ? 'error' : 'success') ?>">
      <?= e($flash['message']) ?>
    </div>
  </div>
<?php endif; ?>
