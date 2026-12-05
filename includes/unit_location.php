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
    } catch (Throwable $e) {
        // Host may block ALTER; forms still work without columns until migration runs.
    }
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
