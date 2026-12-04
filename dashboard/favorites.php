<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$user = auth_user();
$lang = current_lang();
$rows = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    db()->prepare('DELETE FROM favorites WHERE user_id=? AND listing_id=?')->execute([(int)$user['id'], (int)$_POST['remove']]);
    flash('success', $lang === 'ar' ? 'تمت الإزالة' : 'Removed');
    redirect('/dashboard/favorites.php');
}

try {
    $stmt = db()->prepare("SELECT l.*, a.name_ar AS area_ar, a.name_en AS area_en
      FROM favorites f
      JOIN listings l ON l.id=f.listing_id
      JOIN properties p ON p.id=l.property_id
      LEFT JOIN areas a ON a.id=p.area_id
      WHERE f.user_id=? AND l.status='published'
      ORDER BY f.created_at DESC");
    $stmt->execute([(int)$user['id']]);
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
}

$pageTitle = t('dash_favorites');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('dash_favorites')) ?></h1>
    <?php if (!$rows): ?>
      <p class="muted"><?= e(t('no_results')) ?></p>
    <?php else: ?>
      <div class="grid-3">
        <?php foreach ($rows as $row): ?>
          <div class="property-card">
            <div class="body">
              <h3><a href="<?= e(url('/listing.php?id=' . $row['id'])) ?>"><?= e($lang === 'en' && $row['title_en'] ? $row['title_en'] : $row['title_ar']) ?></a></h3>
              <div class="meta"><?= e($lang === 'en' ? ($row['area_en'] ?: $row['area_ar']) : $row['area_ar']) ?></div>
              <div class="price"><?= e(format_price($row['price'])) ?></div>
              <form method="post"><button class="btn btn-outline btn-sm" name="remove" value="<?= (int)$row['id'] ?>" type="submit"><?= e($lang === 'ar' ? 'إزالة' : 'Remove') ?></button></form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
