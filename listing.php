<?php
/**
 * WGATE — Unified property detail page (ALL property types).
 *
 * Drop-in replacement for the live listing.php.
 * Section order follows the owner's reference design:
 *   1. Breadcrumb            4. Title / price / specs   7. Price & status history
 *   2. Gallery               5. Price analysis          8. Similar properties
 *   3. Owner card (sidebar)  6. Also listed by others   9. Contact form (in sidebar flow / below)
 *
 * Conventions used (see INTEGRATION.md for the full assumption list):
 *   - includes/bootstrap.php exposes $pdo (PDO) and starts the session.
 *   - includes/helpers.php exposes e(), t(), asset(), current_user_id().
 *   - $GLOBALS['lang'] / LANG holds 'ar' (default) or 'en'.
 *   - English content comes from the *_en columns (populated by i18n_auto.php).
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/helpers.php';
$pdo = db();

/* ------------------------------------------------------------------ */
/* Language helpers                                                    */
/* ------------------------------------------------------------------ */
$LANG = defined('LANG') ? LANG : ($GLOBALS['lang'] ?? ($_SESSION['lang'] ?? 'ar'));
if (!in_array($LANG, ['ar', 'en'], true)) {
    $LANG = 'ar';
}
$isEn = ($LANG === 'en');

/** Pick a bilingual UI string. */
function L(string $ar, string $en): string
{
    global $isEn;
    return $isEn ? $en : $ar;
}

/** Pick a *_ar / *_en column value, falling back to Arabic when English is empty. */
function fld(array $row, string $base): string
{
    global $isEn;
    if ($isEn && !empty($row[$base . '_en'])) {
        return (string) $row[$base . '_en'];
    }
    return (string) ($row[$base . '_ar'] ?? $row[$base . '_en'] ?? '');
}

/** Site-relative URL for a listing_media.path value. */
function media_url(string $path): string
{
    if ($path === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $path) || $path[0] === '/') {
        return $path;
    }
    return function_exists('asset') ? asset($path) : '/' . ltrim($path, '/');
}

/** Arabic "x ago" for a datetime string. */
function time_ago_ar(?string $dt): string
{
    global $isEn;
    if (!$dt) {
        return '';
    }
    $diff = time() - strtotime($dt);
    if ($diff < 0) {
        $diff = 0;
    }
    $units = [
        [31536000, 'سنة', 'year'],
        [2592000,  'شهر', 'month'],
        [86400,    'يوم', 'day'],
        [3600,     'ساعة', 'hour'],
        [60,       'دقيقة', 'minute'],
    ];
    foreach ($units as [$sec, $ar, $en]) {
        if ($diff >= $sec) {
            $n = (int) floor($diff / $sec);
            return $isEn
                ? "Published {$n} {$en}" . ($n > 1 ? 's' : '') . ' ago'
                : "نُشر منذ {$n} {$ar}";
        }
    }
    return $isEn ? 'Published just now' : 'نُشر الآن';
}

function money($amount): string
{
    return number_format((float) $amount, 0);
}

/* ------------------------------------------------------------------ */
/* Load listing + property + type + area + publisher                   */
/* ------------------------------------------------------------------ */
$listingId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    "SELECT l.*, p.*, p.id AS prop_id, l.id AS lst_id,
            pt.name_ar AS type_name_ar, pt.name_en AS type_name_en,
            pt.slug AS type_slug
       FROM listings l
       JOIN properties p       ON p.id = l.property_id
       LEFT JOIN property_types pt ON pt.id = p.property_type_id
      WHERE l.id = ?"
);
$stmt->execute([$listingId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    http_response_code(404);
    require __DIR__ . '/includes/header.php';
    echo '<main class="wg-container"><div class="wg-empty">'
        . e(L('العقار غير موجود أو تم حذفه.', 'This property does not exist or was removed.'))
        . '</div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$listing  = $row;
$property = $row;
$listing['id']  = (int) $row['lst_id'];
$property['id'] = (int) $row['prop_id'];

/* Area: reached via properties.area_id when present, else via units.area_id.
   (Integrator: confirm the FK path — see INTEGRATION.md.) */
$area = null;
$areaId = null;
if (!empty($property['area_id'])) {
    $areaId = (int) $property['area_id'];
} elseif (!empty($property['unit_id'])) {
    try {
        $u = $pdo->prepare("SELECT area_id FROM units WHERE id = ?");
        $u->execute([(int) $property['unit_id']]);
        $found = $u->fetchColumn();
        if ($found) {
            $areaId = (int) $found;
        }
    } catch (Throwable $ignored) {
        $areaId = null;
    }
}
if ($areaId) {
    $a = $pdo->prepare("SELECT * FROM areas WHERE id = ?");
    $a->execute([$areaId]);
    $area = $a->fetch(PDO::FETCH_ASSOC) ?: null;
}

/* Map coordinates: property first, else linked unit location */
$mapLat = null;
$mapLng = null;
$unitAddress = '';
if (isset($property['lat'], $property['lng']) && $property['lat'] !== null && $property['lng'] !== null && $property['lat'] !== '' && $property['lng'] !== '') {
    $mapLat = (float)$property['lat'];
    $mapLng = (float)$property['lng'];
}
if (($mapLat === null || $mapLng === null) && !empty($property['unit_id'])) {
    try {
        $uu = $pdo->prepare('SELECT lat, lng, address_text FROM units WHERE id = ?');
        $uu->execute([(int)$property['unit_id']]);
        $unitLoc = $uu->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($unitLoc) {
            $unitAddress = (string)($unitLoc['address_text'] ?? '');
            if ($unitLoc['lat'] !== null && $unitLoc['lng'] !== null && $unitLoc['lat'] !== '' && $unitLoc['lng'] !== '') {
                $mapLat = (float)$unitLoc['lat'];
                $mapLng = (float)$unitLoc['lng'];
            }
        }
    } catch (Throwable $ignored) {
    }
}

/* Publisher */
$publisher = null;
if (!empty($listing['publisher_user_id'])) {
    $u = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $u->execute([(int) $listing['publisher_user_id']]);
    $publisher = $u->fetch(PDO::FETCH_ASSOC) ?: null;
}
$publisherName = '';
if ($publisher) {
    $publisherName = !empty($publisher['company_name'])
        ? (string) $publisher['company_name']
        : (string) ($publisher['name'] ?? '');
}
$publisherVerified = $publisher
    && isset($publisher['status'])
    && in_array($publisher['status'], ['verified', 'approved'], true);

/* ------------------------------------------------------------------ */
/* Views counter — one increment per view                              */
/* ------------------------------------------------------------------ */
try {
    $pdo->prepare("UPDATE listings SET views_count = views_count + 1 WHERE id = ?")
        ->execute([$listing['id']]);
} catch (Throwable $ignored) {
}

/* ------------------------------------------------------------------ */
/* Favourite toggle (POST back to this page)                           */
/* ------------------------------------------------------------------ */
$currentUserId = function_exists('current_user_id') ? (int) current_user_id() : 0;
$isFav = false;
if ($currentUserId > 0) {
    try {
        $f = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND listing_id = ?");
        $f->execute([$currentUserId, $listing['id']]);
        $isFav = (bool) $f->fetchColumn();
    } catch (Throwable $ignored) {
        try { // alternate table name used in some builds
            $f = $pdo->prepare("SELECT 1 FROM favourites WHERE user_id = ? AND listing_id = ?");
            $f->execute([$currentUserId, $listing['id']]);
            $isFav = (bool) $f->fetchColumn();
        } catch (Throwable $ignored2) {
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_fav') {
    if ($currentUserId > 0) {
        $table = 'favorites';
        try {
            $pdo->query("SELECT 1 FROM favorites LIMIT 1");
        } catch (Throwable $ignored) {
            $table = 'favourites';
        }
        if ($isFav) {
            $pdo->prepare("DELETE FROM {$table} WHERE user_id = ? AND listing_id = ?")
                ->execute([$currentUserId, $listing['id']]);
        } else {
            $pdo->prepare("INSERT IGNORE INTO {$table} (user_id, listing_id) VALUES (?, ?)")
                ->execute([$currentUserId, $listing['id']]);
        }
    }
    header('Location: listing.php?id=' . $listing['id']);
    exit;
}

/* ------------------------------------------------------------------ */
/* Gallery                                                             */
/* ------------------------------------------------------------------ */
$m = $pdo->prepare(
    "SELECT * FROM listing_media WHERE listing_id = ? ORDER BY is_cover DESC, sort_order ASC, id ASC"
);
$m->execute([$listing['id']]);
$media = $m->fetchAll(PDO::FETCH_ASSOC) ?: [];
if (!$media && !empty($property['unit_id']) && function_exists('fetch_unit_media')) {
    $unitMedia = fetch_unit_media((int)$property['unit_id']);
    foreach ($unitMedia as $um) {
        $media[] = [
            'file_path' => $um['file_path'],
            'is_cover' => $um['is_cover'],
            'sort_order' => $um['sort_order'],
        ];
    }
}
$coverUrl = '';
if ($media) {
    $coverPath = (string)$media[0]['file_path'];
    $coverUrl = function_exists('unit_media_url') ? unit_media_url($coverPath) : media_url($coverPath);
    if ($coverUrl === '') {
        $coverUrl = media_url($coverPath);
    }
}

/* ------------------------------------------------------------------ */
/* Type category (home / land / commercial) for adaptive specs         */
/* ------------------------------------------------------------------ */
$typeSlug = strtolower((string) ($row['type_slug'] ?? ''));
$typeNameEn = strtolower((string) ($row['type_name_en'] ?? ''));
$typeNameAr = (string) ($row['type_name_ar'] ?? '');
$typeHaystack = $typeSlug . ' ' . $typeNameEn . ' ' . $typeNameAr;

if (preg_match('/land|أرض|ارض/u', $typeHaystack)) {
    $typeCat = 'land';
} elseif (preg_match('/shop|office|commercial|retail|محل|مكتب|تجاري|إداري|اداري/u', $typeHaystack)) {
    $typeCat = 'commercial';
} else {
    $typeCat = 'home';
}

/* ------------------------------------------------------------------ */
/* Specs chips (type-adaptive, never empty)                            */
/* ------------------------------------------------------------------ */
$finishingLabels = [
    'semi'     => L('نص تشطيب', 'Semi-Finished'),
    'standard' => L('تشطيب عادي', 'Standard Finishing'),
    'lux'      => L('تشطيب سوبر لوكس', 'Super Lux Finishing'),
    'full'     => L('متشطب', 'Fully Finished'),
];
$chips = [];
$areaSqm = (float) ($property['area_sqm'] ?? 0);
if ($areaSqm > 0) {
    $chips[] = ['icon' => 'area', 'label' => money($areaSqm) . ' ' . L('م²', 'm²')];
}
if ($typeCat === 'home') {
    if (!empty($property['rooms'])) {
        $chips[] = ['icon' => 'bed', 'label' => (int) $property['rooms'] . ' ' . L('غرف', 'Rooms')];
    }
    if (!empty($property['bathrooms'])) {
        $chips[] = ['icon' => 'bath', 'label' => (int) $property['bathrooms'] . ' ' . L('حمام', 'Baths')];
    }
    if (!empty($property['reception_pieces'])) {
        $chips[] = ['icon' => 'sofa', 'label' => L('ريسبشن: ', 'Reception: ') . (int) $property['reception_pieces'] . ' ' . L('قطعة', 'pieces')];
    }
}
if ($typeCat !== 'land') {
    if (isset($property['floor_no']) && $property['floor_no'] !== null && $property['floor_no'] !== '') {
        $chips[] = ['icon' => 'floor', 'label' => L('الدور ', 'Floor ') . (int) $property['floor_no']];
    }
    if (!empty($property['frontage'])) {
        $chips[] = ['icon' => 'front', 'label' => L('واجهة ', 'Frontage ') . e((string) $property['frontage'])];
    }
    if (!empty($property['finishing']) && isset($finishingLabels[$property['finishing']])) {
        $chips[] = ['icon' => 'finish', 'label' => $finishingLabels[$property['finishing']]];
    }
}
if ($typeCat === 'home' && !empty($property['has_elevator'])) {
    $chips[] = ['icon' => 'lift', 'label' => L('أسانسير', 'Elevator')];
}
if (!empty($property['building_year'])) {
    $chips[] = ['icon' => 'year', 'label' => L('سنة البناء ', 'Built ') . (int) $property['building_year']];
}

/* ------------------------------------------------------------------ */
/* Price analysis                                                      */
/* ------------------------------------------------------------------ */
$price   = (float) $listing['price'];
$pricePerM2 = ($price > 0 && $areaSqm > 0) ? $price / $areaSqm : null;
$analysis = null; // null => insufficient data state
if ($pricePerM2 !== null && !empty($property['property_type_id'])) {
    $compValues = [];
    $baseSql =
        "SELECT l2.price / NULLIF(p2.area_sqm, 0) AS ppm2
           FROM listings l2
           JOIN properties p2 ON p2.id = l2.property_id
          WHERE l2.status = 'published'
            AND l2.id <> ?
            AND l2.price > 0
            AND p2.area_sqm > 0
            AND p2.property_type_id = ?";
    $attempts = [];
    if ($areaId) {
        $attempts[] = [$baseSql . " AND p2.area_id = ? AND (l2.is_featured = 0 OR l2.is_featured IS NULL)", [$listing['id'], (int) $property['property_type_id'], $areaId]];
        $attempts[] = [$baseSql . " AND p2.area_id = ?", [$listing['id'], (int) $property['property_type_id'], $areaId]];
    }
    $attempts[] = [$baseSql . " AND (l2.is_featured = 0 OR l2.is_featured IS NULL)", [$listing['id'], (int) $property['property_type_id']]];
    $attempts[] = [$baseSql, [$listing['id'], (int) $property['property_type_id']]];
    foreach ($attempts as [$sql, $params]) {
        try {
            $c = $pdo->prepare($sql);
            $c->execute($params);
            $compValues = array_map('floatval', $c->fetchAll(PDO::FETCH_COLUMN) ?: []);
            if ($compValues) {
                break;
            }
        } catch (Throwable $ignored) {
            $compValues = [];
        }
    }
    if (count($compValues) >= 3) {
        $avg = array_sum($compValues) / count($compValues);
        $min = min($compValues);
        $max = max($compValues);
        $diffPct = $avg > 0 ? (($pricePerM2 - $avg) / $avg) * 100 : 0;
        if (abs($diffPct) <= 10) {
            $badge = L('سعر عادل', 'Fair price');
            $badgeClass = 'is-fair';
        } elseif ($diffPct < 0) {
            $badge = L('أقل من السوق', 'Below market');
            $badgeClass = 'is-below';
        } else {
            $badge = L('أعلى من السوق', 'Above market');
            $badgeClass = 'is-above';
        }
        $range = max($max - $min, 1);
        $markerPct = max(0, min(100, (($pricePerM2 - $min) / $range) * 100));
        $analysis = [
            'avg' => $avg, 'min' => $min, 'max' => $max,
            'count' => count($compValues), 'badge' => $badge,
            'badge_class' => $badgeClass, 'marker_pct' => $markerPct,
            'diff_pct' => $diffPct,
        ];
    }
}

/* ------------------------------------------------------------------ */
/* Also listed by other brokers (same property, other listings)        */
/* ------------------------------------------------------------------ */
$o = $pdo->prepare(
    "SELECT l2.id, l2.listing_code, l2.price, l2.deal_type,
            u.name AS pub_name, NULL AS pub_company
       FROM listings l2
       LEFT JOIN users u ON u.id = l2.publisher_user_id
      WHERE l2.property_id = ? AND l2.id <> ? AND l2.status = 'published'
      ORDER BY l2.published_at DESC"
);
$o->execute([$property['id'], $listing['id']]);
$alsoListed = $o->fetchAll(PDO::FETCH_ASSOC) ?: [];

/* ------------------------------------------------------------------ */
/* Price + status history                                              */
/* ------------------------------------------------------------------ */
$historyRows = [];
try {
    $h = $pdo->prepare(
        "SELECT price AS new_price, recorded_at AS ts, 'price' AS kind
           FROM price_history WHERE listing_id = ? ORDER BY recorded_at DESC"
    );
    $h->execute([$listing['id']]);
    $historyRows = array_merge($historyRows, $h->fetchAll(PDO::FETCH_ASSOC) ?: []);
} catch (Throwable $ignored) {
}
try {
    $h = $pdo->prepare(
        "SELECT old_status, new_status, created_at AS ts, 'status' AS kind
           FROM listing_status_log WHERE listing_id = ?"
    );
    $h->execute([$listing['id']]);
    $historyRows = array_merge($historyRows, $h->fetchAll(PDO::FETCH_ASSOC) ?: []);
} catch (Throwable $ignored) {
}
usort($historyRows, static fn($a, $b) => strcmp((string) ($b['ts'] ?? ''), (string) ($a['ts'] ?? '')));
$prevPrice = null; for ($hi = count($historyRows) - 1; $hi >= 0; $hi--) { if (($historyRows[$hi]['kind'] ?? '') === 'price') { $historyRows[$hi]['old_price'] = $prevPrice ?? $historyRows[$hi]['new_price']; $prevPrice = $historyRows[$hi]['new_price']; } }
$lastChange = $historyRows[0]['ts'] ?? ($listing['published_at'] ?? null);

/* ------------------------------------------------------------------ */
/* Similar properties: same area first, then same type                 */
/* ------------------------------------------------------------------ */
$similar = [];
$simSql =
    "SELECT l2.id AS lst_id, l2.price, l2.deal_type, l2.title_ar, l2.title_en,
            p2.area_sqm, p2.rooms, p2.bathrooms,
            pt2.name_ar AS type_name_ar, pt2.name_en AS type_name_en,
            ar2.name_ar AS area_name_ar, ar2.name_en AS area_name_en,
            (SELECT file_path FROM listing_media WHERE listing_id = l2.id
              ORDER BY is_cover DESC, sort_order ASC LIMIT 1) AS cover_path
       FROM listings l2
       JOIN properties p2 ON p2.id = l2.property_id
       LEFT JOIN property_types pt2 ON pt2.id = p2.property_type_id
       LEFT JOIN areas ar2 ON ar2.id = p2.area_id
      WHERE l2.status = 'published' AND l2.id <> ?";
try {
    if ($areaId) {
        $s = $pdo->prepare($simSql . " AND p2.area_id = ? ORDER BY l2.published_at DESC LIMIT 4");
        $s->execute([$listing['id'], $areaId]);
        $similar = $s->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    if (count($similar) < 4 && !empty($property['property_type_id'])) {
        $seen = array_column($similar, 'lst_id');
        $s = $pdo->prepare($simSql . " AND p2.property_type_id = ? ORDER BY l2.published_at DESC LIMIT 4");
        $s->execute([$listing['id'], (int) $property['property_type_id']]);
        foreach (($s->fetchAll(PDO::FETCH_ASSOC) ?: []) as $r) {
            if (!in_array($r['lst_id'], $seen, true) && count($similar) < 4) {
                $similar[] = $r;
            }
        }
    }
} catch (Throwable $ignored) {
    $similar = [];
}

/* ------------------------------------------------------------------ */
/* Page assembly                                                       */
/* ------------------------------------------------------------------ */
$title    = fld($listing, 'title') !== '' ? fld($listing, 'title') : fld($property, 'title');
$desc     = fld($listing, 'description') !== '' ? fld($listing, 'description') : fld($property, 'description');
$address  = fld($property, 'address');
$typeName = $isEn && !empty($row['type_name_en']) ? $row['type_name_en'] : ($row['type_name_ar'] ?? '');
$areaName = $area ? fld($area, 'name') : '';
$dealLabel = ($listing['deal_type'] === 'rent')
    ? L('للإيجار', 'For Rent')
    : L('للبيع', 'For Sale');
$priceText = $price > 0
    ? money($price) . ' ' . L('ج.م', 'EGP')
    : L('السعر عند الاستفسار', 'Price on request');
if ($price > 0 && $listing['deal_type'] === 'rent' && !empty($listing['rent_period'])) {
    $priceText .= ' / ' . e((string) $listing['rent_period']);
}
$pageTitle = $title;

require __DIR__ . '/includes/header.php';
?>

<main class="wg-container wg-detail">

    <!-- 1. Breadcrumb -->
    <nav class="wg-breadcrumb" aria-label="breadcrumb">
        <a href="index.php"><?= e(L('الرئيسية', 'Home')) ?></a>
        <span class="wg-breadcrumb-sep">←</span>
        <a href="listings.php"><?= e(L('نتائج البحث', 'Search Results')) ?></a>
        <span class="wg-breadcrumb-sep">←</span>
        <span aria-current="page"><?= e(L('صفحة العقار', 'Property Page')) ?></span>
    </nav>

    <div class="wg-detail-layout">

        <div class="wg-detail-main">

            <!-- 2. Gallery -->
            <section class="wg-gallery">
                <div class="wg-gallery-main">
                    <?php if ($coverUrl): ?>
                        <img id="wgMainImage" src="<?= e($coverUrl) ?>" alt="<?= e($title) ?>">
                        <span class="wg-gallery-count"><?= count($media) ?> <?= e(L('صورة', 'photos')) ?></span>
                    <?php else: ?>
                        <div class="wg-gallery-placeholder"><?= e(L('لا توجد صور', 'No photos')) ?></div>
                    <?php endif; ?>
                </div>
                <?php if (count($media) > 1):
                    $thumbBtns = [];
                    foreach ($media as $i => $mm) {
                        $thumb = function_exists('unit_media_url') ? unit_media_url((string)$mm['file_path']) : media_url((string)$mm['file_path']);
                        if ($thumb === '') {
                            $thumb = media_url((string)$mm['file_path']);
                        }
                        $thumbBtns[] = ['url' => $thumb, 'active' => $i === 0];
                    }
                    // Duplicate set for seamless marquee loop
                    $marqueeItems = array_merge($thumbBtns, $thumbBtns);
                ?>
                    <div class="gallery-marquee wg-gallery-marquee" aria-label="<?= e(L('معرض الصور', 'Photo gallery')) ?>">
                        <div class="gallery-marquee-track">
                            <?php foreach ($marqueeItems as $i => $tb): ?>
                                <button type="button"
                                        class="gallery-thumb wg-thumb<?= !empty($tb['active']) && $i < count($thumbBtns) ? ' is-active' : '' ?>"
                                        data-full="<?= e($tb['url']) ?>"
                                        data-src="<?= e($tb['url']) ?>">
                                    <img src="<?= e($tb['url']) ?>" alt="">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <!-- 4. Title / price / specs -->
            <section class="wg-detail-head">
                <div class="wg-detail-titles">
                    <h1><?= e($title) ?></h1>
                    <?php if ($address || $areaName): ?>
                        <p class="wg-detail-address">
                            <?= e(trim($areaName . ($address ? ' - ' . $address : ''), ' -')) ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="wg-detail-pricebox">
                    <div class="wg-detail-price"><?= e($priceText) ?></div>
                    <?php if ($pricePerM2 !== null): ?>
                        <div class="wg-detail-ppm"><?= money($pricePerM2) ?> <?= e(L('ج.م لكل م²', 'EGP per m²')) ?></div>
                    <?php endif; ?>
                    <span class="wg-chip wg-chip-deal"><?= e(trim($typeName . ' ' . $dealLabel)) ?></span>
                </div>
                <?php if ($chips): ?>
                    <ul class="wg-spec-chips">
                        <?php foreach ($chips as $chip): ?>
                            <li class="wg-spec-chip"><?= e($chip['label']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($desc): ?>
                    <div class="wg-detail-desc"><?= nl2br(e($desc)) ?></div>
                <?php endif; ?>
            </section>

            <!-- Map: unit / property location (Leaflet + OpenStreetMap, free) -->
            <?php if ($mapLat !== null && $mapLng !== null): ?>
                <?php
                if (!function_exists('render_unit_map_viewer')) {
                    require_once __DIR__ . '/includes/unit_location.php';
                }
                if ($unitAddress !== '' && empty($address)) {
                    echo '<p class="muted" style="margin:0 0 8px">' . e($unitAddress) . '</p>';
                }
                render_unit_map_viewer($mapLat, $mapLng, $title, ['id' => 'listingMap']);
                ?>
            <?php endif; ?>

            <!-- 5. Price analysis -->
            <section class="wg-card wg-analysis">
                <h2 id="price-analysis"><?= e(L('تحليل السعر', 'Price Analysis')) ?></h2>
                <?php if ($analysis): ?>
                    <span class="wg-badge <?= e($analysis['badge_class']) ?>"><?= e($analysis['badge']) ?></span>
                    <p class="wg-analysis-range">
                        <?= e(L('النطاق المتوقع للمنطقة', 'Expected range for the area')) ?>:
                        <?= money($analysis['min']) ?> – <?= money($analysis['max']) ?>
                        <?= e(L('ج.م/م²', 'EGP/m²')) ?>
                        (<?= e(L('متوسط السوق', 'Market average')) ?>: <?= money($analysis['avg']) ?> <?= e(L('ج.م/م²', 'EGP/m²')) ?>)
                    </p>
                    <div class="wg-rangebar">
                        <div class="wg-rangebar-marker" style="inset-inline-start: <?= e(number_format($analysis['marker_pct'], 1)) ?>%"></div>
                    </div>
                    <div class="wg-rangebar-ends">
                        <span><?= money($analysis['min']) ?></span>
                        <span><?= money($analysis['max']) ?></span>
                    </div>
                <?php else: ?>
                    <p class="wg-analysis-na"><?= e(L('بيانات غير كافية لحساب المؤشر', 'Not enough data to calculate the indicator')) ?></p>
                <?php endif; ?>
                <details class="wg-how">
                    <summary><?= e(L('كيف حُسب المؤشر؟', 'How is this calculated?')) ?></summary>
                    <p><?= e(L(
                        'نقارن سعر المتر في هذا العقار بمتوسط سعر المتر لعقارات منشورة مشابهة في نفس المنطقة ونفس النوع، مع استبعاد الإعلانات المميزة والمدفوعة. إذا كان الفرق في حدود ١٠٪ يُعتبر السعر عادلاً.',
                        'We compare this property\'s price per m² with the average price per m² of similar published listings in the same area and of the same type, excluding featured and paid listings. A difference within 10% is considered a fair price.'
                    )) ?></p>
                </details>
            </section>

            <!-- 6. Also listed by other brokers -->
            <?php if ($alsoListed): ?>
                <section class="wg-card wg-also">
                    <h2><?= e(L('هذا العقار معروض أيضاً لدى وسطاء وشركات', 'This property is also listed by other brokers & companies')) ?>
                        <span class="wg-count-badge"><?= count($alsoListed) ?></span>
                    </h2>
                    <ul class="wg-also-list">
                        <?php foreach ($alsoListed as $al): ?>
                            <li>
                                <a href="listing.php?id=<?= (int) $al['id'] ?>">
                                    <?= e($al['pub_company'] ?: ($al['pub_name'] ?? L('ناشر آخر', 'Another publisher'))) ?>
                                    — <?= (float) $al['price'] > 0 ? money($al['price']) . ' ' . e(L('ج.م', 'EGP')) : e(L('السعر عند الاستفسار', 'Price on request')) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a class="wg-report-link" href="report.php?listing_id=<?= (int) $listing['id'] ?>&reason=duplicate">
                        <?= e(L('الإبلاغ عن مشكلة أو تكرار غير صحيح', 'Report a problem or incorrect duplicate')) ?>
                    </a>
                </section>
            <?php endif; ?>

            <!-- 7. Price & status history -->
            <section class="wg-card wg-history">
                <h2><?= e(L('تاريخ السعر والحالة', 'Price & Status History')) ?></h2>
                <p class="wg-history-last">
                    <?= e(L('آخر تغيير', 'Last change')) ?>:
                    <?= $lastChange ? e(time_ago_ar((string) $lastChange)) : e(L('لا يوجد', 'None')) ?>
                </p>
                <?php if ($historyRows): ?>
                    <details>
                        <summary><?= e(L('عرض التاريخ', 'View history')) ?></summary>
                        <ul class="wg-history-list">
                            <?php foreach ($historyRows as $hrow): ?>
                                <li>
                                    <time><?= e((string) ($hrow['ts'] ?? '')) ?></time>
                                    <?php if (($hrow['kind'] ?? '') === 'price'): ?>
                                        <?= e(L('السعر', 'Price')) ?>:
                                        <?= money($hrow['old_price'] ?? 0) ?> ← <?= money($hrow['new_price'] ?? 0) ?>
                                        <?= e(L('ج.م', 'EGP')) ?>
                                    <?php else: ?>
                                        <?= e(L('الحالة', 'Status')) ?>:
                                        <?= e((string) ($hrow['old_status'] ?? '')) ?> ← <?= e((string) ($hrow['new_status'] ?? '')) ?>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php else: ?>
                    <p class="wg-history-none"><?= e(L('لا توجد تغييرات مسجلة بعد.', 'No changes recorded yet.')) ?></p>
                <?php endif; ?>
            </section>

            <!-- 8. Similar properties -->
            <?php if ($similar): ?>
                <section class="wg-similar">
                    <h2><?= e(L('عقارات مشابهة', 'Similar Properties')) ?></h2>
                    <div class="wg-similar-grid">
                        <?php foreach ($similar as $sim): ?>
                            <a class="wg-sim-card" href="listing.php?id=<?= (int) $sim['lst_id'] ?>">
                                <?php if (!empty($sim['cover_path'])): ?>
                                    <img src="<?= e(media_url((string) $sim['cover_path'])) ?>" alt="">
                                <?php else: ?>
                                    <div class="wg-sim-placeholder"></div>
                                <?php endif; ?>
                                <div class="wg-sim-body">
                                    <div class="wg-sim-price">
                                        <?= (float) $sim['price'] > 0
                                            ? money($sim['price']) . ' ' . e(L('ج.م', 'EGP'))
                                            : e(L('السعر عند الاستفسار', 'Price on request')) ?>
                                    </div>
                                    <div class="wg-sim-type">
                                        <?= e(($isEn && !empty($sim['type_name_en']) ? $sim['type_name_en'] : ($sim['type_name_ar'] ?? ''))) ?>
                                        <?= $sim['deal_type'] === 'rent' ? e(L('للإيجار', 'For Rent')) : e(L('للبيع', 'For Sale')) ?>
                                    </div>
                                    <div class="wg-sim-area"><?= e(($isEn && !empty($sim['area_name_en']) ? $sim['area_name_en'] : ($sim['area_name_ar'] ?? ''))) ?></div>
                                    <div class="wg-sim-specs">
                                        <?php if ((float) ($sim['area_sqm'] ?? 0) > 0): ?><span><?= money($sim['area_sqm']) ?> <?= e(L('م²', 'm²')) ?></span><?php endif; ?>
                                        <?php if (!empty($sim['rooms'])): ?><span><?= (int) $sim['rooms'] ?> <?= e(L('غرف', 'Rooms')) ?></span><?php endif; ?>
                                        <?php if (!empty($sim['bathrooms'])): ?><span><?= (int) $sim['bathrooms'] ?> <?= e(L('حمام', 'Baths')) ?></span><?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

        </div><!-- /.wg-detail-main -->

        <!-- 3. Owner card + 9. Contact form (sidebar) -->
        <aside class="wg-detail-side">

            <section class="wg-card wg-owner">
                <div class="wg-owner-name">
                    <?= e($publisherName) ?>
                    <?php if ($publisherVerified): ?>
                        <span class="wg-verified"><?= e(L('هوية موثقة', 'Verified ID')) ?></span>
                    <?php endif; ?>
                </div>
                <p class="wg-owner-role"><?= e(L('مالك العقار', 'Property publisher')) ?></p>

                <?php if (!empty($listing['contact_phone'])): ?>
                    <a class="wg-btn wg-btn-gold" href="tel:<?= e((string) $listing['contact_phone']) ?>">
                        <?= e(L('اتصل الآن', 'Call Now')) ?>
                    </a>
                <?php endif; ?>
                <?php if (!empty($listing['contact_whatsapp'])): ?>
                    <?php $waNum = preg_replace('/\D+/', '', (string) $listing['contact_whatsapp']); ?>
                    <a class="wg-btn wg-btn-wa" target="_blank" rel="noopener"
                       href="https://wa.me/<?= e($waNum) ?>">
                        <?= e(L('واتساب', 'WhatsApp')) ?>
                    </a>
                <?php endif; ?>
                <a class="wg-btn wg-btn-ghost" href="#wgContactForm"><?= e(L('إرسال رسالة', 'Send a Message')) ?></a>

                <p class="wg-owner-meta">
                    <?= e(time_ago_ar($listing['published_at'] ?? null)) ?>
                    <?php if (!empty($listing['listing_code'])): ?>
                        · <?= e(L('رقم الإعلان', 'Listing No.')) ?> <?= e((string) $listing['listing_code']) ?>
                    <?php endif; ?>
                </p>

                <div class="wg-owner-actions">
                    <?php if ($currentUserId > 0): ?>
                        <form method="post" class="wg-inline-form">
                            <input type="hidden" name="action" value="toggle_fav">
                            <button type="submit" class="wg-mini-btn<?= $isFav ? ' is-active' : '' ?>">
                                <?= $isFav ? e(L('محفوظ', 'Saved')) : e(L('حفظ', 'Save')) ?>
                            </button>
                        </form>
                    <?php else: ?>
                        <a class="wg-mini-btn" href="auth/login.php"><?= e(L('حفظ', 'Save')) ?></a>
                    <?php endif; ?>
                    <button type="button" class="wg-mini-btn" id="wgShareBtn"><?= e(L('مشاركة', 'Share')) ?></button>
                    <a class="wg-mini-btn" href="report.php?listing_id=<?= (int) $listing['id'] ?>">
                        <?= e(L('إبلاغ', 'Report')) ?>
                    </a>
                </div>
            </section>

            <!-- 9. Per-property contact form -->
            <section class="wg-card wg-contact" id="wgContactForm">
                <h2><?= e(L('أريد التواصل بخصوص هذه الوحدة', 'I want to enquire about this unit')) ?></h2>
                <p class="wg-contact-unit">
                    <strong><?= e($title) ?></strong><br>
                    <?php if (!empty($listing['listing_code'])): ?>
                        <?= e(L('كود الوحدة', 'Unit code')) ?>: <?= e((string) $listing['listing_code']) ?> ·
                    <?php endif; ?>
                    <?= e($priceText) ?>
                </p>
                <form method="post" action="contact-lead.php">
                    <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                    <label>
                        <?= e(L('الاسم', 'Name')) ?>
                        <input type="text" name="name" required autocomplete="name">
                    </label>
                    <label>
                        <?= e(L('رقم التليفون', 'Phone Number')) ?>
                        <input type="tel" name="phone" required autocomplete="tel" inputmode="tel">
                    </label>
                    <button type="submit" class="wg-btn wg-btn-gold wg-btn-block">
                        <?= e(L('أريد التواصل بخصوص هذه الوحدة', 'I want to enquire about this unit')) ?>
                    </button>
                </form>
            </section>

        </aside>
    </div>
</main>

<script>
(function () {
    var main = document.getElementById('wgMainImage');
    if (main) {
        document.querySelectorAll('.wg-gallery .wg-thumb, .wg-gallery .gallery-thumb').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var src = btn.getAttribute('data-full') || btn.getAttribute('data-src');
                if (src) main.src = src;
                var match = src;
                document.querySelectorAll('.wg-gallery .wg-thumb, .wg-gallery .gallery-thumb').forEach(function (b) {
                    var bsrc = b.getAttribute('data-full') || b.getAttribute('data-src');
                    b.classList.toggle('is-active', bsrc === match);
                });
            });
        });
    }
    var share = document.getElementById('wgShareBtn');
    if (share) {
        share.addEventListener('click', function () {
            var url = window.location.href;
            if (navigator.share) { navigator.share({ url: url }).catch(function () {}); }
            else if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(function () {
                    share.textContent = <?= json_encode(L('تم نسخ الرابط', 'Link copied')) ?>;
                });
            }
        });
    }
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
