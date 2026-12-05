<?php
declare(strict_types=1);
/**
 * Unified guided flow: Area → Property type → Unit → Listing
 * Entry for publishers + admin from listings or units screens.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_publisher();

$user = auth_user();
$uid = (int)$user['id'];
$lang = current_lang();
$pdo = db();
$isAdmin = is_admin_user($user);
$canAreas = $isAdmin && can('areas.manage');
$canTypes = $isAdmin && can('types.manage');

$returns = [
    'admin_listings' => '/admin/listings.php',
    'admin_units' => '/admin/units.php',
    'dash_listings' => '/dashboard/listings.php',
    'dash_units' => '/dashboard/units.php',
    'admin_home' => '/admin/index.php',
    'dash_home' => '/dashboard/index.php',
];

if (!isset($_SESSION['add_flow']) || !is_array($_SESSION['add_flow'])) {
    $_SESSION['add_flow'] = [];
}
$flow = &$_SESSION['add_flow'];

$goal = $_GET['goal'] ?? ($flow['goal'] ?? 'listing');
if (!in_array($goal, ['listing', 'unit'], true)) {
    $goal = 'listing';
}
$flow['goal'] = $goal;

$returnKey = $_GET['return'] ?? ($flow['return'] ?? ($isAdmin ? 'admin_listings' : 'dash_listings'));
if (!isset($returns[$returnKey])) {
    $returnKey = $isAdmin ? 'admin_listings' : 'dash_listings';
}
$flow['return'] = $returnKey;
$returnUrl = $returns[$returnKey];

if (isset($_GET['reset'])) {
    $_SESSION['add_flow'] = ['goal' => $goal, 'return' => $returnKey];
    $flow = &$_SESSION['add_flow'];
    $qs = 'goal=' . urlencode($goal) . '&return=' . urlencode($returnKey);
    if (!empty($_GET['area_id'])) {
        $qs .= '&area_id=' . (int)$_GET['area_id'];
    }
    if (!empty($_GET['unit_id'])) {
        $qs .= '&unit_id=' . (int)$_GET['unit_id'];
    }
    redirect('/dashboard/add-flow.php?' . $qs);
}

if (!empty($_GET['unit_id']) && empty($flow['unit_id'])) {
    $seedUnit = (int)$_GET['unit_id'];
    if ($seedUnit > 0) {
        try {
            $st = $pdo->prepare('SELECT * FROM units WHERE id=? AND is_active=1');
            $st->execute([$seedUnit]);
            $seed = $st->fetch();
            if ($seed) {
                $flow['area_id'] = (int)$seed['area_id'];
                $flow['unit_id'] = $seedUnit;
                $flow['type_id'] = resolve_property_type_id_from_label($seed['unit_type'] ?? null);
                $flow['goal'] = 'listing';
                $goal = 'listing';
                $flow['step'] = 4;
            }
        } catch (Throwable $e) {
        }
    }
}

if (!empty($_GET['area_id']) && empty($flow['area_id'])) {
    $seedArea = (int)$_GET['area_id'];
    if ($seedArea > 0) {
        $flow['area_id'] = $seedArea;
        $flow['step'] = 2;
    }
}

$maxStep = $goal === 'unit' ? 3 : 4;
$step = (int)($_GET['step'] ?? ($flow['step'] ?? 1));
if ($step < 1) {
    $step = 1;
}
if ($step > $maxStep) {
    $step = $maxStep;
}

// Gate steps by progress
if ($step >= 2 && empty($flow['area_id'])) {
    $step = 1;
}
if ($step >= 3 && empty($flow['type_id'])) {
    $step = 2;
}
if ($step >= 4 && empty($flow['unit_id'])) {
    $step = 3;
}
$flow['step'] = $step;

$error = '';
$districts = [];
$areas = [];
$types = [];
$units = [];

try {
    $districts = $pdo->query('SELECT id, name_ar, name_en FROM districts ORDER BY sort_order, id')->fetchAll();
    $areas = $pdo->query('SELECT id, name_ar, name_en FROM areas WHERE is_active=1 ORDER BY sort_order, name_ar')->fetchAll();
    $types = $pdo->query('SELECT id, name_ar, name_en FROM property_types WHERE is_active=1 ORDER BY sort_order, id')->fetchAll();
    if (!empty($flow['area_id'])) {
        $usql = 'SELECT id, name_ar, name_en, unit_type, area_sqm, rooms, bathrooms, floor_no, finishing, has_elevator, price_from
                 FROM units WHERE area_id=? AND is_active=1';
        $uparams = [(int)$flow['area_id']];
        if (!$isAdmin) {
            $usql .= ' AND owner_user_id=?';
            $uparams[] = $uid;
        }
        $usql .= ' ORDER BY sort_order, name_ar';
        $ust = $pdo->prepare($usql);
        $ust->execute($uparams);
        $units = $ust->fetchAll();
    }
} catch (Throwable $e) {
    $error = $lang === 'ar' ? 'تعذر تحميل البيانات' : 'Could not load data';
}

$selectedArea = null;
$selectedType = null;
$selectedUnit = null;
foreach ($areas as $a) {
    if ((int)$a['id'] === (int)($flow['area_id'] ?? 0)) {
        $selectedArea = $a;
        break;
    }
}
foreach ($types as $t) {
    if ((int)$t['id'] === (int)($flow['type_id'] ?? 0)) {
        $selectedType = $t;
        break;
    }
}
foreach ($units as $u) {
    if ((int)$u['id'] === (int)($flow['unit_id'] ?? 0)) {
        $selectedUnit = $u;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    require_post_csrf();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'pick_area') {
            $areaId = (int)($_POST['area_id'] ?? 0);
            if ($areaId <= 0) {
                throw new RuntimeException($lang === 'ar' ? 'اختر منطقة' : 'Pick an area');
            }
            $flow['area_id'] = $areaId;
            unset($flow['unit_id']);
            $flow['step'] = 2;
            redirect('/dashboard/add-flow.php?step=2');
        }

        if ($action === 'create_area') {
            if (!$canAreas) {
                throw new RuntimeException($lang === 'ar' ? 'لا صلاحية لإضافة منطقة' : 'No permission to add area');
            }
            $nameAr = trim((string)($_POST['name_ar'] ?? ''));
            if ($nameAr === '') {
                throw new RuntimeException($lang === 'ar' ? 'اكتب اسم المنطقة' : 'Enter area name');
            }
            $pdo->prepare('INSERT INTO areas (district_id, name_ar, name_en, kind, is_active) VALUES (?, ?, ?, ?, 1)')
                ->execute([
                    ($_POST['district_id'] ?? '') !== '' ? (int)$_POST['district_id'] : null,
                    $nameAr,
                    trim((string)($_POST['name_en'] ?? '')) ?: $nameAr,
                    in_array($_POST['kind'] ?? '', ['official', 'market', 'street', 'landmark'], true) ? $_POST['kind'] : 'market',
                ]);
            $flow['area_id'] = (int)$pdo->lastInsertId();
            unset($flow['unit_id']);
            $flow['step'] = 2;
            flash('success', $lang === 'ar' ? 'تمت إضافة المنطقة' : 'Area added');
            redirect('/dashboard/add-flow.php?step=2');
        }

        if ($action === 'pick_type') {
            $typeId = (int)($_POST['type_id'] ?? 0);
            if ($typeId <= 0) {
                throw new RuntimeException($lang === 'ar' ? 'اختر نوع العقار' : 'Pick a property type');
            }
            $flow['type_id'] = $typeId;
            $flow['step'] = 3;
            redirect('/dashboard/add-flow.php?step=3');
        }

        if ($action === 'create_type') {
            if (!$canTypes) {
                throw new RuntimeException($lang === 'ar' ? 'لا صلاحية لإضافة نوع' : 'No permission to add type');
            }
            $nameAr = trim((string)($_POST['name_ar'] ?? ''));
            if ($nameAr === '') {
                throw new RuntimeException($lang === 'ar' ? 'اكتب نوع العقار' : 'Enter property type');
            }
            $nameEn = trim((string)($_POST['name_en'] ?? '')) ?: $nameAr;
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $nameEn) ?: ('type-' . time()));
            $pdo->prepare('INSERT INTO property_types (name_ar, name_en, slug, is_active, sort_order) VALUES (?, ?, ?, 1, 99)')
                ->execute([$nameAr, $nameEn, $slug]);
            $flow['type_id'] = (int)$pdo->lastInsertId();
            $flow['step'] = 3;
            flash('success', $lang === 'ar' ? 'تمت إضافة النوع' : 'Type added');
            redirect('/dashboard/add-flow.php?step=3');
        }

        if ($action === 'pick_unit') {
            $unitId = (int)($_POST['unit_id'] ?? 0);
            if ($unitId <= 0) {
                throw new RuntimeException($lang === 'ar' ? 'اختر وحدة' : 'Pick a unit');
            }
            $chk = $pdo->prepare('SELECT id FROM units WHERE id=? AND area_id=? AND is_active=1' . ($isAdmin ? '' : ' AND owner_user_id=?'));
            $params = [$unitId, (int)$flow['area_id']];
            if (!$isAdmin) {
                $params[] = $uid;
            }
            $chk->execute($params);
            if (!$chk->fetch()) {
                throw new RuntimeException($lang === 'ar' ? 'الوحدة غير متاحة' : 'Unit not available');
            }
            $flow['unit_id'] = $unitId;
            if ($goal === 'unit') {
                $aid = (int)$flow['area_id'];
                flash('success', $lang === 'ar' ? 'تم اختيار الوحدة' : 'Unit selected');
                unset($_SESSION['add_flow']);
                redirect($returnUrl . (str_contains($returnUrl, '?') ? '&' : '?') . 'area_id=' . $aid);
            }
            $flow['step'] = 4;
            redirect('/dashboard/add-flow.php?step=4');
        }

        if ($action === 'create_unit') {
            $nameAr = trim((string)($_POST['name_ar'] ?? ''));
            $areaId = (int)($flow['area_id'] ?? 0);
            if ($areaId <= 0 || $nameAr === '') {
                throw new RuntimeException($lang === 'ar' ? 'أكمل بيانات الوحدة' : 'Complete unit details');
            }
            $typeName = $selectedType
                ? ($lang === 'en' ? ($selectedType['name_en'] ?: $selectedType['name_ar']) : $selectedType['name_ar'])
                : null;
            $finishing = (string)($_POST['finishing'] ?? 'semi');
            if (!in_array($finishing, ['none', 'semi', 'standard', 'full', 'lux', 'unknown'], true)) {
                $finishing = 'semi';
            }
            [$lat, $lng] = parse_lat_lng_from_post();
            $pdo->prepare(
                'INSERT INTO units (area_id, owner_user_id, name_ar, name_en, is_active, sort_order, unit_type, area_sqm, rooms, bathrooms, floor_no, finishing, has_elevator, price_from, description_ar, features_ar, lat, lng, address_text)
                 VALUES (?, ?, ?, ?, 1, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $areaId,
                $uid,
                $nameAr,
                trim((string)($_POST['name_en'] ?? '')) ?: null,
                trim((string)($_POST['unit_type'] ?? '')) ?: $typeName,
                ($_POST['area_sqm'] ?? '') !== '' ? (float)$_POST['area_sqm'] : null,
                ($_POST['rooms'] ?? '') !== '' ? (int)$_POST['rooms'] : null,
                ($_POST['bathrooms'] ?? '') !== '' ? (int)$_POST['bathrooms'] : null,
                ($_POST['floor_no'] ?? '') !== '' ? (int)$_POST['floor_no'] : null,
                $finishing,
                !empty($_POST['has_elevator']) ? 1 : 0,
                ($_POST['price_from'] ?? '') !== '' ? (float)$_POST['price_from'] : null,
                trim((string)($_POST['description_ar'] ?? '')) ?: null,
                trim((string)($_POST['features_ar'] ?? '')) ?: null,
                $lat,
                $lng,
                trim((string)($_POST['address_text'] ?? '')) ?: null,
            ]);
            $flow['unit_id'] = (int)$pdo->lastInsertId();
            if ($flow['unit_id'] > 0 && !empty($_FILES['photos'])) {
                save_unit_uploads((int)$flow['unit_id'], $_FILES['photos'], true);
            }
            if ($goal === 'unit') {
                flash('success', $lang === 'ar' ? 'تمت إضافة الوحدة' : 'Unit added');
                $aid = (int)$flow['area_id'];
                unset($_SESSION['add_flow']);
                redirect($returnUrl . (str_contains($returnUrl, '?') ? '&' : '?') . 'area_id=' . $aid);
            }
            $flow['step'] = 4;
            flash('success', $lang === 'ar' ? 'تمت إضافة الوحدة — أكمل الإعلان' : 'Unit added — finish the listing');
            redirect('/dashboard/add-flow.php?step=4');
        }

        if ($action === 'create_listing') {
            $areaId = (int)($flow['area_id'] ?? 0);
            $typeId = (int)($flow['type_id'] ?? 0);
            $unitId = (int)($flow['unit_id'] ?? 0);
            $titleAr = trim((string)($_POST['title_ar'] ?? ''));
            $price = (float)($_POST['price'] ?? 0);
            $deal = ($_POST['deal_type'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
            if ($areaId <= 0 || $typeId <= 0 || $unitId <= 0 || $titleAr === '' || $price <= 0) {
                throw new RuntimeException($lang === 'ar' ? 'أكمل بيانات الإعلان' : 'Complete listing details');
            }

            $unitRow = $pdo->prepare('SELECT * FROM units WHERE id=? AND is_active=1');
            $unitRow->execute([$unitId]);
            $unit = $unitRow->fetch() ?: [];

            $finishing = (string)($_POST['finishing'] ?? ($unit['finishing'] ?? 'semi'));
            if (!in_array($finishing, ['none', 'semi', 'standard', 'full', 'lux', 'unknown'], true)) {
                $finishing = 'semi';
            }

            $propLat = isset($unit['lat']) && $unit['lat'] !== null && $unit['lat'] !== '' ? (float)$unit['lat'] : null;
            $propLng = isset($unit['lng']) && $unit['lng'] !== null && $unit['lng'] !== '' ? (float)$unit['lng'] : null;

            $pdo->beginTransaction();
            $propertyCode = generate_code('PR');
            $listingCode = generate_code('LS');

            $pdo->prepare(
                'INSERT INTO properties (property_code, owner_user_id, area_id, unit_id, property_type_id, title_ar, title_en, description_ar, description_en, address_ar, area_sqm, rooms, bathrooms, floor_no, has_elevator, finishing, lat, lng, reception_pieces, frontage_m, is_furnished)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $propertyCode,
                $uid,
                $areaId,
                $unitId,
                $typeId,
                $titleAr,
                trim((string)($_POST['title_en'] ?? '')) ?: null,
                trim((string)($_POST['description_ar'] ?? '')) ?: ($unit['description_ar'] ?? null),
                trim((string)($_POST['description_en'] ?? '')) ?: null,
                trim((string)($unit['address_text'] ?? '')) ?: null,
                ($_POST['area_sqm'] ?? '') !== '' ? (float)$_POST['area_sqm'] : ($unit['area_sqm'] ?? null),
                ($_POST['rooms'] ?? '') !== '' ? (int)$_POST['rooms'] : ($unit['rooms'] ?? null),
                ($_POST['bathrooms'] ?? '') !== '' ? (int)$_POST['bathrooms'] : ($unit['bathrooms'] ?? null),
                ($_POST['floor_no'] ?? '') !== '' ? (int)$_POST['floor_no'] : ($unit['floor_no'] ?? null),
                !empty($_POST['has_elevator']) ? 1 : (int)($unit['has_elevator'] ?? 0),
                $finishing,
                $propLat,
                $propLng,
                ($_POST['reception_pieces'] ?? '') !== '' ? (int)$_POST['reception_pieces'] : null,
                ($_POST['frontage_m'] ?? '') !== '' ? (float)$_POST['frontage_m'] : null,
                ($_POST['is_furnished'] ?? '') !== '' ? (int)$_POST['is_furnished'] : null,
            ]);
            $propertyId = (int)$pdo->lastInsertId();

            $status = $isAdmin ? 'published' : 'pending';
            $pdo->prepare(
                'INSERT INTO listings (listing_code, property_id, publisher_user_id, deal_type, price, rent_period, title_ar, title_en, description_ar, description_en, status, contact_phone, contact_whatsapp, published_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $listingCode,
                $propertyId,
                $uid,
                $deal,
                $price,
                $deal === 'rent' ? ($_POST['rent_period'] ?? 'month') : 'none',
                $titleAr,
                trim((string)($_POST['title_en'] ?? '')) ?: null,
                trim((string)($_POST['description_ar'] ?? '')) ?: null,
                trim((string)($_POST['description_en'] ?? '')) ?: null,
                $status,
                trim((string)($_POST['contact_phone'] ?? '')) ?: ($user['phone'] ?? null),
                trim((string)($_POST['contact_whatsapp'] ?? '')) ?: null,
                $status === 'published' ? date('Y-m-d H:i:s') : null,
            ]);
            $listingId = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO price_history (property_id, listing_id, price, deal_type, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$propertyId, $listingId, $price, $deal, 'إنشاء إعلان']);
            $pdo->prepare('INSERT INTO listing_status_log (listing_id, old_status, new_status, changed_by, note) VALUES (?, NULL, ?, ?, ?)')
                ->execute([$listingId, $status, $uid, 'add-flow']);

            if (!empty($_FILES['photos'])) {
                save_listing_uploads($listingId, $_FILES['photos'], true);
            }
            copy_unit_media_to_listing($unitId, $listingId);

            $pdo->commit();
            unset($_SESSION['add_flow']);
            flash('success', $lang === 'ar'
                ? ($status === 'published' ? 'تم نشر الإعلان' : 'تم إرسال الإعلان للمراجعة')
                : ($status === 'published' ? 'Listing published' : 'Listing submitted for review'));
            redirect($returnUrl);
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage() ?: ($lang === 'ar' ? 'تعذر الحفظ' : 'Could not save');
    }
}

$stepLabels = $lang === 'ar'
    ? [1 => 'المنطقة', 2 => 'نوع العقار', 3 => 'الوحدة', 4 => 'الإعلان']
    : [1 => 'Area', 2 => 'Type', 3 => 'Unit', 4 => 'Listing'];
if ($goal === 'unit') {
    unset($stepLabels[4]);
}

$pageTitle = $goal === 'unit'
    ? ($lang === 'ar' ? 'إضافة وحدة' : 'Add unit')
    : t('dash_add_listing');
$navFile = $isAdmin && str_starts_with($returnKey, 'admin_')
    ? __DIR__ . '/../admin/_nav.php'
    : __DIR__ . '/_nav.php';

require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require $navFile; ?>
  <div class="panel-main">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:8px">
      <div>
        <h1 style="margin:0"><?= e($pageTitle) ?></h1>
        <p class="muted" style="margin:6px 0 0">
          <?= e($lang === 'ar'
            ? 'مسار واحد: المنطقة → نوع العقار → الوحدة' . ($goal === 'listing' ? ' → الإعلان' : '')
            : 'One path: area → type → unit' . ($goal === 'listing' ? ' → listing' : '')) ?>
        </p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn-outline btn-sm" href="<?= e(url('/dashboard/add-flow.php?reset=1&goal=' . urlencode($goal) . '&return=' . urlencode($returnKey))) ?>"><?= e($lang === 'ar' ? 'ابدأ من جديد' : 'Start over') ?></a>
        <a class="btn btn-outline btn-sm" href="<?= e(url($returnUrl)) ?>"><?= e($lang === 'ar' ? 'رجوع' : 'Back') ?></a>
      </div>
    </div>

    <ol class="flow-steps" aria-label="<?= e($lang === 'ar' ? 'خطوات الإضافة' : 'Add steps') ?>">
      <?php foreach ($stepLabels as $n => $label): ?>
        <li class="<?= $step === $n ? 'is-current' : ($step > $n ? 'is-done' : '') ?>">
          <span class="flow-step-num"><?= $n ?></span>
          <span><?= e($label) ?></span>
        </li>
      <?php endforeach; ?>
    </ol>

    <?php if ($selectedArea || $selectedType || $selectedUnit): ?>
      <div class="flow-summary muted">
        <?php if ($selectedArea): ?><span><?= e($lang === 'ar' ? 'المنطقة' : 'Area') ?>: <strong><?= e($lang === 'en' ? ($selectedArea['name_en'] ?: $selectedArea['name_ar']) : $selectedArea['name_ar']) ?></strong></span><?php endif; ?>
        <?php if ($selectedType): ?><span><?= e($lang === 'ar' ? 'النوع' : 'Type') ?>: <strong><?= e($lang === 'en' ? ($selectedType['name_en'] ?: $selectedType['name_ar']) : $selectedType['name_ar']) ?></strong></span><?php endif; ?>
        <?php if ($selectedUnit): ?><span><?= e(t('unit')) ?>: <strong><?= e($selectedUnit['name_ar']) ?></strong></span><?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <?php if ($step === 1): ?>
      <div class="flow-grid">
        <form method="post" class="auth-card flow-card">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="pick_area">
          <h3><?= e($lang === 'ar' ? 'اختر منطقة موجودة' : 'Pick an existing area') ?></h3>
          <div class="field">
            <label><?= e(t('location')) ?></label>
            <select class="select" name="area_id" required>
              <option value=""><?= e($lang === 'ar' ? 'اختر…' : 'Choose…') ?></option>
              <?php foreach ($areas as $a): ?>
                <option value="<?= (int)$a['id'] ?>" <?= (int)($flow['area_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= e($lang === 'en' ? ($a['name_en'] ?: $a['name_ar']) : $a['name_ar']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-primary" type="submit"><?= e($lang === 'ar' ? 'التالي' : 'Next') ?></button>
        </form>

        <?php if ($canAreas): ?>
        <form method="post" class="auth-card flow-card">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_area">
          <h3><?= e(t('add_area')) ?></h3>
          <div class="field"><label>AR</label><input class="input" name="name_ar" required></div>
          <div class="field"><label>EN</label><input class="input" name="name_en"></div>
          <div class="field">
            <label><?= e($lang === 'ar' ? 'الحي' : 'District') ?></label>
            <select class="select" name="district_id">
              <option value="">—</option>
              <?php foreach ($districts as $d): ?>
                <option value="<?= (int)$d['id'] ?>"><?= e($d['name_ar']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label><?= e($lang === 'ar' ? 'التصنيف' : 'Kind') ?></label>
            <select class="select" name="kind">
              <option value="market"><?= e(area_kind_label('market')) ?></option>
              <option value="official"><?= e(area_kind_label('official')) ?></option>
              <option value="street"><?= e(area_kind_label('street')) ?></option>
              <option value="landmark"><?= e(area_kind_label('landmark')) ?></option>
            </select>
          </div>
          <button class="btn btn-primary" type="submit"><?= e($lang === 'ar' ? 'حفظ والمتابعة' : 'Save & continue') ?></button>
        </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($step === 2): ?>
      <div class="flow-grid">
        <form method="post" class="auth-card flow-card">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="pick_type">
          <h3><?= e($lang === 'ar' ? 'اختر نوع العقار' : 'Pick property type') ?></h3>
          <div class="field">
            <label><?= e(t('type')) ?></label>
            <select class="select" name="type_id" required>
              <option value=""><?= e($lang === 'ar' ? 'اختر…' : 'Choose…') ?></option>
              <?php foreach ($types as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= (int)($flow['type_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>><?= e($lang === 'en' ? ($t['name_en'] ?: $t['name_ar']) : $t['name_ar']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn btn-outline" href="<?= e(url('/dashboard/add-flow.php?step=1')) ?>"><?= e($lang === 'ar' ? 'السابق' : 'Back') ?></a>
            <button class="btn btn-primary" type="submit"><?= e($lang === 'ar' ? 'التالي' : 'Next') ?></button>
          </div>
        </form>

        <?php if ($canTypes): ?>
        <form method="post" class="auth-card flow-card">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_type">
          <h3><?= e($lang === 'ar' ? 'إضافة نوع جديد' : 'Add new type') ?></h3>
          <div class="field"><label>AR</label><input class="input" name="name_ar" required></div>
          <div class="field"><label>EN</label><input class="input" name="name_en"></div>
          <button class="btn btn-primary" type="submit"><?= e($lang === 'ar' ? 'حفظ والمتابعة' : 'Save & continue') ?></button>
        </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($step === 3): ?>
      <div class="flow-grid">
        <?php if ($units): ?>
        <form method="post" class="auth-card flow-card">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="pick_unit">
          <h3><?= e($lang === 'ar' ? 'اختر وحدة موجودة' : 'Pick an existing unit') ?></h3>
          <div class="field">
            <label><?= e(t('unit')) ?></label>
            <select class="select" name="unit_id" required>
              <option value=""><?= e($lang === 'ar' ? 'اختر…' : 'Choose…') ?></option>
              <?php foreach ($units as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= e($u['name_ar']) ?><?php if (!empty($u['unit_type'])): ?> — <?= e($u['unit_type']) ?><?php endif; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn btn-outline" href="<?= e(url('/dashboard/add-flow.php?step=2')) ?>"><?= e($lang === 'ar' ? 'السابق' : 'Back') ?></a>
            <button class="btn btn-primary" type="submit"><?= e($goal === 'unit' ? t('save') : ($lang === 'ar' ? 'التالي' : 'Next')) ?></button>
          </div>
        </form>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="auth-card flow-card" style="grid-column:1/-1">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_unit">
          <h3><?= e(t('add_unit')) ?></h3>
          <p class="muted" style="margin:0 0 8px"><?= e($lang === 'ar' ? 'الاسم + المواصفات + الصور في نفس الخطوة' : 'Name + specs + photos in one step') ?></p>
          <div class="flow-fields">
            <div class="field"><label><?= e($lang === 'ar' ? 'اسم الوحدة' : 'Unit name') ?> AR</label><input class="input" name="name_ar" required placeholder="<?= e($lang === 'ar' ? 'مثال: شقة 3 غرف' : 'e.g. 3BR apartment') ?>"></div>
            <div class="field"><label>EN</label><input class="input" name="name_en"></div>
            <div class="field"><label><?= e($lang === 'ar' ? 'نوع الوحدة' : 'Unit type') ?></label><input class="input" name="unit_type" value="<?= e($selectedType ? ($lang === 'en' ? ($selectedType['name_en'] ?: $selectedType['name_ar']) : $selectedType['name_ar']) : '') ?>"></div>
            <div class="field"><label><?= e(t('area_sqm')) ?></label><input class="input" type="number" step="0.01" name="area_sqm"></div>
            <div class="field"><label><?= e(t('rooms')) ?></label><input class="input" type="number" name="rooms" min="0"></div>
            <div class="field"><label><?= e(t('baths')) ?></label><input class="input" type="number" name="bathrooms" min="0"></div>
            <div class="field"><label><?= e($lang === 'ar' ? 'الدور' : 'Floor') ?></label><input class="input" type="number" name="floor_no"></div>
            <div class="field">
              <label><?= e($lang === 'ar' ? 'التشطيب' : 'Finishing') ?></label>
              <select class="select" name="finishing">
                <option value="semi"><?= e(t('finish_semi')) ?></option>
                <option value="standard"><?= e(t('finish_standard')) ?></option>
                <option value="full"><?= e(t('finish_full')) ?></option>
                <option value="lux"><?= e(t('finish_lux')) ?></option>
              </select>
            </div>
            <div class="field"><label><?= e($lang === 'ar' ? 'السعر من' : 'Price from') ?></label><input class="input" type="number" name="price_from" min="0"></div>
            <div class="field" style="align-self:end"><label><input type="checkbox" name="has_elevator" value="1"> <?= e($lang === 'ar' ? 'أسانسير' : 'Elevator') ?></label></div>
            <div class="field" style="grid-column:1/-1"><label><?= e($lang === 'ar' ? 'وصف مختصر' : 'Short description') ?></label><textarea class="textarea" name="description_ar" rows="3"></textarea></div>
            <div style="grid-column:1/-1"><?php render_unit_photos_field(); ?></div>
            <div style="grid-column:1/-1"><?php render_unit_map_picker(); ?></div>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
            <a class="btn btn-outline" href="<?= e(url('/dashboard/add-flow.php?step=2')) ?>"><?= e($lang === 'ar' ? 'السابق' : 'Back') ?></a>
            <button class="btn btn-primary" type="submit"><?= e($goal === 'unit' ? ($lang === 'ar' ? 'حفظ الوحدة' : 'Save unit') : ($lang === 'ar' ? 'حفظ والمتابعة للإعلان' : 'Save & continue to listing')) ?></button>
          </div>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($step === 4 && $goal === 'listing'): ?>
      <?php
        $preTitle = $selectedUnit['name_ar'] ?? '';
        $prePrice = $selectedUnit['price_from'] ?? '';
        $preSqm = $selectedUnit['area_sqm'] ?? '';
        $preRooms = $selectedUnit['rooms'] ?? '';
        $preBaths = $selectedUnit['bathrooms'] ?? '';
        $preFloor = $selectedUnit['floor_no'] ?? '';
        $preFinish = $selectedUnit['finishing'] ?? 'semi';
        $preElev = !empty($selectedUnit['has_elevator']);
      ?>
      <form method="post" enctype="multipart/form-data" class="auth-card flow-card" style="max-width:920px">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_listing">
        <h3><?= e($lang === 'ar' ? 'بيانات الإعلان' : 'Listing details') ?></h3>
        <div class="flow-fields">
          <div class="field" style="grid-column:1/-1">
            <label><?= e($lang === 'ar' ? 'عنوان الإعلان' : 'Listing title') ?></label>
            <input class="input" name="title_ar" required value="<?= e($preTitle) ?>">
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
            <input class="input" type="number" name="price" min="1" required value="<?= e((string)$prePrice) ?>">
          </div>
          <div class="field"><label><?= e(t('area_sqm')) ?></label><input class="input" type="number" step="0.01" name="area_sqm" value="<?= e((string)$preSqm) ?>"></div>
          <div class="field"><label><?= e(t('rooms')) ?></label><input class="input" type="number" name="rooms" min="0" value="<?= e((string)$preRooms) ?>"></div>
          <div class="field"><label><?= e(t('baths')) ?></label><input class="input" type="number" name="bathrooms" min="0" value="<?= e((string)$preBaths) ?>"></div>
          <div class="field"><label><?= e($lang === 'ar' ? 'الدور' : 'Floor') ?></label><input class="input" type="number" name="floor_no" value="<?= e((string)$preFloor) ?>"></div>
          <div class="field">
            <label><?= e($lang === 'ar' ? 'التشطيب' : 'Finishing') ?></label>
            <select class="select" name="finishing">
              <?php foreach (['semi', 'standard', 'full', 'lux'] as $fk): ?>
                <option value="<?= $fk ?>" <?= $preFinish === $fk ? 'selected' : '' ?>><?= e(finishing_label($fk)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field" style="align-self:end"><label><input type="checkbox" name="has_elevator" value="1" <?= $preElev ? 'checked' : '' ?>> <?= e($lang === 'ar' ? 'أسانسير' : 'Elevator') ?></label></div>
          <div class="field"><label><?= e(t('phone')) ?></label><input class="input" name="contact_phone" value="<?= e($user['phone'] ?? '') ?>"></div>
          <div class="field"><label>WhatsApp</label><input class="input" name="contact_whatsapp"></div>
          <div class="field" style="grid-column:1/-1">
            <label><?= e($lang === 'ar' ? 'الوصف' : 'Description') ?></label>
            <textarea class="textarea" name="description_ar" rows="4"><?= e($selectedUnit['description_ar'] ?? '') ?></textarea>
          </div>
          <div class="field" style="grid-column:1/-1">
            <label><?= e($lang === 'ar' ? 'صور العقار' : 'Photos') ?></label>
            <p class="muted" style="margin:0 0 6px;font-size:.9rem"><?= e($lang === 'ar' ? 'أول صورة تختارها هي الغلاف وتظهر أولًا.' : 'First selected photo is the cover and appears first.') ?></p>
            <input class="input" type="file" name="photos[]" accept="image/*" multiple>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px">
          <a class="btn btn-outline" href="<?= e(url('/dashboard/add-flow.php?step=3')) ?>"><?= e($lang === 'ar' ? 'السابق' : 'Back') ?></a>
          <button class="btn btn-primary" type="submit"><?= e($lang === 'ar' ? 'نشر الإعلان' : 'Submit listing') ?></button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
