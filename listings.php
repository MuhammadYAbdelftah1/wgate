<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = t('results');
$lang = current_lang();
$deal = $_GET['deal'] ?? '';
$type = (int)($_GET['type'] ?? 0);
$area = (int)($_GET['area'] ?? 0);
$featuredOnly = !empty($_GET['featured']);
$view = ($_GET['view'] ?? 'list') === 'map' ? 'map' : 'list';
$q = trim($_GET['q'] ?? '');

$types = [];
$areas = [];
$rows = [];

try {
    $pdo = db();
    $types = $pdo->query('SELECT id, name_ar, name_en FROM property_types WHERE is_active=1 ORDER BY sort_order')->fetchAll();
    $areas = $pdo->query("SELECT id, name_ar, name_en FROM areas WHERE is_active=1 ORDER BY kind, sort_order")->fetchAll();

    $sql = "SELECT l.*, p.rooms, p.bathrooms, p.area_sqm, p.floor_no, p.has_elevator, p.finishing, p.reception_pieces, p.is_furnished, p.frontage_m, p.lat, p.lng,
                   a.name_ar AS area_ar, a.name_en AS area_en,
                   t.name_ar AS type_ar, t.name_en AS type_en,
                   (SELECT file_path FROM listing_media m WHERE m.listing_id=l.id ORDER BY is_cover DESC, sort_order LIMIT 1) AS cover
            FROM listings l
            JOIN properties p ON p.id = l.property_id
            LEFT JOIN areas a ON a.id = p.area_id
            JOIN property_types t ON t.id = p.property_type_id
            WHERE l.status='published'";
    $params = [];
    if ($deal === 'sale' || $deal === 'rent') {
        $sql .= ' AND l.deal_type = ?';
        $params[] = $deal;
    }
    if ($type > 0) {
        $sql .= ' AND p.property_type_id = ?';
        $params[] = $type;
    }
    if ($area > 0) {
        $sql .= ' AND p.area_id = ?';
        $params[] = $area;
    }
    if ($featuredOnly) {
        $sql .= ' AND l.is_featured = 1';
    }
  $priceMin = (($_GET['price_min'] ?? '') !== '') ? (float)$_GET['price_min'] : null;
  $priceMax = (($_GET['price_max'] ?? '') !== '') ? (float)$_GET['price_max'] : null;
  $sqmMin = (($_GET['sqm_min'] ?? '') !== '') ? (float)$_GET['sqm_min'] : null;
  $sqmMax = (($_GET['sqm_max'] ?? '') !== '') ? (float)$_GET['sqm_max'] : null;
  $roomsMin = (int)($_GET['rooms'] ?? 0);
  $bathsMin = (int)($_GET['baths'] ?? 0);
  $floorNo = (($_GET['floor'] ?? '') !== '') ? (int)$_GET['floor'] : null;
  $finishingF = (string)($_GET['finishing'] ?? '');
  $furnishedF = (string)($_GET['furnished'] ?? '');
  $elevatorF = !empty($_GET['elevator']);
  $receptionF = (string)($_GET['reception'] ?? '');
  $sort = (string)($_GET['sort'] ?? 'newest');
  if ($priceMin !== null || $priceMax !== null) { $sql .= ' AND l.price > 0'; }
  if ($priceMin !== null) { $sql .= ' AND l.price >= ?'; $params[] = $priceMin; }
  if ($priceMax !== null) { $sql .= ' AND l.price <= ?'; $params[] = $priceMax; }
  if ($sqmMin !== null) { $sql .= ' AND p.area_sqm >= ?'; $params[] = $sqmMin; }
  if ($sqmMax !== null) { $sql .= ' AND p.area_sqm <= ?'; $params[] = $sqmMax; }
  if ($roomsMin > 0) { $sql .= ' AND p.rooms >= ?'; $params[] = $roomsMin; }
  if ($bathsMin > 0) { $sql .= ' AND p.bathrooms >= ?'; $params[] = $bathsMin; }
  if ($floorNo !== null) { $sql .= ' AND p.floor_no = ?'; $params[] = $floorNo; }
  if (in_array($finishingF, ['semi','standard','lux'], true)) { $sql .= ' AND p.finishing = ?'; $params[] = $finishingF; }
  if ($furnishedF === '1' || $furnishedF === '0') { $sql .= ' AND p.is_furnished = ?'; $params[] = (int)$furnishedF; }
  if ($elevatorF) { $sql .= ' AND p.has_elevator = 1'; }
  if ($receptionF === '4') { $sql .= ' AND p.reception_pieces >= 4'; }
  elseif ($receptionF === '1' || $receptionF === '2' || $receptionF === '3') { $sql .= ' AND p.reception_pieces = ?'; $params[] = (int)$receptionF; }
  $orderBy = 'l.is_featured DESC, l.published_at DESC';
  if ($sort === 'price_asc') { $orderBy = '(l.price = 0), l.price ASC, l.published_at DESC'; }
  elseif ($sort === 'price_desc') { $orderBy = 'l.price DESC, l.published_at DESC'; }
  elseif ($sort === 'area_desc') { $orderBy = 'p.area_sqm DESC, l.published_at DESC'; }
    if ($q !== '') {
        $sql .= ' AND (l.title_ar LIKE ? OR l.title_en LIKE ? OR l.description_ar LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY ' . $orderBy . ' LIMIT 60';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
}

require __DIR__ . '/includes/header.php';
?>

<style>.filters-panel{margin:18px 0}.filters-panel summary{cursor:pointer;font-weight:700;padding:6px 2px}.filters-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;padding:12px 0}.filters-grid label{display:flex;flex-direction:column;gap:6px;font-weight:600}.filters-grid input,.filters-grid select{padding:10px;border:1px solid #d8d2c4;border-radius:10px;background:#fff}.filters-grid .check{flex-direction:row;align-items:center}.filters-actions{grid-column:1/-1;display:flex;gap:10px;flex-wrap:wrap}.empty{padding:26px;text-align:center}.empty h3{margin:0 0 8px}</style>
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <div class="eyebrow"><?= e(t('search')) ?></div>
        <h1 class="display"><?= e(t('results')) ?></h1>
      </div>
      <div class="chip-cloud">
        <a class="chip <?= $view==='list'?'active':'' ?>" href="<?= e(url('/listings.php?' . http_build_query(array_merge($_GET, ['view'=>'list'])))) ?>"><?= e(t('view_list')) ?></a>
        <a class="chip <?= $view==='map'?'active':'' ?>" href="<?= e(url('/listings.php?' . http_build_query(array_merge($_GET, ['view'=>'map'])))) ?>"><?= e(t('view_map')) ?></a>
        <span class="muted"><strong><?= count($rows) ?></strong> <?= e(t('results')) ?><?php if (!empty($_GET)) : ?> · <a href="/listings.php"><?= e(t('reset_filters')) ?></a><?php endif; ?></span>
      </div>
    </div>

    <details class="filters-panel card" id="filtersPanel">
  <summary><?= e(t('filters_title')) ?></summary>
  <form method="get" action="/listings.php" class="filters-grid">
    <input type="hidden" name="view" value="<?= e($view) ?>">
    <label><?= e(t('search')) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('search')) ?>"></label>
    <label><?= e(t('area')) ?><select name="area"><option value=""><?= e(t('any')) ?></option><?php foreach ($areas as $a) : ?><option value="<?= (int)$a['id'] ?>" <?= $area === (int)$a['id'] ? 'selected' : '' ?>><?= e($lang === 'ar' ? $a['name_ar'] : $a['name_en']) ?></option><?php endforeach; ?></select></label>
    <label><?= e(t('type')) ?><select name="type"><option value=""><?= e(t('any')) ?></option><?php foreach ($types as $ty) : ?><option value="<?= (int)$ty['id'] ?>" <?= $type === (int)$ty['id'] ? 'selected' : '' ?>><?= e($lang === 'ar' ? $ty['name_ar'] : $ty['name_en']) ?></option><?php endforeach; ?></select></label>
    <label><?= e(t('deal')) ?><select name="deal"><option value=""><?= e(t('all')) ?></option><option value="sale" <?= $deal === 'sale' ? 'selected' : '' ?>><?= e(t('sale')) ?></option><option value="rent" <?= $deal === 'rent' ? 'selected' : '' ?>><?= e(t('rent')) ?></option></select></label>
    <label><?= e(t('price_from')) ?><input type="number" name="price_min" min="0" step="1" value="<?= e((string)($priceMin ?? '')) ?>"></label>
    <label><?= e(t('price_to')) ?><input type="number" name="price_max" min="0" step="1" value="<?= e((string)($priceMax ?? '')) ?>"></label>
    <label><?= e(t('area_from')) ?><input type="number" name="sqm_min" min="0" step="1" value="<?= e((string)($sqmMin ?? '')) ?>"></label>
    <label><?= e(t('area_to')) ?><input type="number" name="sqm_max" min="0" step="1" value="<?= e((string)($sqmMax ?? '')) ?>"></label>
    <label><?= e(t('rooms_min')) ?><input type="number" name="rooms" min="0" max="20" step="1" value="<?= ($roomsMin ?? 0) > 0 ? (int)$roomsMin : '' ?>"></label>
    <label><?= e(t('baths_min')) ?><input type="number" name="baths" min="0" max="20" step="1" value="<?= ($bathsMin ?? 0) > 0 ? (int)$bathsMin : '' ?>"></label>
    <label><?= e(t('floor_no')) ?><input type="number" name="floor" min="0" max="50" step="1" value="<?= e((string)($floorNo ?? '')) ?>"></label>
    <label><?= e(t('finishing')) ?><select name="finishing"><option value=""><?= e(t('all')) ?></option><?php foreach (['semi','standard','lux'] as $f) : ?><option value="<?= e($f) ?>" <?= $finishingF === $f ? 'selected' : '' ?>><?= e(finishing_label($f)) ?></option><?php endforeach; ?></select></label>
    <label><?= e(t('furnishing')) ?><select name="furnished"><option value=""><?= e(t('all')) ?></option><option value="1" <?= $furnishedF === '1' ? 'selected' : '' ?>><?= e(t('furnished')) ?></option><option value="0" <?= $furnishedF === '0' ? 'selected' : '' ?>><?= e(t('unfurnished')) ?></option></select></label>
    <label><?= e(t('reception_pieces')) ?><select name="reception"><option value=""><?= e(t('all')) ?></option><option value="1" <?= $receptionF === '1' ? 'selected' : '' ?>>1</option><option value="2" <?= $receptionF === '2' ? 'selected' : '' ?>>2</option><option value="3" <?= $receptionF === '3' ? 'selected' : '' ?>>3</option><option value="4" <?= $receptionF === '4' ? 'selected' : '' ?>>4+</option></select></label>
    <label><?= e(t('sort_by')) ?><select name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(t('sort_newest')) ?></option><option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>><?= e(t('sort_price_asc')) ?></option><option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>><?= e(t('sort_price_desc')) ?></option><option value="area_desc" <?= $sort === 'area_desc' ? 'selected' : '' ?>><?= e(t('sort_area_desc')) ?></option></select></label>
    <label class="check"><input type="checkbox" name="elevator" value="1" <?= $elevatorF ? 'checked' : '' ?>> <?= e(t('elevator')) ?></label>
    <label class="check"><input type="checkbox" name="featured" value="1" <?= $featuredOnly ? 'checked' : '' ?>> <?= e(t('featured_only')) ?></label>
    <div class="filters-actions"><button class="btn gold" type="submit"><?= e(t('filters')) ?></button> <a class="btn ghost" href="/listings.php"><?= e(t('reset_filters')) ?></a></div>
  </form>
</details>
<script>if (window.matchMedia('(min-width: 901px)').matches) { var fp = document.getElementById('filtersPanel'); if (fp) fp.open = true; }</script>

    <?php render_banners('search_top'); ?>
<?php if (!$rows): ?>
      <div class="empty card"><h3><?= e(t('no_results_title')) ?></h3><p class="muted"><?= e(t('no_results_text')) ?></p><a class="btn gold" href="/listings.php"><?= e(t('reset_filters')) ?></a></div>
    <?php elseif ($view === 'map'): ?>
      <?php
        $mapPoints = array_values(array_filter($rows, static fn($r) => !empty($r['lat']) && !empty($r['lng'])));
        $centerLat = $mapPoints ? array_sum(array_map(static fn($r) => (float)$r['lat'], $mapPoints)) / count($mapPoints) : 30.587;
        $centerLng = $mapPoints ? array_sum(array_map(static fn($r) => (float)$r['lng'], $mapPoints)) / count($mapPoints) : 31.502;
      ?>
      <div class="map-results reveal">
        <iframe
          title="results-map"
          width="100%"
          height="420"
          style="border:0;border-radius:6px"
          loading="lazy"
          src="https://maps.google.com/maps?q=<?= e((string)$centerLat) ?>,<?= e((string)$centerLng) ?>&z=13&output=embed">
        </iframe>
        <div class="grid-3" style="margin-top:20px">
          <?php foreach ($rows as $row): ?>
            <a class="property-card" href="<?= e(url('/listing.php?id=' . $row['id'])) ?>">
              <div class="body">
                <h3><?= e($lang === 'en' && $row['title_en'] ? $row['title_en'] : $row['title_ar']) ?></h3>
                          <div class="chips">
            <?php $typeLabel = $lang === 'ar' ? ($row['type_ar'] ?? '') : ($row['type_en'] ?? ''); ?>
            <?php if ($typeLabel !== ''): ?><span class="chip"><?= e($typeLabel) ?></span><?php endif; ?>
                        <?php $areaLabel = area_name($row, $lang); ?>
            <?php if ($areaLabel !== ''): ?><span class="chip"><?= e($areaLabel) ?></span><?php endif; ?>
            <?php if (!empty($row['is_featured'])): ?><span class="chip chip-gold"><?= e(t('featured')) ?></span><?php endif; ?>
          </div>
                <div class="price"><?= e(format_price($row['price'])) ?></div>
                <?php if (!empty($row['lat'])): ?>
                  <div class="muted"><?= e((string)$row['lat']) ?>, <?= e((string)$row['lng']) ?></div>
                <?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="grid-3">
        <?php foreach ($rows as $i => $row): ?>
          <a class="property-card reveal" href="<?= e(url('/listing.php?id=' . $row['id'])) ?>">
            <div class="thumb">
              <?php if (!empty($row['cover'])): ?>
                <img src="<?= e(UPLOAD_URL . '/' . $row['cover']) ?>" alt="">
              <?php endif; ?>
              <span class="badge"><?= e(deal_label($row['deal_type'])) ?></span>
            </div>
            <div class="body">
              <h3><?= e($lang === 'en' && $row['title_en'] ? $row['title_en'] : $row['title_ar']) ?></h3>
                      <div class="chips">
          <?php $typeLabel = $lang === 'ar' ? ($row['type_ar'] ?? '') : ($row['type_en'] ?? ''); ?>
          <?php if ($typeLabel !== ''): ?><span class="chip"><?= e($typeLabel) ?></span><?php endif; ?>
                  <?php $areaLabel = area_name($row, $lang); ?>
        <?php if ($areaLabel !== ''): ?><span class="chip"><?= e($areaLabel) ?></span><?php endif; ?>
          <?php if (!empty($row['is_featured'])): ?><span class="chip chip-gold"><?= e(t('featured')) ?></span><?php endif; ?>
        </div>
              <div class="meta">
                <?php if ($row['rooms']): ?><span><?= (int)$row['rooms'] ?> <?= e(t('rooms')) ?></span><?php endif; ?>
                <?php if ($row['area_sqm']): ?><span><?= (int)$row['area_sqm'] ?> <?= e(t('area_sqm')) ?></span><?php endif; ?>
            <?php if ($row['floor_no'] !== null) : ?><span><?= (int)$row['floor_no'] ?> <?= e(t('floor_no')) ?></span><?php endif; ?>
            <?php if (!empty($row['reception_pieces'])) : ?><span><?= e(sprintf(t('reception_pieces_label'), (int)$row['reception_pieces'])) ?></span><?php endif; ?>
            <?php if (!empty($row['finishing']) && $row['finishing'] !== 'unknown') : ?><span><?= e(finishing_label($row['finishing'])) ?></span><?php endif; ?>
              </div>
              <div class="card-foot">
                <span class="price"><?= e(format_price($row['price'])) ?></span>
                <span><?= e(t('details')) ?></span>
              </div>
            </div>
          </a>
              <?php if ($i === 2): ?><div class="grid-banner-slot"><?php render_banners('search_inline'); ?></div><?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
