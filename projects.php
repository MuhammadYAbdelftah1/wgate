<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = t('nav_projects');
$lang = current_lang();
$rows = [];

try {
    $pdo = db();
    $rows = $pdo->query("SELECT p.*, u.name AS developer_name FROM projects p JOIN users u ON u.id=p.developer_user_id WHERE p.status='published' ORDER BY p.created_at DESC")->fetchAll();
} catch (Throwable $e) {
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">WGATE</div>
        <h1 class="display"><?= e(t('nav_projects')) ?></h1>
        <p class="muted"><?= e($lang === 'ar' ? 'مشروعات المطوّرين داخل المنصة.' : 'Developer projects on the portal.') ?></p>
      </div>
    </div>

    <?php if (!$rows): ?>
      <p class="muted reveal"><?= e(t('no_results')) ?></p>
    <?php else: ?>
      <div class="grid-3">
        <?php foreach ($rows as $row): ?>
          <article class="property-card reveal">
            <div class="thumb">
              <?php if ($row['cover_image']): ?>
                <img src="<?= e(UPLOAD_URL . '/' . $row['cover_image']) ?>" alt="">
              <?php endif; ?>
            </div>
            <div class="body">
              <h3><?= e($lang === 'en' && $row['name_en'] ? $row['name_en'] : $row['name_ar']) ?></h3>
              <div class="meta"><?= e($lang === 'en' ? $row['city_en'] : $row['city_ar']) ?> · <?= e($row['developer_name']) ?></div>
              <p class="muted"><?= e(mb_strimwidth(strip_tags($lang === 'en' && $row['description_en'] ? $row['description_en'] : (string)$row['description_ar']), 0, 120, '…')) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
