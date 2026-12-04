<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('listings.review');
$lang = 'ar';
if (isset($GLOBALS['lang']) && is_string($GLOBALS['lang'])) $lang = $GLOBALS['lang'];
elseif (isset($_SESSION['lang']) && is_string($_SESSION['lang'])) $lang = $_SESSION['lang'];
$conflicts = price_conflicts();
$count = count($conflicts);
$active = 'price-alerts';
$areaMap = [];
foreach (db()->query('SELECT id, name_ar, name_en FROM areas')->fetchAll(PDO::FETCH_ASSOC) as $a) { $areaMap[(int)$a['id']] = $a; }
$typeMap = [];
foreach (db()->query('SELECT id, name_ar, name_en FROM property_types')->fetchAll(PDO::FETCH_ASSOC) as $t) { $typeMap[(int)$t['id']] = $t; }
require __DIR__ . '/../includes/header.php';
?>
<div class="panel admin">
  <?php require __DIR__ . '/_nav.php'; ?>
  <section class="panel-main">
    <h1><?= e(t('admin_price_alerts')) ?></h1>
    <p class="muted"><?= e(t('price_alerts_intro')) ?></p>
    <?php if ($count === 0): ?>
      <p><?= e(t('price_alerts_none')) ?></p>
    <?php else: ?>
      <?php foreach ($conflicts as $c): ?>
        <?php
          $title = ($lang === 'en' && !empty($c['title_en'])) ? $c['title_en'] : $c['title_ar'];
          $a = $areaMap[(int)($c['area_id'] ?? 0)] ?? null;
          $areaLabel = $a ? (($lang === 'en' && !empty($a['name_en'])) ? $a['name_en'] : ($a['name_ar'] ?? '')) : '';
          $tp = $typeMap[(int)($c['property_type_id'] ?? 0)] ?? null;
          $typeLabel = $tp ? (($lang === 'en' && !empty($tp['name_en'])) ? $tp['name_en'] : ($tp['name_ar'] ?? '')) : '';
          $min = (float)$c['min_price'];
        ?>
        <div style="border:1px solid rgba(18,64,44,.25);border-radius:10px;padding:14px;margin-bottom:18px;background:#fff">
          <h2 style="margin:0 0 4px"><?= e($title) ?> <span class="muted">(<?= e($c['property_code']) ?>)</span></h2>
          <p class="muted" style="margin:0 0 8px"><?= e($areaLabel) ?><?= $typeLabel !== '' ? ' · ' . e($typeLabel) : '' ?> · <?= e(deal_label($c['deal_type'])) ?></p>
          <p style="margin:0 0 10px"><strong><?= e(t('price_alerts_range')) ?>:</strong> <?= e(format_price($c['min_price'])) ?> – <?= e(format_price($c['max_price'])) ?> · <strong><?= e(t('price_alerts_diff')) ?>:</strong> <?= e(format_price($c['diff'])) ?> (<?= number_format((float)$c['pct'], 1) ?>%)</p>
          <table class="table">
            <thead>
              <tr><th><?= e(t('price_alerts_code')) ?></th><th><?= e(t('price_alerts_publisher')) ?></th><th><?= e(t('price_alerts_price')) ?></th><th><?= e(t('price_alerts_status')) ?></th><th><?= e(t('price_alerts_diff')) ?></th><th></th></tr>
            </thead>
            <tbody>
              <?php foreach ($c['listings'] as $l): ?>
                <?php $p = (float)$l['price']; $d = $p - $min; $pct = $min > 0 ? $d / $min * 100 : 0; ?>
                <tr>
                  <td><?= e($l['listing_code']) ?></td>
                  <td><?= e($l['publisher_name'] ?? '') ?></td>
                  <td><?= e(format_price($l['price'])) ?></td>
                  <td><?= e($l['status']) ?></td>
                  <td>
                    <?php if ($d <= 0): ?>
                      <span class="chip"><?= e(t('price_alerts_lowest')) ?></span>
                    <?php else: ?>
                      <span class="chip chip-gold"><?= e(t('price_alerts_highest')) ?> · <?= e(t('price_alerts_higher_by')) ?> <?= e(format_price($d)) ?> (<?= number_format($pct, 1) ?>%)</span>
                    <?php endif; ?>
                  </td>
                  <td><a href="<?= e(url('/listing.php?id=' . (int)$l['id'])) ?>" target="_blank" rel="noopener"><?= e(t('details')) ?></a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
