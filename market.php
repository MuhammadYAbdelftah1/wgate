<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$lang = current_lang();
$pageTitle = t('market_indicators');
$deal = ($_GET['deal'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
$stats = [];

try {
    $stats = area_market_stats(null, $deal);
} catch (Throwable $e) {
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">WGATE Data</div>
        <h1 class="display"><?= e(t('market_indicators')) ?></h1>
        <p class="muted"><?= e(t('market_indicators_sub')) ?></p>
      </div>
      <div class="chip-cloud">
        <a class="chip <?= $deal==='sale'?'active':'' ?>" href="<?= e(url('/market.php?deal=sale')) ?>"><?= e(t('sale')) ?></a>
        <a class="chip <?= $deal==='rent'?'active':'' ?>" href="<?= e(url('/market.php?deal=rent')) ?>"><?= e(t('rent')) ?></a>
      </div>
    </div>

    <?php if (!$stats): ?>
      <p class="muted reveal"><?= e(t('no_results')) ?></p>
    <?php else: ?>
      <div class="table-wrap reveal">
        <table>
          <thead>
            <tr>
              <th><?= e(t('location')) ?></th>
              <th><?= e(t('results')) ?></th>
              <th><?= e($lang==='ar'?'متوسط السعر':'Avg price') ?></th>
              <th><?= e($lang==='ar'?'الأدنى':'Min') ?></th>
              <th><?= e($lang==='ar'?'الأعلى':'Max') ?></th>
              <th><?= e($lang==='ar'?'ج.م / م²':'EGP / m²') ?></th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($stats as $s): ?>
            <tr>
              <td><?= e($lang==='en' ? $s['name_en'] : $s['name_ar']) ?></td>
              <td><?= (int)$s['listings_count'] ?></td>
              <td class="price" style="font-size:1rem"><?= e(format_price($s['avg_price'])) ?></td>
              <td><?= e(format_price($s['min_price'])) ?></td>
              <td><?= e(format_price($s['max_price'])) ?></td>
              <td><?= $s['avg_price_per_sqm'] ? e(format_price($s['avg_price_per_sqm'])) : '—' ?></td>
              <td><a href="<?= e(url('/listings.php?area=' . $s['id'] . '&deal=' . $deal)) ?>"><?= e(t('view_all')) ?></a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="muted" style="margin-top:16px"><?= e(t('market_disclaimer')) ?></p>
    <?php endif; ?>

    <div style="margin-top:28px">
      <a class="btn btn-accent" href="<?= e(url('/valuation.php')) ?>"><?= e(t('nav_valuation')) ?></a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
