<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$lang = current_lang();
$pageTitle = t('nav_valuation');
$types = $areas = [];
$result = null;

try {
    $types = db()->query('SELECT id, name_ar, name_en FROM property_types WHERE is_active=1 ORDER BY sort_order')->fetchAll();
    $areas = db()->query("SELECT id, name_ar, name_en FROM areas WHERE is_active=1 AND kind IN ('official','market') ORDER BY sort_order")->fetchAll();
} catch (Throwable $e) {
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    try {
        $result = estimate_property_value($_POST);
    } catch (Throwable $e) {
        $result = ['ok' => false, 'message' => 'error', 'comps' => []];
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:920px">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">WGATE</div>
        <h1 class="display"><?= e(t('nav_valuation')) ?></h1>
        <p class="muted"><?= e(t('valuation_sub')) ?></p>
      </div>
    </div>

    <form method="post" class="auth-card reveal" style="width:100%;max-width:none;display:grid;gap:14px;grid-template-columns:1fr 1fr">
      <?= csrf_field() ?>
      <div class="field">
        <label><?= e(t('sale')) ?> / <?= e(t('rent')) ?></label>
        <select class="select" name="deal_type">
          <option value="sale"><?= e(t('sale')) ?></option>
          <option value="rent"><?= e(t('rent')) ?></option>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('type')) ?></label>
        <select class="select" name="property_type_id" required>
          <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t['id'] ?>"><?= e($lang==='en'?$t['name_en']:$t['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('location')) ?></label>
        <select class="select" name="area_id">
          <option value=""><?= e(t('any')) ?></option>
          <?php foreach ($areas as $a): ?>
            <option value="<?= (int)$a['id'] ?>"><?= e($lang==='en'?$a['name_en']:$a['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('area_sqm')) ?></label>
        <input class="input" type="number" step="0.01" name="area_sqm" placeholder="145">
      </div>
      <div class="field">
        <label><?= e(t('rooms')) ?></label>
        <input class="input" type="number" name="rooms" min="0">
      </div>
      <div class="field" style="align-self:end">
        <button class="btn btn-primary" type="submit" style="width:100%"><?= e(t('estimate_now')) ?></button>
      </div>
    </form>

    <?php if (is_array($result)): ?>
      <div class="side-card reveal" style="margin-top:24px;position:static">
        <?php if (empty($result['ok'])): ?>
          <p><?= e(t('valuation_no_data')) ?></p>
        <?php else: ?>
          <div class="eyebrow"><?= e(t('estimate_result')) ?></div>
          <div class="price" style="font-size:2rem"><?= e(format_price($result['estimate'])) ?></div>
          <p class="muted">
            <?= e($lang==='ar'?'النطاق التقريبي':'Approx. range') ?>:
            <?= e(format_price($result['range_low'])) ?> — <?= e(format_price($result['range_high'])) ?>
          </p>
          <p class="muted"><?= e($lang==='ar'?'عدد المقارنات':'Comps') ?>: <?= (int)$result['comps_count'] ?> · <?= e($result['method']) ?></p>
          <p class="muted"><?= e(t('valuation_disclaimer')) ?></p>
          <?php if (!empty($result['comps'])): ?>
            <div class="table-wrap">
              <table>
                <thead><tr><th><?= e(t('listing')) ?></th><th><?= e(t('price')) ?></th><th><?= e(t('area_sqm')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($result['comps'] as $c): ?>
                  <tr>
                    <td><?= e($c['title_ar']) ?><div class="muted"><?= e($c['area_ar'] ?? '') ?></div></td>
                    <td><?= e(format_price($c['price'])) ?></td>
                    <td><?= $c['area_sqm'] ? (int)$c['area_sqm'] : '—' ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
