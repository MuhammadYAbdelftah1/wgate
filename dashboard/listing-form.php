<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_publisher();

$user = auth_user();
$lang = current_lang();
$types = $areas = [];
$error = '';

try {
    $pdo = db();
    $types = $pdo->query('SELECT id, name_ar, name_en FROM property_types WHERE is_active=1 ORDER BY sort_order')->fetchAll();
    $areas = $pdo->query('SELECT id, name_ar, name_en FROM areas WHERE is_active=1 ORDER BY kind, sort_order')->fetchAll();
} catch (Throwable $e) {
    $error = $lang === 'ar' ? 'قاعدة البيانات غير جاهزة' : 'Database not ready';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    require_post_csrf();
    try {
        $pdo = db();
        $pdo->beginTransaction();

        $propertyCode = generate_code('PR');
        $listingCode = generate_code('LS');
        $deal = ($_POST['deal_type'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
        $price = (float)($_POST['price'] ?? 0);
        $typeId = (int)($_POST['property_type_id'] ?? 0);
        $areaId = (int)($_POST['area_id'] ?? 0) ?: null;
        $unitId = (int)($_POST['unit_id'] ?? 0) ?: null;

        $stmt = $pdo->prepare('INSERT INTO properties (property_code, owner_user_id, area_id, unit_id, property_type_id, title_ar, title_en, description_ar, description_en, area_sqm, rooms, bathrooms, floor_no, has_elevator, finishing, lat, lng, reception_pieces, frontage_m, is_furnished) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $propertyCode,
            (int)$user['id'],
            $areaId,
            $unitId,
            $typeId,
            trim($_POST['title_ar'] ?? ''),
            trim($_POST['title_en'] ?? '') ?: null,
            trim($_POST['description_ar'] ?? ''),
            trim($_POST['description_en'] ?? '') ?: null,
            $_POST['area_sqm'] !== '' ? (float)$_POST['area_sqm'] : null,
            $_POST['rooms'] !== '' ? (int)$_POST['rooms'] : null,
            $_POST['bathrooms'] !== '' ? (int)$_POST['bathrooms'] : null,
            $_POST['floor_no'] !== '' ? (int)$_POST['floor_no'] : null,
            !empty($_POST['has_elevator']) ? 1 : 0,
            $_POST['finishing'] ?? 'unknown',
            ($_POST['reception_pieces'] ?? '') !== '' ? (int)$_POST['reception_pieces'] : null,
            ($_POST['frontage_m'] ?? '') !== '' ? (float)$_POST['frontage_m'] : null,
            ($_POST['is_furnished'] ?? '') !== '' ? (int)$_POST['is_furnished'] : null,
            $_POST['lat'] !== '' ? (float)$_POST['lat'] : null,
            $_POST['lng'] !== '' ? (float)$_POST['lng'] : null,
        ]);
        $propertyId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO listings (listing_code, property_id, publisher_user_id, deal_type, price, rent_period, title_ar, title_en, description_ar, description_en, status, contact_phone, contact_whatsapp)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $listingCode,
            $propertyId,
            (int)$user['id'],
            $deal,
            $price,
            $deal === 'rent' ? ($_POST['rent_period'] ?? 'month') : 'none',
            trim($_POST['title_ar'] ?? ''),
            trim($_POST['title_en'] ?? '') ?: null,
            trim($_POST['description_ar'] ?? ''),
            trim($_POST['description_en'] ?? '') ?: null,
            'pending',
            trim($_POST['contact_phone'] ?? '') ?: ($user['phone'] ?? null),
            trim($_POST['contact_whatsapp'] ?? '') ?: null,
        ]);
        $listingId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO price_history (property_id, listing_id, price, deal_type, note) VALUES (?, ?, ?, ?, ?)')
            ->execute([$propertyId, $listingId, $price, $deal, 'إنشاء إعلان']);
        $pdo->prepare('INSERT INTO listing_status_log (listing_id, old_status, new_status, changed_by, note) VALUES (?, NULL, ?, ?, ?)')
            ->execute([$listingId, 'pending', (int)$user['id'], 'created']);

        if (!empty($_FILES['photos'])) {
            save_listing_uploads($listingId, $_FILES['photos'], true);
        }

        $pdo->commit();
        flash('success', $lang === 'ar' ? 'تم إرسال الإعلان للمراجعة' : 'Listing submitted for review');
        redirect('/dashboard/listings.php');
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $lang === 'ar' ? 'تعذر الحفظ: تأكد من البيانات' : 'Could not save — check fields';
    }
}

$pageTitle = t('dash_add_listing');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('dash_add_listing')) ?></h1>
    <p class="muted"><?= e($lang === 'ar' ? 'العقار يُحفظ ككيان دائم، والإعلان يمر بمراجعة الإدارة قبل النشر.' : 'Property is stored permanently; the listing awaits admin review.') ?></p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="auth-card" style="width:100%;max-width:860px;display:grid;gap:14px;grid-template-columns:1fr 1fr">
      <?= csrf_field() ?>
      <div class="field" style="grid-column:1/-1">
        <label><?= e($lang === 'ar' ? 'عنوان الإعلان (عربي)' : 'Title (AR)') ?></label>
        <input class="input" name="title_ar" required>
      </div>
      <div class="field" style="grid-column:1/-1">
        <label><?= e($lang === 'ar' ? 'العنوان بالإنجليزية (اختياري)' : 'Title (EN optional)') ?></label>
        <input class="input" name="title_en">
      </div>
      <div class="field">
        <label><?= e(t('sale')) ?> / <?= e(t('rent')) ?></label>
        <select class="select" name="deal_type">
          <option value="sale"><?= e(t('sale')) ?></option>
          <option value="rent"><?= e(t('rent')) ?></option>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('price')) ?></label>
        <input class="input" type="number" name="price" min="1" required>
      </div>
      <div class="field">
        <label><?= e(t('type')) ?></label>
        <select class="select" name="property_type_id" required>
          <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t['id'] ?>"><?= e($lang === 'en' ? $t['name_en'] : $t['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('location')) ?></label>
        <select class="select" name="area_id" id="areaSelect">
          <option value=""><?= e(t('any')) ?></option>
          <?php foreach ($areas as $a): ?>
            <option value="<?= (int)$a['id'] ?>"><?= e($lang === 'en' ? $a['name_en'] : $a['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label><?= e(t('unit')) ?></label>
        <select class="select" name="unit_id" id="unitSelect">
          <option value=""><?= e($lang === 'ar' ? 'اختر المنطقة أولًا' : 'Pick area first') ?></option>
        </select>
      </div>
      <div class="field"><label><?= e(t('rooms')) ?></label><input class="input" type="number" name="rooms" min="0"></div>
      <div class="field"><label><?= e(t('baths')) ?></label><input class="input" type="number" name="bathrooms" min="0"></div>
      <div class="field"><label><?= e(t('area_sqm')) ?></label><input class="input" type="number" step="0.01" name="area_sqm"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'الدور' : 'Floor') ?></label><input class="input" type="number" name="floor_no"></div>
      <div class="field">
        <label><?= e($lang === 'ar' ? 'التشطيب' : 'Finishing') ?></label>
        <select class="select" name="finishing">
          <option value="semi"><?= e(t('finish_semi')) ?></option>
              <option value="standard" <?= ($finishing ?? 'unknown') === 'standard' ? 'selected' : '' ?>><?= e(t('finish_standard')) ?></option>
          <option value="lux"><?= e(t('finish_lux')) ?></option>
        </select>
          <div class="field">
            <label class="lbl"><?= e(t('reception_pieces')) ?></label>
            <input class="input" type="number" name="reception_pieces" min="0" max="20" step="1" value="<?= e((string)($_POST['reception_pieces'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('frontage')) ?> (<?= e(t('meters')) ?>)</label>
            <input class="input" type="number" name="frontage_m" min="0" step="0.1" value="<?= e((string)($_POST['frontage_m'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('furnishing')) ?></label>
            <select name="is_furnished">
              <option value=""><?= e(t('not_specified')) ?></option>
              <option value="1" <?= (($_POST['is_furnished'] ?? '') === '1') ? 'selected' : '' ?>><?= e(t('furnished')) ?></option>
              <option value="0" <?= (($_POST['is_furnished'] ?? '') === '0') ? 'selected' : '' ?>><?= e(t('unfurnished')) ?></option>
            </select>
          </div>
      </div>
      <div class="field">
        <label><input type="checkbox" name="has_elevator" value="1"> <?= e($lang === 'ar' ? 'أسانسير' : 'Elevator') ?></label>
      </div>
      <div style="grid-column:1/-1"><?php render_unit_map_picker(); ?></div>
      <div class="field"><label><?= e(t('phone')) ?></label><input class="input" name="contact_phone" value="<?= e($user['phone'] ?? '') ?>"></div>
      <div class="field"><label>WhatsApp</label><input class="input" name="contact_whatsapp"></div>
      <div class="field" style="grid-column:1/-1">
        <label><?= e($lang === 'ar' ? 'الوصف' : 'Description') ?></label>
        <textarea class="textarea" name="description_ar"></textarea>
      </div>
      <div class="field" style="grid-column:1/-1">
        <label><?= e($lang === 'ar' ? 'صور العقار (متعددة)' : 'Property photos (multiple)') ?></label>
        <p class="muted" style="margin:0 0 6px;font-size:.9rem"><?= e($lang === 'ar' ? 'أول صورة تختارها هي الغلاف وتظهر أولًا في الجالري.' : 'The first file you pick is the cover and appears first in the gallery.') ?></p>
        <input class="input" type="file" name="photos[]" accept="image/*" multiple>
      </div>
      <div style="grid-column:1/-1">
        <button class="btn btn-primary" type="submit"><?= e(t('submit')) ?></button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  const area = document.getElementById('areaSelect');
  const unit = document.getElementById('unitSelect');
  if (!area || !unit) return;
  let cache = [];
  const load = async () => {
    unit.innerHTML = '<option value=""><?= e($lang === 'ar' ? 'جاري التحميل…' : 'Loading…') ?></option>';
    const id = area.value;
    cache = [];
    if (!id) {
      unit.innerHTML = '<option value=""><?= e($lang === 'ar' ? 'اختر المنطقة أولًا' : 'Pick area first') ?></option>';
      return;
    }
    try {
      const res = await fetch('<?= e(url('/api/units.php')) ?>?area_id=' + encodeURIComponent(id));
      cache = await res.json();
      unit.innerHTML = '<option value=""><?= e(t('any')) ?></option>';
      cache.forEach((r) => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.name;
        unit.appendChild(opt);
      });
    } catch (e) {
      unit.innerHTML = '<option value=""><?= e(t('any')) ?></option>';
    }
  };
  const applyUnit = () => {
    const row = cache.find((r) => String(r.id) === String(unit.value));
    if (!row) return;
    const setIfEmpty = (name, val) => {
      const el = document.querySelector(`[name="${name}"]`);
      if (!el || val === null || val === undefined || val === '') return;
      if (el.type === 'checkbox') { el.checked = !!val; return; }
      if (!el.value) el.value = val;
    };
    setIfEmpty('area_sqm', row.area_sqm);
    setIfEmpty('rooms', row.rooms);
    setIfEmpty('bathrooms', row.bathrooms);
    setIfEmpty('floor_no', row.floor_no);
    setIfEmpty('finishing', row.finishing);
    setIfEmpty('price', row.price_from);
    const elev = document.querySelector('[name="has_elevator"]');
    if (elev && row.has_elevator) elev.checked = true;
    const latEl = document.querySelector('.unit-map-lat');
    const lngEl = document.querySelector('.unit-map-lng');
    const addrEl = document.querySelector('.unit-map-address');
    if (latEl && lngEl && row.lat != null && row.lng != null) {
      latEl.value = row.lat;
      lngEl.value = row.lng;
      const picker = document.querySelector('[data-unit-map-picker]');
      if (picker) {
        picker.dataset.lat = String(row.lat);
        picker.dataset.lng = String(row.lng);
      }
      if (addrEl && row.address_text && !addrEl.value) addrEl.value = row.address_text;
    }
  };
  area.addEventListener('change', load);
  unit.addEventListener('change', applyUnit);
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
