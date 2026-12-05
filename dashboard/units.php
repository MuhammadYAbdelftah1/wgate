<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_publisher();

$user = auth_user();
$uid = (int)$user['id'];
$isAdmin = is_admin_user($user);
$pdo = db();
$lang = current_lang();

// Ensure ownership column exists (safe no-op if already present).
try {
    $cols = $pdo->query("SHOW COLUMNS FROM units LIKE 'owner_user_id'")->fetch();
    if (!$cols) {
        $pdo->exec('ALTER TABLE units ADD COLUMN owner_user_id INT UNSIGNED NULL AFTER area_id, ADD INDEX (owner_user_id)');
        $adminId = (int)$pdo->query("SELECT id FROM users WHERE role='admin' ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($adminId > 0) {
            $pdo->prepare('UPDATE units SET owner_user_id = ? WHERE owner_user_id IS NULL')->execute([$adminId]);
        }
    }
} catch (Throwable $e) {
    // Column may already exist or ALTER may be restricted; continue.
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'add_unit') {
    verify_csrf();
    $areaId = (int)($_POST['area_id'] ?? 0);
    $nameAr = trim((string)($_POST['name_ar'] ?? ''));
    if ($areaId <= 0 || $nameAr === '') {
        flash('error', $lang === 'ar' ? 'اختر المنطقة واكتب اسم الوحدة.' : 'Choose an area and type the unit name.');
    } else {
        [$lat, $lng] = parse_lat_lng_from_post();
        $stmt = $pdo->prepare(
            'INSERT INTO units (area_id, owner_user_id, name_ar, name_en, is_active, sort_order, unit_type, area_sqm, rooms, bathrooms, floor_no, finishing, has_elevator, price_from, description_ar, features_ar, lat, lng, address_text)
             VALUES (?, ?, ?, ?, 1, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $areaId,
            $uid,
            $nameAr,
            trim((string)($_POST['name_en'] ?? '')) ?: null,
            trim((string)($_POST['unit_type'] ?? '')) ?: null,
            ($_POST['area_sqm'] ?? '') !== '' ? (float)$_POST['area_sqm'] : null,
            ($_POST['rooms'] ?? '') !== '' ? (int)$_POST['rooms'] : null,
            ($_POST['bathrooms'] ?? '') !== '' ? (int)$_POST['bathrooms'] : null,
            ($_POST['floor_no'] ?? '') !== '' ? (int)$_POST['floor_no'] : null,
            (string)($_POST['finishing'] ?? 'semi'),
            !empty($_POST['has_elevator']) ? 1 : 0,
            ($_POST['price_from'] ?? '') !== '' ? (float)$_POST['price_from'] : null,
            trim((string)($_POST['description_ar'] ?? '')) ?: null,
            trim((string)($_POST['features_ar'] ?? '')) ?: null,
            $lat,
            $lng,
            trim((string)($_POST['address_text'] ?? '')) ?: null,
        ]);
        $unitId = (int)$pdo->lastInsertId();
        if ($unitId > 0 && !empty($_FILES['photos'])) {
            save_unit_uploads($unitId, $_FILES['photos'], true);
        }
        flash('success', $lang === 'ar' ? 'تمت إضافة الوحدة.' : 'Unit added.');
    }
    redirect('/dashboard/units.php?area_id=' . $areaId);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete_unit') {
    verify_csrf();
    $unitId = (int)($_POST['unit_id'] ?? 0);
    if ($unitId > 0) {
        if ($isAdmin) {
            $st = $pdo->prepare('DELETE FROM units WHERE id = ?');
            $st->execute([$unitId]);
        } else {
            $st = $pdo->prepare('DELETE FROM units WHERE id = ? AND owner_user_id = ?');
            $st->execute([$unitId, $uid]);
        }
        flash('success', $lang === 'ar' ? 'تم حذف الوحدة.' : 'Unit deleted.');
    }
    redirect('/dashboard/units.php');
}

$areaFilter = (int)($_GET['area_id'] ?? 0);
$areas = $pdo->query('SELECT id, name_ar, name_en FROM areas WHERE is_active = 1 ORDER BY sort_order, name_ar')->fetchAll();
$sql = 'SELECT u.*, a.name_ar AS area_ar, a.name_en AS area_en,
        (SELECT file_path FROM unit_media um WHERE um.unit_id=u.id ORDER BY um.is_cover DESC, um.sort_order ASC, um.id ASC LIMIT 1) AS cover
        FROM units u
        LEFT JOIN areas a ON a.id = u.area_id
        WHERE u.is_active = 1';
$params = [];
if (!$isAdmin) {
    $sql .= ' AND u.owner_user_id = ?';
    $params[] = $uid;
}
if ($areaFilter > 0) {
    $sql .= ' AND u.area_id = ?';
    $params[] = $areaFilter;
}
$sql .= ' ORDER BY a.name_ar, u.sort_order, u.name_ar';
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $units = $stmt->fetchAll();
} catch (Throwable $e) {
    $sql = 'SELECT u.*, a.name_ar AS area_ar, a.name_en AS area_en FROM units u LEFT JOIN areas a ON a.id = u.area_id WHERE u.is_active = 1';
    $params = [];
    if (!$isAdmin) {
        $sql .= ' AND u.owner_user_id = ?';
        $params[] = $uid;
    }
    if ($areaFilter > 0) {
        $sql .= ' AND u.area_id = ?';
        $params[] = $areaFilter;
    }
    $sql .= ' ORDER BY a.name_ar, u.sort_order, u.name_ar';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $units = $stmt->fetchAll();
}

$pageTitle = t('dash_units');
require __DIR__ . '/../includes/header.php';
?>
<div class="panel-layout">
<?php require __DIR__ . '/_nav.php'; ?>
<div class="panel-main">
<h1><?= e(t('dash_units')) ?></h1>
<p class="muted"><?= e($lang === 'ar' ? 'وحداتك فقط — لا تظهر وحدات الناشرين الآخرين.' : 'Your units only — other publishers’ units stay private.') ?></p>
<p><a class="btn btn-lg" href="<?= e(url('/dashboard/add-flow.php?goal=unit&return=dash_units&reset=1')) ?>">+ <?= e(t('add_unit')) ?></a></p>

<?php if (!$units): ?>
<p class="muted"><?= e(t('no_units_yet')) ?></p>
<?php else: ?>
<table class="table">
<thead><tr>
<th></th>
<th><?= e($lang === 'ar' ? 'الوحدة' : 'Unit') ?></th>
<th><?= e($lang === 'ar' ? 'النوع' : 'Type') ?></th>
<th><?= e(t('location')) ?></th>
<th><?= e(t('area_sqm')) ?></th>
<th><?= e(t('rooms')) ?></th>
<th><?= e(t('baths')) ?></th>
<th><?= e($lang === 'ar' ? 'الدور' : 'Floor') ?></th>
<th><?= e($lang === 'ar' ? 'التشطيب' : 'Finishing') ?></th>
<th><?= e($lang === 'ar' ? 'السعر من' : 'Price from') ?></th>
<th></th>
</tr></thead>
<tbody>
<?php foreach ($units as $u): ?>
<tr>
<td><?php if (!empty($u['cover'])): ?><img src="<?= e(unit_media_url((string)$u['cover'])) ?>" alt="" style="width:56px;height:42px;object-fit:cover;border-radius:4px"><?php else: ?>—<?php endif; ?></td>
<td><?= e($u['name_ar']) ?></td>
<td><?= e($u['unit_type'] ?? '—') ?></td>
<td><?= e($lang === 'en' ? ($u['area_en'] ?: $u['area_ar']) : $u['area_ar']) ?></td>
<td><?= $u['area_sqm'] !== null ? e(number_format((float)$u['area_sqm'], 0)) : '—' ?></td>
<td><?= $u['rooms'] !== null ? (int)$u['rooms'] : '—' ?></td>
<td><?= $u['bathrooms'] !== null ? (int)$u['bathrooms'] : '—' ?></td>
<td><?= $u['floor_no'] !== null ? (int)$u['floor_no'] : '—' ?></td>
<td><?= e(finishing_label($u['finishing'])) ?></td>
<td><?= $u['price_from'] !== null ? e(format_price((float)$u['price_from'])) : '—' ?></td>
<td>
  <form method="post" style="display:inline" onsubmit="return confirm('<?= e($lang === 'ar' ? 'حذف الوحدة؟' : 'Delete unit?') ?>')">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_unit">
    <input type="hidden" name="unit_id" value="<?= (int)$u['id'] ?>">
    <button type="submit" class="btn btn-outline btn-sm"><?= e($lang === 'ar' ? 'حذف' : 'Delete') ?></button>
  </form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

<form id="unit-form" method="post" action="<?= e(url('/dashboard/units.php')) ?>" enctype="multipart/form-data" class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-top:26px;background:var(--surface);border:1px solid var(--line);padding:18px;border-radius:10px">
<?= csrf_field() ?>
<input type="hidden" name="action" value="add_unit">
<h3 style="grid-column:1/-1;margin:0;color:var(--forest)"><?= e(t('add_unit')) ?></h3>
<div class="field" style="grid-column:1/-1">
<label><?= e(t('location')) ?></label>
<select class="select" name="area_id" required>
<option value=""><?= e($lang === 'ar' ? 'اختر المنطقة' : 'Select area') ?></option>
<?php foreach ($areas as $a): ?>
<option value="<?= (int)$a['id'] ?>"<?= $areaFilter === (int)$a['id'] ? ' selected' : '' ?>><?= e($lang === 'en' ? $a['name_en'] : $a['name_ar']) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="field"><label><?= e($lang === 'ar' ? 'اسم الوحدة' : 'Unit name') ?> AR</label><input class="input" name="name_ar" required></div>
<div class="field"><label>EN</label><input class="input" name="name_en"></div>
<div class="field"><label><?= e($lang === 'ar' ? 'نوع الوحدة' : 'Unit type') ?></label><input class="input" name="unit_type"></div>
<div class="field"><label><?= e(t('area_sqm')) ?></label><input class="input" type="number" step="0.01" name="area_sqm"></div>
<div class="field"><label><?= e(t('rooms')) ?></label><input class="input" type="number" name="rooms" min="0"></div>
<div class="field"><label><?= e(t('baths')) ?></label><input class="input" type="number" name="bathrooms" min="0"></div>
<div class="field"><label><?= e($lang === 'ar' ? 'الدور' : 'Floor') ?></label><input class="input" type="number" name="floor_no"></div>
<div class="field">
<label><?= e($lang === 'ar' ? 'التشطيب' : 'Finishing') ?></label>
<select class="select" name="finishing">
<option value="semi"><?= e(t('finish_semi')) ?></option>
<option value="standard"><?= e(t('finish_standard')) ?></option>
<option value="lux"><?= e(t('finish_lux')) ?></option>
</select>
</div>
<div class="field"><label><?= e($lang === 'ar' ? 'السعر من (اختياري)' : 'Price from (optional)') ?></label><input class="input" type="number" name="price_from" min="0"></div>
<div class="field" style="align-self:end"><label><input type="checkbox" name="has_elevator" value="1"> <?= e($lang === 'ar' ? 'أسانسير' : 'Elevator') ?></label></div>
<div class="field" style="grid-column:1/-1"><label><?= e($lang === 'ar' ? 'مميزات سريعة' : 'Quick features') ?></label><input class="input" name="features_ar"></div>
<div class="field" style="grid-column:1/-1"><label><?= e($lang === 'ar' ? 'وصف مختصر' : 'Short description') ?></label><textarea class="input" name="description_ar" rows="3"></textarea></div>
<div style="grid-column:1/-1"><?php render_unit_photos_field(); ?></div>
<div style="grid-column:1/-1"><?php render_unit_map_picker(); ?></div>
<div style="grid-column:1/-1"><button class="btn" type="submit"><?= e(t('save')) ?></button></div>
</form>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
