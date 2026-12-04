<?php
declare(strict_types=1);

function listing_cover_url(?string $path): string
{
    if (!$path) {
        return '';
    }
    return UPLOAD_URL . '/' . ltrim($path, '/');
}

function fetch_published_listings_sql(): string
{
    return "SELECT l.*, p.rooms, p.bathrooms, p.area_sqm, p.lat, p.lng, p.finishing, p.property_type_id, p.area_id,
                   a.name_ar AS area_ar, a.name_en AS area_en,
                   t.name_ar AS type_ar, t.name_en AS type_en,
                   (SELECT file_path FROM listing_media m WHERE m.listing_id=l.id ORDER BY is_cover DESC, sort_order LIMIT 1) AS cover
            FROM listings l
            JOIN properties p ON p.id = l.property_id
            LEFT JOIN areas a ON a.id = p.area_id
            JOIN property_types t ON t.id = p.property_type_id
            WHERE l.status='published'";
}

function active_banners(string $placement = 'home_hero'): array
{
    try {
        $stmt = db()->prepare("SELECT * FROM banners
            WHERE is_active=1 AND status='approved' AND placement=?
              AND (starts_at IS NULL OR starts_at <= NOW())
              AND (ends_at IS NULL OR ends_at >= NOW())
            ORDER BY sort_order, id DESC");
        $stmt->execute([$placement]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function banner_placements(): array
{
    return [
        'topbar' => ['label_ar' => 'الشريط العلوي', 'price' => 600],
        'homepage' => ['label_ar' => 'الصفحة الرئيسية', 'price' => 500],
        'search_top' => ['label_ar' => 'أعلى نتائج البحث', 'price' => 450],
        'listing_detail' => ['label_ar' => 'صفحة العقار', 'price' => 400],
        'search_inline' => ['label_ar' => 'داخل نتائج البحث', 'price' => 350],
        'category_top' => ['label_ar' => 'أعلى صفحات الأقسام', 'price' => 300],
        'sidebar' => ['label_ar' => 'الشريط الجانبي', 'price' => 250],
        'footer' => ['label_ar' => 'أسفل الصفحة', 'price' => 150],
    ];
}

function banner_packages(): array
{
    return [
        'starter' => ['label_ar' => 'البداية', 'price' => 350],
        'silver' => ['label_ar' => 'الفضية', 'price' => 900],
        'gold' => ['label_ar' => 'الذهبية', 'price' => 1500],
        'partner' => ['label_ar' => 'شريك الزقازيق', 'price' => 3000],
    ];
}

function banner_image_url(?string $path): string
{
    $p = trim((string)$path);
    if ($p === '') {
        return '';
    }
    if (str_starts_with($p, 'http') || str_starts_with($p, '/')) {
        return $p;
    }
    return UPLOAD_URL . '/' . ltrim($p, '/');
}

function render_banners(string $placement, string $extraClass = ''): void
{
    $list = active_banners($placement);
    if (!$list) {
        return;
    }
    echo '<div class="paid-banners paid-banners--' . e($placement) . ($extraClass !== '' ? ' ' . e($extraClass) : '') . '">';
    foreach ($list as $b) {
        $img = banner_image_url($b['image_path'] ?? '');
        $url = trim((string)($b['link_url'] ?? ''));
        $title = (string)($b['title_ar'] ?? '');
        echo '<div class="paid-banner"><span class="ad-badge">إعلان</span>';
        if ($url !== '') {
            echo '<a class="paid-banner-link" href="' . e($url) . '" target="_blank" rel="noopener">';
        }
        if ($img !== '') {
            echo '<img src="' . e($img) . '" alt="' . e($title) . '" loading="lazy">';
        } else {
            echo '<span class="paid-banner-title">' . e($title) . '</span>';
        }
        if ($url !== '') {
            echo '</a>';
        }
        echo '</div>';
    }
    echo '</div>';
}

function save_listing_uploads(int $listingId, array $filesField, bool $firstIsCover = true): int
{
    if (empty($filesField['name']) || !is_array($filesField['name'])) {
        // single file shape
        if (!empty($filesField['tmp_name']) && is_uploaded_file($filesField['tmp_name'])) {
            $filesField = [
                'name' => [$filesField['name']],
                'tmp_name' => [$filesField['tmp_name']],
                'error' => [$filesField['error'] ?? 0],
            ];
        } else {
            return 0;
        }
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $saved = 0;
    $count = count($filesField['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        $tmp = $filesField['tmp_name'][$i];
        if (!is_uploaded_file($tmp)) {
            continue;
        }
        $ext = strtolower(pathinfo($filesField['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            continue;
        }
        $name = 'listing_' . $listingId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($tmp, UPLOAD_DIR . '/' . $name)) {
            continue;
        }
        $isCover = ($firstIsCover && $saved === 0) ? 1 : 0;
        db()->prepare('INSERT INTO listing_media (listing_id, file_path, is_cover, sort_order) VALUES (?, ?, ?, ?)')
            ->execute([$listingId, $name, $isCover, $saved]);
        $saved++;
    }
    return $saved;
}

/**
 * Simple duplicate candidates by area + type + similar area_sqm ±15% + similar rooms
 */
function find_duplicate_candidates(int $propertyId, int $limit = 20): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM properties WHERE id=?');
    $stmt->execute([$propertyId]);
    $p = $stmt->fetch();
    if (!$p) {
        return [];
    }

    $sql = "SELECT p.*, t.name_ar AS type_ar, a.name_ar AS area_ar,
                   (SELECT COUNT(*) FROM listings l WHERE l.property_id=p.id) AS listings_count
            FROM properties p
            JOIN property_types t ON t.id=p.property_type_id
            LEFT JOIN areas a ON a.id=p.area_id
            WHERE p.id <> ? AND p.status='active'";
    $params = [$propertyId];

    if ($p['area_id']) {
        $sql .= ' AND p.area_id = ?';
        $params[] = $p['area_id'];
    }
    $sql .= ' AND p.property_type_id = ?';
    $params[] = $p['property_type_id'];

    if ($p['area_sqm']) {
        $sql .= ' AND p.area_sqm BETWEEN ? AND ?';
        $params[] = (float)$p['area_sqm'] * 0.85;
        $params[] = (float)$p['area_sqm'] * 1.15;
    }
    if ($p['rooms'] !== null) {
        $sql .= ' AND (p.rooms IS NULL OR p.rooms BETWEEN ? AND ?)';
        $params[] = max(0, (int)$p['rooms'] - 1);
        $params[] = (int)$p['rooms'] + 1;
    }
    $sql .= ' ORDER BY p.updated_at DESC LIMIT ' . (int)$limit;

    $q = $pdo->prepare($sql);
    $q->execute($params);
    return $q->fetchAll();
}

function merge_properties(int $keepId, int $mergeId, int $adminId): bool
{
    if ($keepId === $mergeId) {
        return false;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE listings SET property_id=? WHERE property_id=?')->execute([$keepId, $mergeId]);
        $pdo->prepare('UPDATE price_history SET property_id=? WHERE property_id=?')->execute([$keepId, $mergeId]);
        $pdo->prepare('UPDATE reports SET property_id=? WHERE property_id=?')->execute([$keepId, $mergeId]);
        $pdo->prepare("UPDATE properties SET status='merged', merged_into_id=? WHERE id=?")->execute([$keepId, $mergeId]);
        $pdo->prepare('INSERT INTO listing_status_log (listing_id, old_status, new_status, changed_by, note)
                       SELECT id, status, status, ?, ? FROM listings WHERE property_id=? LIMIT 1')
            ->execute([$adminId, 'property merge #' . $mergeId . ' → #' . $keepId, $keepId]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        return false;
    }
}

function area_market_stats(?int $areaId = null, string $deal = 'sale'): array
{
    $sql = "SELECT a.id, a.name_ar, a.name_en,
                   COUNT(l.id) AS listings_count,
                   ROUND(AVG(l.price)) AS avg_price,
                   MIN(l.price) AS min_price,
                   MAX(l.price) AS max_price,
                   ROUND(AVG(p.area_sqm),1) AS avg_sqm,
                   ROUND(AVG(l.price / NULLIF(p.area_sqm,0))) AS avg_price_per_sqm
            FROM areas a
            LEFT JOIN properties p ON p.area_id=a.id AND p.status='active'
            LEFT JOIN listings l ON l.property_id=p.id AND l.status='published' AND l.deal_type=?
            WHERE a.is_active=1 AND a.kind IN ('official','market')";
    $params = [$deal];
    if ($areaId) {
        $sql .= ' AND a.id=?';
        $params[] = $areaId;
    }
    $sql .= ' GROUP BY a.id, a.name_ar, a.name_en HAVING listings_count > 0 ORDER BY listings_count DESC, a.name_ar';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Estimate value from similar published listings (median-ish average of close comps)
 */
function estimate_property_value(array $input): array
{
    $deal = ($input['deal_type'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
    $typeId = (int)($input['property_type_id'] ?? 0);
    $areaId = (int)($input['area_id'] ?? 0);
    $sqm = (float)($input['area_sqm'] ?? 0);
    $rooms = isset($input['rooms']) && $input['rooms'] !== '' ? (int)$input['rooms'] : null;

    $sql = "SELECT l.price, p.area_sqm, p.rooms, a.name_ar AS area_ar, l.title_ar
            FROM listings l
            JOIN properties p ON p.id=l.property_id
            LEFT JOIN areas a ON a.id=p.area_id
            WHERE l.status='published' AND l.deal_type=?";
    $params = [$deal];

    if ($typeId > 0) {
        $sql .= ' AND p.property_type_id=?';
        $params[] = $typeId;
    }
    if ($areaId > 0) {
        $sql .= ' AND p.area_id=?';
        $params[] = $areaId;
    }
    if ($sqm > 0) {
        $sql .= ' AND p.area_sqm BETWEEN ? AND ?';
        $params[] = $sqm * 0.75;
        $params[] = $sqm * 1.25;
    }
    if ($rooms !== null) {
        $sql .= ' AND (p.rooms IS NULL OR p.rooms BETWEEN ? AND ?)';
        $params[] = max(0, $rooms - 1);
        $params[] = $rooms + 1;
    }
    $sql .= ' ORDER BY l.published_at DESC LIMIT 40';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $comps = $stmt->fetchAll();

    if (!$comps) {
        // broaden: same type only
        $stmt = db()->prepare("SELECT l.price, p.area_sqm, p.rooms, a.name_ar AS area_ar, l.title_ar
            FROM listings l JOIN properties p ON p.id=l.property_id
            LEFT JOIN areas a ON a.id=p.area_id
            WHERE l.status='published' AND l.deal_type=? AND p.property_type_id=?
            ORDER BY l.published_at DESC LIMIT 25");
        $stmt->execute([$deal, $typeId ?: 1]);
        $comps = $stmt->fetchAll();
    }

    if (!$comps) {
        return [
            'ok' => false,
            'message' => 'insufficient_data',
            'estimate' => null,
            'range_low' => null,
            'range_high' => null,
            'comps' => [],
            'method' => 'none',
        ];
    }

    $prices = array_map(static fn($c) => (float)$c['price'], $comps);
    sort($prices);
    $n = count($prices);
    $median = $n % 2 ? $prices[(int)floor($n / 2)] : (($prices[$n / 2 - 1] + $prices[$n / 2]) / 2);
    $avg = array_sum($prices) / $n;

    // Prefer price/sqm if we have sqm
    $pps = [];
    foreach ($comps as $c) {
        if (!empty($c['area_sqm']) && (float)$c['area_sqm'] > 0) {
            $pps[] = (float)$c['price'] / (float)$c['area_sqm'];
        }
    }
    $method = 'median_price';
    $estimate = $median;
    if ($sqm > 0 && count($pps) >= 3) {
        sort($pps);
        $pn = count($pps);
        $medPps = $pn % 2 ? $pps[(int)floor($pn / 2)] : (($pps[$pn / 2 - 1] + $pps[$pn / 2]) / 2);
        $estimate = $medPps * $sqm;
        $method = 'median_price_per_sqm';
    }

    return [
        'ok' => true,
        'message' => 'ok',
        'estimate' => round($estimate),
        'range_low' => round($estimate * 0.9),
        'range_high' => round($estimate * 1.1),
        'avg' => round($avg),
        'comps_count' => $n,
        'comps' => array_slice($comps, 0, 8),
        'method' => $method,
        'disclaimer' => true,
    ];
}
