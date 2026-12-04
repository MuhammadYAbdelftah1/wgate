<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = t('areas_title');
$lang = current_lang();
$official1 = $official2 = $market = $streets = [];

try {
    $pdo = db();
    $official1 = $pdo->query("SELECT * FROM areas WHERE district_id=1 AND kind='official' AND is_active=1 ORDER BY sort_order")->fetchAll();
    $official2 = $pdo->query("SELECT * FROM areas WHERE district_id=2 AND kind='official' AND is_active=1 ORDER BY sort_order")->fetchAll();
    $market = $pdo->query("SELECT * FROM areas WHERE kind='market' AND is_active=1 ORDER BY sort_order")->fetchAll();
    $streets = $pdo->query("SELECT * FROM areas WHERE kind IN ('street','landmark') AND is_active=1 ORDER BY sort_order")->fetchAll();
} catch (Throwable $e) {
}

require __DIR__ . '/includes/header.php';

$render = function (array $list) use ($lang) {
    echo '<div class="chip-cloud reveal">';
    foreach ($list as $a) {
        $name = $lang === 'en' ? $a['name_en'] : $a['name_ar'];
        echo '<a class="chip" href="' . e(url('/listings.php?area=' . $a['id'])) . '">' . e($name) . '</a>';
    }
    if (!$list) {
        echo '<span class="muted">' . e(t('no_results')) . '</span>';
    }
    echo '</div>';
};
?>

<section class="section">
  <div class="container">
  <?php render_banners('category_top'); ?>
    <div class="section-head reveal">
      <div>
        <div class="eyebrow"><?= e(t('nav_areas')) ?></div>
        <h1 class="display"><?= e(t('areas_title')) ?></h1>
        <p class="muted"><?= e(t('areas_sub')) ?></p>
      </div>
    </div>

    <div class="grid-2" style="margin-bottom:40px">
      <div>
        <h2 style="color:var(--forest)"><?= e($lang === 'ar' ? 'حي أول' : 'First District') ?></h2>
        <?php $render($official1); ?>
      </div>
      <div>
        <h2 style="color:var(--forest)"><?= e($lang === 'ar' ? 'حي ثان' : 'Second District') ?></h2>
        <?php $render($official2); ?>
      </div>
    </div>

    <h2 style="color:var(--forest)" class="reveal"><?= e($lang === 'ar' ? 'مناطق متداولة في السوق' : 'Market areas') ?></h2>
    <?php $render($market); ?>

    <h2 style="color:var(--forest);margin-top:40px" class="reveal"><?= e($lang === 'ar' ? 'شوارع ومعالم' : 'Streets & landmarks') ?></h2>
    <?php $render($streets); ?>

    <p class="muted reveal" style="margin-top:28px">
      <?= e($lang === 'ar'
        ? 'الملف خاص بمدينة الزقازيق فقط — وليس قرى المركز. بعض الأسماء سوقية وليست أحياء إدارية مستقلة.'
        : 'Scope is Zagazig city only — not Markaz villages. Some names are market names, not independent admin districts.') ?>
    </p>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
