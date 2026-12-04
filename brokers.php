<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = t('brokers_title');
$lang = current_lang();
$brokers = db()->query("SELECT u.*, (SELECT COUNT(*) FROM listings l WHERE l.publisher_user_id = u.id AND l.status = 'published') AS active_count, (SELECT COUNT(*) FROM broker_ratings r WHERE r.broker_user_id = u.id) AS rating_count, (SELECT AVG(rating) FROM broker_ratings r WHERE r.broker_user_id = u.id) AS rating_avg FROM users u WHERE u.role IN ('owner','marketer','office','developer') AND u.status = 'active' ORDER BY u.name")->fetchAll(PDO::FETCH_ASSOC);
require __DIR__ . '/includes/header.php';
?>
<section class="section">
  <div class="container">
    <h1><?= e(t('brokers_title')) ?></h1>
    <?php if ($brokers): ?>
    <div class="grid-3">
      <?php foreach ($brokers as $b): ?>
      <a class="property-card" href="<?= e(url('/publisher.php?id=' . (int)$b['id'])) ?>">
        <div class="body">
          <h3><?= e($b['name']) ?></h3>
          <?php if (!empty($b['company_name'])): ?><p><?= e($b['company_name']) ?></p><?php endif; ?>
          <div class="meta">
            <span><?= (int)$b['active_count'] ?> <?= e(t('broker_active_listings')) ?></span>
            <?php if ((int)$b['rating_count'] > 0): ?><span><?= e(number_format((float)$b['rating_avg'], 1)) ?> / 5 (<?= (int)$b['rating_count'] ?>)</span><?php endif; ?>
          </div>
          <div class="card-foot"><span><?= e(t('brokers_view')) ?></span></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p><?= e(t('brokers_none')) ?></p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
