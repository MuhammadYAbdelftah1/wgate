<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = t('site_name');
$lang = current_lang();

$types = [];
$areas = [];
$featured = [];
$latest = [];
$areaChips = [];
$banners = [];

try {
    $pdo = db();
    $types = $pdo->query('SELECT id, name_ar, name_en FROM property_types WHERE is_active=1 ORDER BY sort_order')->fetchAll();
    $areas = $pdo->query("SELECT id, name_ar, name_en FROM areas WHERE is_active=1 AND kind IN ('official','market') ORDER BY kind, sort_order LIMIT 80")->fetchAll();
    $areaChips = $pdo->query("SELECT id, name_ar, name_en FROM areas WHERE kind='market' AND is_active=1 ORDER BY sort_order LIMIT 12")->fetchAll();
    // Paid homepage banners render via render_banners('homepage') in the hero below.

    $sql = "SELECT l.*, p.rooms, p.bathrooms, p.area_sqm, p.lat, p.lng,
                   a.name_ar AS area_ar, a.name_en AS area_en,
                   t.name_ar AS type_ar, t.name_en AS type_en,
                   (SELECT file_path FROM listing_media m WHERE m.listing_id=l.id ORDER BY is_cover DESC, sort_order LIMIT 1) AS cover
            FROM listings l
            JOIN properties p ON p.id = l.property_id
            LEFT JOIN areas a ON a.id = p.area_id
            JOIN property_types t ON t.id = p.property_type_id
            WHERE l.status='published'";

    $featured = $pdo->query($sql . ' AND l.is_featured=1 ORDER BY l.published_at DESC LIMIT 3')->fetchAll();
    $latest = $pdo->query($sql . ' ORDER BY l.published_at DESC LIMIT 6')->fetchAll();
} catch (Throwable $e) {
    // DB not ready — show UI shell
}

function listing_title(array $row, string $lang): string
{
    return $lang === 'en' && !empty($row['title_en']) ? $row['title_en'] : $row['title_ar'];
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero-inner">
    <div class="reveal">
      <div class="eyebrow"><?= e(t('hero_kicker')) ?></div>
      <h1 class="display"><?= e(t('hero_title')) ?></h1>
      <p><?= e(t('hero_sub')) ?></p>
          <?php render_banners('homepage'); ?>
    </div>

    <form class="search-bar reveal reveal-delay-1" action="<?= e(url('/listings.php')) ?>" method="get">
      <div class="field">
        <label><?= e(t('location')) ?></label>
        <select class="select" name="area">
          <option value=""><?= e(t('any')) ?></option>
          <?php foreach ($areas as $a): ?>
            <option value="<?= (int)$a['id'] ?>"><?= e($lang === 'en' ? $a['name_en'] : $a['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('type')) ?></label>
        <select class="select" name="type">
          <option value=""><?= e(t('any')) ?></option>
          <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t['id'] ?>"><?= e($lang === 'en' ? $t['name_en'] : $t['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('nav_buy')) ?> / <?= e(t('nav_rent')) ?></label>
        <select class="select" name="deal">
          <option value=""><?= e(t('any')) ?></option>
          <option value="sale"><?= e(t('sale')) ?></option>
          <option value="rent"><?= e(t('rent')) ?></option>
        </select>
      </div>
      <button class="btn btn-accent" type="submit"><?= e(t('search')) ?></button>
    </form>
  </div>
</section>

<?php if ($featured): ?>
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow"><?= e(t('featured')) ?></div>
        <h2 class="display"><?= e(t('featured')) ?></h2>
      </div>
      <a href="<?= e(url('/listings.php?featured=1')) ?>"><?= e(t('view_all')) ?></a>
    </div>
    <div class="grid-3">
      <?php foreach ($featured as $i => $row): ?>
        <a class="property-card reveal reveal-delay-<?= min($i, 3) ?>" href="<?= e(url('/listing.php?id=' . $row['id'])) ?>">
          <div class="thumb">
            <?php if (!empty($row['cover'])): ?>
              <img src="<?= e(UPLOAD_URL . '/' . $row['cover']) ?>" alt="">
            <?php endif; ?>
            <span class="badge"><?= e(t('featured')) ?></span>
          </div>
          <div class="body">
            <h3><?= e(listing_title($row, $lang)) ?></h3>
            <div class="meta"><?= e(area_name($row, $lang)) ?> · <?= e(deal_label($row['deal_type'])) ?></div>
            <div class="meta">
              <?php if ($row['rooms']): ?><span><?= (int)$row['rooms'] ?> <?= e(t('rooms')) ?></span><?php endif; ?>
              <?php if ($row['bathrooms']): ?><span><?= (int)$row['bathrooms'] ?> <?= e(t('baths')) ?></span><?php endif; ?>
              <?php if ($row['area_sqm']): ?><span><?= e(number_format((float)$row['area_sqm'], 0)) ?> <?= e(t('area_sqm')) ?></span><?php endif; ?>
            </div>
            <div class="card-foot">
              <span class="price"><?= e(format_price($row['price'])) ?></span>
              <span><?= e(t('details')) ?></span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section section-dark">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow">WGATE</div>
        <h2 class="display"><?= e(t('why_title')) ?></h2>
      </div>
    </div>
    <div class="grid-4">
      <?php
      $values = [
        ['01', t('why_1_t'), t('why_1_d')],
        ['02', t('why_2_t'), t('why_2_d')],
        ['03', t('why_3_t'), t('why_3_d')],
        ['04', t('why_4_t'), t('why_4_d')],
      ];
      foreach ($values as $i => $v):
      ?>
        <article class="value-card reveal reveal-delay-<?= min($i, 3) ?>">
          <div class="num"><?= e($v[0]) ?></div>
          <h3><?= e($v[1]) ?></h3>
          <p><?= e($v[2]) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-soft">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow"><?= e(t('latest')) ?></div>
        <h2 class="display"><?= e(t('latest')) ?></h2>
      </div>
      <a href="<?= e(url('/listings.php')) ?>"><?= e(t('view_all')) ?></a>
    </div>
    <?php if (!$latest): ?>
      <p class="muted reveal"><?= e(t('no_results')) ?> — <?= e($lang === 'ar' ? 'شغّل install.php بعد ضبط قاعدة البيانات.' : 'Run install.php after configuring the database.') ?></p>
    <?php else: ?>
      <div class="grid-3">
        <?php foreach ($latest as $i => $row): ?>
          <a class="property-card reveal reveal-delay-<?= min($i % 3, 3) ?>" href="<?= e(url('/listing.php?id=' . $row['id'])) ?>">
            <div class="thumb">
              <?php if (!empty($row['cover'])): ?>
                <img src="<?= e(UPLOAD_URL . '/' . $row['cover']) ?>" alt="">
              <?php endif; ?>
              <span class="badge"><?= e(deal_label($row['deal_type'])) ?></span>
            </div>
            <div class="body">
              <h3><?= e(listing_title($row, $lang)) ?></h3>
                      <div class="chips">
          <?php $typeLabel = $lang === 'ar' ? ($row['type_ar'] ?? '') : ($row['type_en'] ?? ''); ?>
          <?php if ($typeLabel !== ''): ?><span class="chip"><?= e($typeLabel) ?></span><?php endif; ?>
          <span class="chip"><?= e(area_name($row, $lang)) ?></span>
          <?php if (!empty($row['is_featured'])): ?><span class="chip chip-gold"><?= e(t('featured')) ?></span><?php endif; ?>
        </div>
              <div class="card-foot">
                <span class="price"><?= e(format_price($row['price'])) ?></span>
                <span><?= e(t('details')) ?></span>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow"><?= e(t('nav_areas')) ?></div>
        <h2 class="display"><?= e(t('areas_title')) ?></h2>
        <p class="muted"><?= e(t('areas_sub')) ?></p>
      </div>
      <a href="<?= e(url('/areas.php')) ?>"><?= e(t('view_all')) ?></a>
    </div>
    <div class="chip-cloud reveal">
      <?php foreach ($areaChips as $a): ?>
        <a class="chip" href="<?= e(url('/listings.php?area=' . $a['id'])) ?>">
          <?= e($lang === 'en' ? $a['name_en'] : $a['name_ar']) ?>
        </a>
      <?php endforeach; ?>
      <?php if (!$areaChips): ?>
        <span class="chip">القومية</span>
        <span class="chip">الغشام</span>
        <span class="chip">فلل الجامعة</span>
        <span class="chip">المعلمين</span>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="cta-band reveal">
      <div>
        <h2 class="display"><?= e(t('cta_title')) ?></h2>
        <p><?= e(t('cta_sub')) ?></p>
      </div>
      <div class="cta-actions">
        <a class="btn btn-accent" href="<?= e(url('/auth/register.php')) ?>"><?= e(t('cta_list')) ?></a>
        <a class="btn btn-outline" style="border-color:#FAF7EE;color:#FAF7EE" href="<?= e(url('/listings.php')) ?>"><?= e(t('cta_browse')) ?></a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
