<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_perm('units.manage');

$pdo = db();
$lang = current_lang();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$editMode = isset($_GET['edit']) || (($_POST['action'] ?? '') === 'update_unit');

if ($id <= 0) {
    flash('error', t('no_results'));
    redirect('/admin/units.php');
}

$st = $pdo->prepare(
    'SELECT u.*, a.name_ar AS area_ar, a.name_en AS area_en
     FROM units u
     LEFT JOIN areas a ON a.id = u.area_id
     WHERE u.id = ? LIMIT 1'
);
$st->execute([$id]);
$unit = $st->fetch();
if (!$unit) {
    flash('error', t('no_results'));
    redirect('/admin/units.php');
}

$areas = $pdo->query('SELECT id, name_ar, name_en FROM areas WHERE is_active=1 ORDER BY sort_order, name_ar')->fetchAll();
$media = fetch_unit_media($id);
$hasListing = unit_has_listing($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_unit') {
    verify_csrf();
    $areaId = (int)($_POST['area_id'] ?? 0);
    $nameAr = trim((string)($_POST['name_ar'] ?? ''));
    if ($areaId <= 0 || $nameAr === '') {
        flash('error', $lang === 'ar' ? 'اختر المنطقة واكتب اسم الوحدة.' : 'Choose an area and type the unit name.');
        redirect('/admin/unit.php?id=' . $id . '&edit=1');
    }
    [$lat, $lng] = parse_lat_lng_from_post();
    $pdo->prepare(
        'UPDATE units SET area_id=?, name_ar=?, name_en=?, unit_type=?, area_sqm=?, rooms=?, bathrooms=?, floor_no=?, finishing=?, has_elevator=?, price_from=?, description_ar=?, features_ar=?, lat=?, lng=?, address_text=? WHERE id=?'
    )->execute([
        $areaId,
        $nameAr,
        trim((string)($_POST['name_en'] ?? '')) ?: null,
        trim((string)($_POST['unit_type'] ?? '')) ?: null,
        ($_POST['area_sqm'] ?? '') !== '' ? (float)$_POST['area_sqm'] : null,
        ($_POST['rooms'] ?? '') !== '' ? (int)$_POST['rooms'] : null,
        ($_POST['bathrooms'] ?? '') !== '' ? (int)$_POST['bathrooms'] : null,
        ($_POST['floor_no'] ?? '') !== '' ? (int)$_POST['floor_no'] : null,
        (string)($_POST['finishing'] ?? 'unknown'),
        !empty($_POST['has_elevator']) ? 1 : 0,
        ($_POST['price_from'] ?? '') !== '' ? (float)$_POST['price_from'] : null,
        trim((string)($_POST['description_ar'] ?? '')) ?: null,
        trim((string)($_POST['features_ar'] ?? '')) ?: null,
        $lat,
        $lng,
        trim((string)($_POST['address_text'] ?? '')) ?: null,
        $id,
    ]);
    if (!empty($_FILES['photos'])) {
        save_unit_uploads($id, $_FILES['photos'], empty($media));
    }
    flash('success', $lang === 'ar' ? 'تم تحديث الوحدة.' : 'Unit updated.');
    redirect('/admin/unit.php?id=' . $id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_media') {
    verify_csrf();
    $mid = (int)($_POST['media_id'] ?? 0);
    if ($mid > 0) {
        $m = $pdo->prepare('SELECT id, file_path, is_cover FROM unit_media WHERE id=? AND unit_id=?');
        $m->execute([$mid, $id]);
        $row = $m->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM unit_media WHERE id=? AND unit_id=?')->execute([$mid, $id]);
            $path = UPLOAD_DIR . '/' . ltrim((string)$row['file_path'], '/');
            if (is_file($path)) {
                @unlink($path);
            }
            if (!empty($row['is_cover'])) {
                $next = $pdo->prepare('SELECT id FROM unit_media WHERE unit_id=? ORDER BY sort_order, id LIMIT 1');
                $next->execute([$id]);
                $nextId = (int)$next->fetchColumn();
                if ($nextId > 0) {
                    $pdo->prepare('UPDATE unit_media SET is_cover=1 WHERE id=? AND unit_id=?')->execute([$nextId, $id]);
                }
            }
        }
    }
    flash('success', $lang === 'ar' ? 'تم حذف الصورة.' : 'Photo removed.');
    redirect('/admin/unit.php?id=' . $id . ($editMode ? '&edit=1' : ''));
}

$pageTitle = $editMode
    ? ($lang === 'ar' ? 'تعديل وحدة' : 'Edit unit')
    : ($lang === 'ar' ? 'عرض وحدة' : 'View unit');
require __DIR__ . '/../includes/header.php';

$lat = isset($unit['lat']) && $unit['lat'] !== null && $unit['lat'] !== '' ? (float)$unit['lat'] : null;
$lng = isset($unit['lng']) && $unit['lng'] !== null && $unit['lng'] !== '' ? (float)$unit['lng'] : null;
?>
<div class="panel-layout">
<?php require __DIR__ . '/_nav.php'; ?>
<div class="panel-main">
  <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:12px">
    <div>
      <h1 style="margin:0"><?= e($unit['name_ar']) ?></h1>
      <p class="muted" style="margin:6px 0 0">
        <?= e($lang === 'en' ? ($unit['area_en'] ?: $unit['area_ar']) : $unit['area_ar']) ?>
        <?php if (!empty($unit['unit_type'])): ?> · <?= e($unit['unit_type']) ?><?php endif; ?>
        <?php if ($hasListing): ?> · <?= e($lang === 'ar' ? 'مرتبطة بإعلان' : 'Has listing') ?><?php endif; ?>
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/units.php')) ?>"><?= e($lang === 'ar' ? 'رجوع' : 'Back') ?></a>
      <?php if ($editMode): ?>
        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/unit.php?id=' . $id)) ?>"><?= e($lang === 'ar' ? 'عرض' : 'View') ?></a>
      <?php else: ?>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/unit.php?id=' . $id . '&edit=1')) ?>"><?= e($lang === 'ar' ? 'تعديل' : 'Edit') ?></a>
        <?php if (!$hasListing): ?>
          <a class="btn btn-outline btn-sm" href="<?= e(url('/dashboard/add-flow.php?goal=listing&return=admin_listings&reset=1&unit_id=' . $id)) ?>"><?= e($lang === 'ar' ? 'إنشاء إعلان مدفوع' : 'Create paid listing') ?></a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/units.php')) ?>" style="display:inline" onsubmit="return confirm('<?= e($lang === 'ar' ? 'مسح هذه الوحدة؟' : 'Delete this unit?') ?>')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_unit">
          <input type="hidden" name="unit_id" value="<?= $id ?>">
          <button class="btn btn-outline btn-sm" type="submit"><?= e($lang === 'ar' ? 'مسح' : 'Delete') ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($media): ?>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px">
      <?php foreach ($media as $m): ?>
        <figure style="margin:0;max-width:140px">
          <img src="<?= e(unit_media_url((string)$m['file_path'])) ?>" alt="" style="width:140px;height:100px;object-fit:cover;border-radius:8px;display:block">
          <?php if ($editMode): ?>
            <form method="post" style="margin-top:4px">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="remove_media">
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="media_id" value="<?= (int)$m['id'] ?>">
              <button class="btn btn-outline btn-sm" type="submit" style="width:100%"><?= e($lang === 'ar' ? 'حذف' : 'Remove') ?></button>
            </form>
          <?php elseif (!empty($m['is_cover'])): ?>
            <div class="muted" style="font-size:.8rem;text-align:center"><?= e($lang === 'ar' ? 'غلاف' : 'Cover') ?></div>
          <?php endif; ?>
        </figure>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($editMode): ?>
    <form method="post" enctype="multipart/form-data" class="auth-card" style="width:100%;max-width:920px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_unit">
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="field" style="grid-column:1/-1">
        <label><?= e(t('location')) ?></label>
        <select class="select" name="area_id" required>
          <?php foreach ($areas as $a): ?>
            <option value="<?= (int)$a['id'] ?>" <?= (int)$unit['area_id'] === (int)$a['id'] ? 'selected' : '' ?>><?= e($lang === 'en' ? $a['name_en'] : $a['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label><?= e($lang === 'ar' ? 'اسم الوحدة' : 'Unit name') ?> AR</label><input class="input" name="name_ar" required value="<?= e($unit['name_ar']) ?>"></div>
      <div class="field"><label>EN</label><input class="input" name="name_en" value="<?= e((string)($unit['name_en'] ?? '')) ?>"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'نوع الوحدة' : 'Unit type') ?></label><input class="input" name="unit_type" value="<?= e((string)($unit['unit_type'] ?? '')) ?>"></div>
      <div class="field"><label><?= e(t('area_sqm')) ?></label><input class="input" type="number" step="0.01" name="area_sqm" value="<?= e((string)($unit['area_sqm'] ?? '')) ?>"></div>
      <div class="field"><label><?= e(t('rooms')) ?></label><input class="input" type="number" name="rooms" min="0" value="<?= e((string)($unit['rooms'] ?? '')) ?>"></div>
      <div class="field"><label><?= e(t('baths')) ?></label><input class="input" type="number" name="bathrooms" min="0" value="<?= e((string)($unit['bathrooms'] ?? '')) ?>"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'الدور' : 'Floor') ?></label><input class="input" type="number" name="floor_no" value="<?= e((string)($unit['floor_no'] ?? '')) ?>"></div>
      <div class="field">
        <label><?= e($lang === 'ar' ? 'التشطيب' : 'Finishing') ?></label>
        <select class="select" name="finishing">
          <?php foreach (['semi', 'standard', 'full', 'lux', 'unknown'] as $fk): ?>
            <option value="<?= $fk ?>" <?= ($unit['finishing'] ?? '') === $fk ? 'selected' : '' ?>><?= e(finishing_label($fk)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label><?= e($lang === 'ar' ? 'السعر من' : 'Price from') ?></label><input class="input" type="number" name="price_from" min="0" value="<?= e((string)($unit['price_from'] ?? '')) ?>"></div>
      <div class="field" style="align-self:end"><label><input type="checkbox" name="has_elevator" value="1" <?= !empty($unit['has_elevator']) ? 'checked' : '' ?>> <?= e($lang === 'ar' ? 'أسانسير' : 'Elevator') ?></label></div>
      <div class="field" style="grid-column:1/-1"><label><?= e($lang === 'ar' ? 'مميزات' : 'Features') ?></label><input class="input" name="features_ar" value="<?= e((string)($unit['features_ar'] ?? '')) ?>"></div>
      <div class="field" style="grid-column:1/-1"><label><?= e($lang === 'ar' ? 'وصف' : 'Description') ?></label><textarea class="textarea" name="description_ar" rows="3"><?= e((string)($unit['description_ar'] ?? '')) ?></textarea></div>
      <div style="grid-column:1/-1"><?php render_unit_photos_field(false); ?></div>
      <div style="grid-column:1/-1"><?php render_unit_map_picker($lat, $lng, $unit['address_text'] ?? null); ?></div>
      <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit"><?= e(t('save')) ?></button></div>
    </form>
  <?php else: ?>
    <div class="auth-card" style="width:100%;max-width:920px;display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
      <div><div class="muted"><?= e(t('area_sqm')) ?></div><strong><?= $unit['area_sqm'] !== null ? e(number_format((float)$unit['area_sqm'], 0)) : '—' ?></strong></div>
      <div><div class="muted"><?= e(t('rooms')) ?></div><strong><?= $unit['rooms'] !== null ? (int)$unit['rooms'] : '—' ?></strong></div>
      <div><div class="muted"><?= e(t('baths')) ?></div><strong><?= $unit['bathrooms'] !== null ? (int)$unit['bathrooms'] : '—' ?></strong></div>
      <div><div class="muted"><?= e($lang === 'ar' ? 'الدور' : 'Floor') ?></div><strong><?= $unit['floor_no'] !== null ? (int)$unit['floor_no'] : '—' ?></strong></div>
      <div><div class="muted"><?= e($lang === 'ar' ? 'التشطيب' : 'Finishing') ?></div><strong><?= e(finishing_label($unit['finishing'] ?? null)) ?></strong></div>
      <div><div class="muted"><?= e($lang === 'ar' ? 'السعر من' : 'Price from') ?></div><strong><?= $unit['price_from'] !== null ? e(format_price((float)$unit['price_from'])) : '—' ?></strong></div>
      <div><div class="muted"><?= e($lang === 'ar' ? 'أسانسير' : 'Elevator') ?></div><strong><?= !empty($unit['has_elevator']) ? ($lang === 'ar' ? 'نعم' : 'Yes') : ($lang === 'ar' ? 'لا' : 'No') ?></strong></div>
      <?php if (!empty($unit['address_text'])): ?>
        <div style="grid-column:1/-1"><div class="muted"><?= e($lang === 'ar' ? 'وصف الموقع' : 'Location note') ?></div><strong><?= e($unit['address_text']) ?></strong></div>
      <?php endif; ?>
      <?php if (!empty($unit['description_ar'])): ?>
        <div style="grid-column:1/-1"><div class="muted"><?= e($lang === 'ar' ? 'الوصف' : 'Description') ?></div><div><?= nl2br(e($unit['description_ar'])) ?></div></div>
      <?php endif; ?>
      <?php if ($lat !== null && $lng !== null): ?>
        <div style="grid-column:1/-1"><?php render_unit_map_viewer($lat, $lng, $unit['name_ar'], ['id' => 'adminUnitMap']); ?></div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
