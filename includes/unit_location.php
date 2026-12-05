<?php
declare(strict_types=1);

/** Default map center: Zagazig. */
function unit_map_default_center(): array
{
    return ['lat' => 30.58768, 'lng' => 31.50200, 'zoom' => 13];
}

/** Ensure units have lat / lng / address_text columns (safe no-op if present). */
function ensure_units_location_columns(?PDO $pdo = null): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo = $pdo ?? db();
        $cols = [
            'lat' => 'DECIMAL(10,7) NULL DEFAULT NULL',
            'lng' => 'DECIMAL(10,7) NULL DEFAULT NULL',
            'address_text' => 'VARCHAR(255) NULL DEFAULT NULL',
        ];
        foreach ($cols as $name => $def) {
            $exists = $pdo->query('SHOW COLUMNS FROM units LIKE ' . $pdo->quote($name))->fetch();
            if (!$exists) {
                $pdo->exec("ALTER TABLE units ADD COLUMN `$name` $def");
            }
        }
        ensure_unit_media_table($pdo);
    } catch (Throwable $e) {
        // Host may block ALTER; forms still work without columns until migration runs.
    }
}

/** Gallery table for unit photos (cover + extras). */
function ensure_unit_media_table(?PDO $pdo = null): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        $pdo = $pdo ?? db();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS unit_media (
              id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              unit_id INT UNSIGNED NOT NULL,
              file_path VARCHAR(255) NOT NULL,
              media_type ENUM('image','video') NOT NULL DEFAULT 'image',
              sort_order INT NOT NULL DEFAULT 0,
              is_cover TINYINT(1) NOT NULL DEFAULT 0,
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              INDEX idx_unit_media_unit (unit_id),
              CONSTRAINT fk_unit_media_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    } catch (Throwable $e) {
        // FK may fail if units table engine differs; table may still exist.
        try {
            ($pdo ?? db())->exec(
                "CREATE TABLE IF NOT EXISTS unit_media (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  unit_id INT UNSIGNED NOT NULL,
                  file_path VARCHAR(255) NOT NULL,
                  media_type ENUM('image','video') NOT NULL DEFAULT 'image',
                  sort_order INT NOT NULL DEFAULT 0,
                  is_cover TINYINT(1) NOT NULL DEFAULT 0,
                  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  INDEX idx_unit_media_unit (unit_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Throwable $e2) {
        }
    }
}

function unit_media_url(?string $path): string
{
    if (!$path) {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, '/')) {
        return $path;
    }
    if (str_starts_with($path, 'assets/')) {
        return function_exists('asset') ? asset(substr($path, 7)) : url('/' . $path);
    }
    if (str_starts_with($path, 'uploads/')) {
        return defined('UPLOAD_URL') ? UPLOAD_URL . '/' . substr($path, 8) : url('/assets/' . $path);
    }
    return defined('UPLOAD_URL') ? UPLOAD_URL . '/' . ltrim($path, '/') : url('/assets/uploads/' . ltrim($path, '/'));
}

/** Save uploaded photos for a unit. Returns number saved. */
function save_unit_uploads(int $unitId, array $filesField, bool $firstIsCover = true): int
{
    ensure_unit_media_table();
    if ($unitId <= 0) {
        return 0;
    }
    if (empty($filesField['name']) || !is_array($filesField['name'])) {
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

    $pdo = db();
    $hasCover = false;
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM unit_media WHERE unit_id=? AND is_cover=1');
        $st->execute([$unitId]);
        $hasCover = ((int)$st->fetchColumn()) > 0;
    } catch (Throwable $e) {
    }

    $sortBase = 0;
    try {
        $st = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM unit_media WHERE unit_id=?');
        $st->execute([$unitId]);
        $sortBase = (int)$st->fetchColumn() + 1;
    } catch (Throwable $e) {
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
        $ext = strtolower(pathinfo((string)$filesField['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            continue;
        }
        $name = 'unit_' . $unitId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($tmp, UPLOAD_DIR . '/' . $name)) {
            continue;
        }
        $isCover = ($firstIsCover && !$hasCover && $saved === 0) ? 1 : 0;
        if ($isCover) {
            $hasCover = true;
        }
        $pdo->prepare('INSERT INTO unit_media (unit_id, file_path, is_cover, sort_order) VALUES (?, ?, ?, ?)')
            ->execute([$unitId, $name, $isCover, $sortBase + $saved]);
        $saved++;
    }
    return $saved;
}

/** Copy unit gallery into a listing when the listing has no photos yet. */
function copy_unit_media_to_listing(int $unitId, int $listingId): int
{
    if ($unitId <= 0 || $listingId <= 0) {
        return 0;
    }
    ensure_unit_media_table();
    $pdo = db();
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM listing_media WHERE listing_id=?');
        $st->execute([$listingId]);
        if ((int)$st->fetchColumn() > 0) {
            return 0;
        }
        $rows = $pdo->prepare('SELECT file_path, is_cover, sort_order FROM unit_media WHERE unit_id=? ORDER BY is_cover DESC, sort_order ASC, id ASC');
        $rows->execute([$unitId]);
        $copied = 0;
        $ins = $pdo->prepare('INSERT INTO listing_media (listing_id, file_path, is_cover, sort_order) VALUES (?, ?, ?, ?)');
        foreach ($rows->fetchAll() as $r) {
            $ins->execute([$listingId, $r['file_path'], (int)$r['is_cover'], (int)$r['sort_order']]);
            $copied++;
        }
        return $copied;
    } catch (Throwable $e) {
        return 0;
    }
}

function fetch_unit_media(int $unitId): array
{
    if ($unitId <= 0) {
        return [];
    }
    ensure_unit_media_table();
    try {
        $st = db()->prepare('SELECT * FROM unit_media WHERE unit_id=? ORDER BY is_cover DESC, sort_order ASC, id ASC');
        $st->execute([$unitId]);
        return $st->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/** Match free-text unit_type to property_types.id (fallback: first active type). */
function resolve_property_type_id_from_label(?string $label): int
{
    $label = trim((string)$label);
    try {
        $pdo = db();
        if ($label !== '') {
            $st = $pdo->prepare('SELECT id FROM property_types WHERE is_active=1 AND (name_ar=? OR name_en=? OR slug=?) LIMIT 1');
            $st->execute([$label, $label, strtolower($label)]);
            $id = (int)$st->fetchColumn();
            if ($id > 0) {
                return $id;
            }
            $st = $pdo->prepare('SELECT id FROM property_types WHERE is_active=1 AND (name_ar LIKE ? OR name_en LIKE ?) ORDER BY sort_order, id LIMIT 1');
            $like = '%' . $label . '%';
            $st->execute([$like, $like]);
            $id = (int)$st->fetchColumn();
            if ($id > 0) {
                return $id;
            }
        }
        return (int)$pdo->query('SELECT id FROM property_types WHERE is_active=1 ORDER BY sort_order, id LIMIT 1')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/** True when this unit already has at least one listing via properties. */
function unit_has_listing(int $unitId): bool
{
    if ($unitId <= 0) {
        return false;
    }
    try {
        $st = db()->prepare(
            'SELECT 1 FROM properties p
             JOIN listings l ON l.property_id=p.id
             WHERE p.unit_id=? LIMIT 1'
        );
        $st->execute([$unitId]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function render_unit_photos_field(bool $required = false): void
{
    $lang = current_lang();
    ?>
    <div class="field unit-photos-field" style="grid-column:1/-1">
      <label><?= e($lang === 'ar' ? 'صور الوحدة / الجالري' : 'Unit photos / gallery') ?><?= $required ? ' *' : '' ?></label>
      <p class="muted" style="margin:4px 0 8px;font-size:.9rem">
        <?= e($lang === 'ar'
          ? 'ارفع صورة أو أكثر (JPG / PNG / WebP). ترتيب الظهور = ترتيب الرفع: أول صورة تختارها هي الغلاف وتظهر أولًا.'
          : 'Upload one or more photos (JPG / PNG / WebP). Display order = upload order: the first file you pick is the cover and appears first.') ?>
      </p>
      <input class="input" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple<?= $required ? ' required' : '' ?>>
    </div>
    <?php
}

function parse_lat_lng_from_post(?array $src = null): array
{
    $src = $src ?? $_POST;
    $lat = isset($src['lat']) && $src['lat'] !== '' ? (float)$src['lat'] : null;
    $lng = isset($src['lng']) && $src['lng'] !== '' ? (float)$src['lng'] : null;
    if ($lat !== null && ($lat < -90 || $lat > 90)) {
        $lat = null;
    }
    if ($lng !== null && ($lng < -180 || $lng > 180)) {
        $lng = null;
    }
    if ($lat === null || $lng === null) {
        return [null, null];
    }
    return [$lat, $lng];
}

/**
 * Interactive Leaflet picker (OpenStreetMap — free, no API key).
 * Expects hidden inputs name="lat" and name="lng", optional address_text.
 */
function render_unit_map_picker(?float $lat = null, ?float $lng = null, ?string $address = null, array $opts = []): void
{
    $lang = current_lang();
    $id = $opts['id'] ?? 'unitMapPicker';
    $required = !empty($opts['required']);
    $center = unit_map_default_center();
    $hasPoint = $lat !== null && $lng !== null;
    ?>
    <div class="unit-map-picker" data-unit-map-picker="<?= e($id) ?>"
         data-lat="<?= $hasPoint ? e((string)$lat) : '' ?>"
         data-lng="<?= $hasPoint ? e((string)$lng) : '' ?>"
         data-default-lat="<?= e((string)$center['lat']) ?>"
         data-default-lng="<?= e((string)$center['lng']) ?>"
         data-zoom="<?= (int)$center['zoom'] ?>"
         data-lang="<?= e($lang) ?>">
      <div class="field" style="grid-column:1/-1;margin:0">
        <label><?= e($lang === 'ar' ? 'موقع الوحدة على الخريطة' : 'Unit location on the map') ?><?= $required ? ' *' : '' ?></label>
        <p class="muted" style="margin:4px 0 8px;font-size:.9rem">
          <?= e($lang === 'ar'
            ? 'ابحث عن العنوان أو انقر على الخريطة لوضع الدبوس. الخريطة مجانية (OpenStreetMap).'
            : 'Search an address or click the map to drop a pin. Free map (OpenStreetMap).') ?>
        </p>
        <div class="unit-map-search">
          <input type="search" class="input unit-map-search-input" placeholder="<?= e($lang === 'ar' ? 'ابحث: شارع، منطقة، معلم…' : 'Search: street, area, landmark…') ?>" autocomplete="off">
          <button type="button" class="btn btn-outline btn-sm unit-map-search-btn"><?= e($lang === 'ar' ? 'بحث' : 'Search') ?></button>
        </div>
        <ul class="unit-map-search-results" hidden></ul>
        <div class="unit-map-canvas" id="<?= e($id) ?>" role="application" aria-label="<?= e($lang === 'ar' ? 'خريطة اختيار الموقع' : 'Location picker map') ?>"></div>
        <div class="unit-map-coords muted">
          <span class="unit-map-coords-label"><?= $hasPoint
            ? e(sprintf($lang === 'ar' ? 'الإحداثيات: %s، %s' : 'Coordinates: %s, %s', number_format($lat, 5), number_format($lng, 5)))
            : e($lang === 'ar' ? 'لم يُحدد موقع بعد — انقر على الخريطة' : 'No pin yet — click the map') ?></span>
          <button type="button" class="btn btn-outline btn-sm unit-map-clear"<?= $hasPoint ? '' : ' hidden' ?>><?= e($lang === 'ar' ? 'مسح الموقع' : 'Clear') ?></button>
        </div>
        <input type="hidden" name="lat" class="unit-map-lat" value="<?= $hasPoint ? e((string)$lat) : '' ?>"<?= $required ? ' required' : '' ?>>
        <input type="hidden" name="lng" class="unit-map-lng" value="<?= $hasPoint ? e((string)$lng) : '' ?>"<?= $required ? ' required' : '' ?>>
      </div>
      <div class="field" style="grid-column:1/-1;margin:0">
        <label><?= e($lang === 'ar' ? 'وصف الموقع (اختياري)' : 'Location note (optional)') ?></label>
        <input class="input unit-map-address" name="address_text" value="<?= e($address ?? '') ?>" placeholder="<?= e($lang === 'ar' ? 'مثال: أمام مدرسة المعلمين — شارع الجمهورية' : 'e.g. Facing Moallemin school — Gomhoria St.') ?>">
      </div>
    </div>
    <?php
    unit_map_assets_once();
}

/** Read-only map for visitors on listing / unit pages. */
function render_unit_map_viewer(?float $lat, ?float $lng, string $title = '', array $opts = []): void
{
    if ($lat === null || $lng === null) {
        return;
    }
    $lang = current_lang();
    $id = $opts['id'] ?? 'unitMapView';
    $gmaps = 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng);
    $osm = 'https://www.openstreetmap.org/?mlat=' . rawurlencode((string)$lat) . '&mlon=' . rawurlencode((string)$lng) . '#map=16/' . rawurlencode((string)$lat) . '/' . rawurlencode((string)$lng);
    ?>
    <section class="wg-card unit-map-viewer" data-unit-map-viewer="<?= e($id) ?>"
             data-lat="<?= e((string)$lat) ?>" data-lng="<?= e((string)$lng) ?>" data-title="<?= e($title) ?>">
      <h2><?= e($lang === 'ar' ? 'موقع الوحدة' : 'Unit location') ?></h2>
      <div class="unit-map-canvas unit-map-canvas--view" id="<?= e($id) ?>" role="img" aria-label="<?= e($title !== '' ? $title : ($lang === 'ar' ? 'خريطة الموقع' : 'Location map')) ?>"></div>
      <div class="unit-map-actions">
        <a class="btn btn-outline btn-sm" href="<?= e($gmaps) ?>" target="_blank" rel="noopener"><?= e($lang === 'ar' ? 'فتح في خرائط جوجل' : 'Open in Google Maps') ?></a>
        <a class="btn btn-outline btn-sm" href="<?= e($osm) ?>" target="_blank" rel="noopener"><?= e($lang === 'ar' ? 'فتح في OpenStreetMap' : 'Open in OpenStreetMap') ?></a>
      </div>
      <p class="muted" style="margin:8px 0 0;font-size:.85rem">© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a></p>
    </section>
    <?php
    unit_map_assets_once();
}

function unit_map_assets_once(): void
{
    static $printed = false;
    if ($printed) {
        return;
    }
    $printed = true;
    ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
    <script src="<?= e(asset('js/unit-map.js')) ?>" defer></script>
    <?php
}
