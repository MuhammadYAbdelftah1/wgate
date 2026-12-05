<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_publisher();

$user = auth_user();
$lang = current_lang();
$id = (int)($_GET['id'] ?? 0);
$isAdmin = is_admin_user($user);
$uid = (int)$user['id'];

if ($isAdmin) {
    $stmt = db()->prepare("SELECT l.*, p.area_id, p.property_type_id, p.area_sqm, p.rooms, p.bathrooms, p.floor_no, p.has_elevator, p.finishing, p.reception_pieces, p.frontage_m, p.is_furnished, p.lat, p.lng, p.id AS property_id
      FROM listings l JOIN properties p ON p.id=l.property_id
      WHERE l.id=? LIMIT 1");
    $stmt->execute([$id]);
} else {
    $stmt = db()->prepare("SELECT l.*, p.area_id, p.property_type_id, p.area_sqm, p.rooms, p.bathrooms, p.floor_no, p.has_elevator, p.finishing, p.reception_pieces, p.frontage_m, p.is_furnished, p.lat, p.lng, p.id AS property_id
      FROM listings l JOIN properties p ON p.id=l.property_id
      WHERE l.id=? AND l.publisher_user_id=? LIMIT 1");
    $stmt->execute([$id, $uid]);
}
$row = $stmt->fetch();
if (!$row) {
    flash('error', t('no_results'));
    redirect('/dashboard/listings.php');
}

$types = db()->query('SELECT id, name_ar, name_en FROM property_types WHERE is_active=1 ORDER BY sort_order')->fetchAll();
$areas = db()->query('SELECT id, name_ar, name_en FROM areas WHERE is_active=1 ORDER BY kind, sort_order')->fetchAll();
$media = db()->prepare('SELECT * FROM listing_media WHERE listing_id=? ORDER BY is_cover DESC, sort_order');
$media->execute([$id]);
$media = $media->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $deal = ($_POST['deal_type'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
    $price = (float)($_POST['price'] ?? 0);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE properties SET area_id=?, property_type_id=?, title_ar=?, title_en=?, description_ar=?, area_sqm=?, rooms=?, bathrooms=?, floor_no=?, has_elevator=?, finishing=?, reception_pieces=?, frontage_m=?, is_furnished=?, lat=?, lng=? WHERE id=?')
            ->execute([
                (int)($_POST['area_id'] ?? 0) ?: null,
                (int)$_POST['property_type_id'],
                trim($_POST['title_ar'] ?? ''),
                trim($_POST['title_en'] ?? '') ?: null,
                trim($_POST['description_ar'] ?? ''),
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
                (int)$row['property_id'],
            ]);

        $newStatus = in_array($row['status'], ['published', 'paused'], true) ? 'pending' : $row['status'];
        if ($isAdmin) {
            $pdo->prepare('UPDATE listings SET deal_type=?, price=?, rent_period=?, title_ar=?, title_en=?, description_ar=?, contact_phone=?, contact_whatsapp=?, status=? WHERE id=?')
                ->execute([
                    $deal,
                    $price,
                    $deal === 'rent' ? ($_POST['rent_period'] ?? 'month') : 'none',
                    trim($_POST['title_ar'] ?? ''),
                    trim($_POST['title_en'] ?? '') ?: null,
                    trim($_POST['description_ar'] ?? ''),
                    trim($_POST['contact_phone'] ?? '') ?: null,
                    trim($_POST['contact_whatsapp'] ?? '') ?: null,
                    $newStatus,
                    $id,
                ]);
        } else {
            $pdo->prepare('UPDATE listings SET deal_type=?, price=?, rent_period=?, title_ar=?, title_en=?, description_ar=?, contact_phone=?, contact_whatsapp=?, status=? WHERE id=? AND publisher_user_id=?')
                ->execute([
                    $deal,
                    $price,
                    $deal === 'rent' ? ($_POST['rent_period'] ?? 'month') : 'none',
                    trim($_POST['title_ar'] ?? ''),
                    trim($_POST['title_en'] ?? '') ?: null,
                    trim($_POST['description_ar'] ?? ''),
                    trim($_POST['contact_phone'] ?? '') ?: null,
                    trim($_POST['contact_whatsapp'] ?? '') ?: null,
                    $newStatus,
                    $id,
                    $uid,
                ]);
        }

        if ((float)$row['price'] !== $price) {
            $pdo->prepare('INSERT INTO price_history (property_id, listing_id, price, deal_type, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([(int)$row['property_id'], $id, $price, $deal, 'تعديل سعر']);
        }
        if ($newStatus !== $row['status']) {
            $pdo->prepare('INSERT INTO listing_status_log (listing_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $row['status'], $newStatus, (int)$user['id'], 'edit resubmit']);
        }

        if (!empty($_FILES['photos'])) {
            save_listing_uploads($id, $_FILES['photos'], empty($media));
        }
            // Part D.1: remove an existing photo / set the cover photo.
    if (!empty($_POST['remove_media'])) {
      $mid = (int)$_POST['remove_media'];
      $m = $pdo->prepare('SELECT id, file_path, is_cover FROM listing_media WHERE id=? AND listing_id=?');
      $m->execute([$mid, $id]);
      $mrow = $m->fetch();
      if ($mrow) {
        $pdo->prepare('DELETE FROM listing_media WHERE id=? AND listing_id=?')->execute([$mid, $id]);
        $f = (strpos($mrow['file_path'], '/') === 0) ? $mrow['file_path'] : (UPLOAD_DIR . '/' . $mrow['file_path']);
        if (is_file($f)) { @unlink($f); }
        if (!empty($mrow['is_cover'])) {
          $pdo->prepare('UPDATE listing_media SET is_cover=1 WHERE listing_id=? ORDER BY sort_order, id LIMIT 1')->execute([$id]);
        }
      }
    }
    if (!empty($_POST['cover_media'])) {
      $mid = (int)$_POST['cover_media'];
      $ok = $pdo->prepare('SELECT id FROM listing_media WHERE id=? AND listing_id=?');
      $ok->execute([$mid, $id]);
      if ($ok->fetch()) {
        $pdo->prepare('UPDATE listing_media SET is_cover=0 WHERE listing_id=?')->execute([$id]);
        $pdo->prepare('UPDATE listing_media SET is_cover=1 WHERE id=? AND listing_id=?')->execute([$mid, $id]);
      }
    }

        $pdo->commit();
        flash('success', $lang === 'ar' ? 'تم حفظ التعديلات (قد تحتاج مراجعة)' : 'Saved (may need re-review)');
        redirect('/dashboard/listings.php');
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('error', $lang === 'ar' ? 'تعذر الحفظ' : 'Save failed');
        redirect('/dashboard/listing-edit.php?id=' . $id);
    }
}

$pageTitle = $lang === 'ar' ? 'تعديل إعلان' : 'Edit listing';
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e($pageTitle) ?></h1>
    <form method="post" enctype="multipart/form-data" class="auth-card" style="width:100%;max-width:860px;display:grid;gap:14px;grid-template-columns:1fr 1fr">
      <?= csrf_field() ?>
      <div class="field" style="grid-column:1/-1">
        <label><?= e($lang === 'ar' ? 'العنوان' : 'Title') ?></label>
        <input class="input" name="title_ar" value="<?= e($row['title_ar']) ?>" required>
      </div>
      <div class="field" style="grid-column:1/-1">
        <label>EN</label>
        <input class="input" name="title_en" value="<?= e($row['title_en'] ?? '') ?>">
      </div>
      <div class="field">
        <label><?= e(t('sale')) ?> / <?= e(t('rent')) ?></label>
        <select class="select" name="deal_type">
          <option value="sale" <?= $row['deal_type']==='sale'?'selected':'' ?>><?= e(t('sale')) ?></option>
          <option value="rent" <?= $row['deal_type']==='rent'?'selected':'' ?>><?= e(t('rent')) ?></option>
        </select>
      </div>
      <div class="field"><label><?= e(t('price')) ?></label><input class="input" type="number" name="price" value="<?= e((string)$row['price']) ?>" required></div>
      <div class="field">
        <label><?= e(t('type')) ?></label>
        <select class="select" name="property_type_id">
          <?php foreach ($types as $t): ?>
            <option value="<?= (int)$t['id'] ?>" <?= (int)$row['property_type_id']===(int)$t['id']?'selected':'' ?>><?= e($lang==='en'?$t['name_en']:$t['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
          <div class="field">
            <label class="lbl"><?= e(t('reception_pieces')) ?></label>
            <input class="input" type="number" name="reception_pieces" min="0" max="20" step="1" value="<?= e((string)($row['reception_pieces'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('frontage')) ?> (<?= e(t('meters')) ?>)</label>
            <input class="input" type="number" name="frontage_m" min="0" step="0.1" value="<?= e((string)($row['frontage_m'] ?? '')) ?>">
          </div>
          <div class="field">
            <label class="lbl"><?= e(t('furnishing')) ?></label>
            <select name="is_furnished">
              <option value=""><?= e(t('not_specified')) ?></option>
              <option value="1" <?= ((string)($row['is_furnished'] ?? '') === '1') ? 'selected' : '' ?>><?= e(t('furnished')) ?></option>
              <option value="0" <?= ((string)($row['is_furnished'] ?? '') === '0') ? 'selected' : '' ?>><?= e(t('unfurnished')) ?></option>
            </select>
          </div>
      </div>
      <div class="field">
        <label><?= e(t('location')) ?></label>
        <select class="select" name="area_id">
          <option value="">—</option>
          <?php foreach ($areas as $a): ?>
            <option value="<?= (int)$a['id'] ?>" <?= (int)$row['area_id']===(int)$a['id']?'selected':'' ?>><?= e($lang==='en'?$a['name_en']:$a['name_ar']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label><?= e(t('rooms')) ?></label><input class="input" type="number" name="rooms" value="<?= e((string)$row['rooms']) ?>"></div>
      <div class="field"><label><?= e(t('baths')) ?></label><input class="input" type="number" name="bathrooms" value="<?= e((string)$row['bathrooms']) ?>"></div>
      <div class="field"><label><?= e(t('area_sqm')) ?></label><input class="input" type="number" step="0.01" name="area_sqm" value="<?= e((string)$row['area_sqm']) ?>"></div>
      <div class="field"><label><?= e($lang==='ar'?'الدور':'Floor') ?></label><input class="input" type="number" name="floor_no" value="<?= e((string)$row['floor_no']) ?>"></div>
      <div class="field">
        <label><?= e($lang==='ar'?'التشطيب':'Finishing') ?></label>
        <select class="select" name="finishing">
          <?php foreach (['semi','standard','lux'] as $f): ?>
            <option value="<?= $f ?>" <?= $row['finishing']===$f?'selected':'' ?>><?= e(finishing_label($f)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label><input type="checkbox" name="has_elevator" value="1" <?= !empty($row['has_elevator'])?'checked':'' ?>> <?= e($lang==='ar'?'أسانسير':'Elevator') ?></label></div>
      <div class="field"><label>Lat</label><input class="input" name="lat" value="<?= e((string)$row['lat']) ?>"></div>
      <div class="field"><label>Lng</label><input class="input" name="lng" value="<?= e((string)$row['lng']) ?>"></div>
      <div class="field"><label><?= e(t('phone')) ?></label><input class="input" name="contact_phone" value="<?= e($row['contact_phone'] ?? '') ?>"></div>
      <div class="field"><label>WhatsApp</label><input class="input" name="contact_whatsapp" value="<?= e($row['contact_whatsapp'] ?? '') ?>"></div>
      <div class="field" style="grid-column:1/-1">
        <label><?= e($lang==='ar'?'الوصف':'Description') ?></label>
        <textarea class="textarea" name="description_ar"><?= e($row['description_ar'] ?? '') ?></textarea>
      </div>
      <?php if ($media): ?>
        <div class="gallery-thumbs" style="grid-column:1/-1">
          <?php foreach ($media as $m): ?>
            <figure style="margin:0;display:grid;gap:4px;max-width:120px">         <img src="<?= e(listing_cover_url($m['file_path'])) ?>" alt="">         <?php if (!empty($m['is_cover'])): ?>           <span class="chip chip-gold" style="justify-content:center"><?= e($lang === 'ar' ? 'غلاف' : 'Cover') ?></span>         <?php else: ?>           <button class="btn btn-ghost" type="submit" name="cover_media" value="<?= (int)$m['id'] ?>"><?= e($lang === 'ar' ? 'تعيين كغلاف' : 'Set as cover') ?></button>         <?php endif; ?>         <button class="btn btn-ghost" type="submit" name="remove_media" value="<?= (int)$m['id'] ?>" onclick="return confirm('<?= e($lang === 'ar' ? 'إزالة هذه الصورة؟' : 'Remove this photo?') ?>')"><?= e($lang === 'ar' ? 'إزالة' : 'Remove') ?></button>       </figure>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="field" style="grid-column:1/-1">
        <label><?= e($lang==='ar'?'إضافة صور':'Add photos') ?></label>
        <input class="input" type="file" name="photos[]" accept="image/*" multiple>
      </div>
      <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit"><?= e(t('save')) ?></button></div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
