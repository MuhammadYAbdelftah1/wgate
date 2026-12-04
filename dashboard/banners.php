<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_login();
$user = auth_user();
require_role(['admin', 'owner', 'marketer', 'office', 'developer', 'seeker']);
$pdo = db();
$lang = current_lang();
$uid = current_user_id();
$isAdmin = user_has_role('admin');
$placements = banner_placements();
$packages = banner_packages();
$statusLabels = [
  'pending' => $lang === 'ar' ? 'قيد الانتظار' : 'Pending',
  'approved' => $lang === 'ar' ? 'معتمد' : 'Approved',
  'rejected' => $lang === 'ar' ? 'مرفوض' : 'Rejected',
  'paused' => $lang === 'ar' ? 'متوقف مؤقتًا' : 'Paused',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Delete one of my own banners (an admin may delete any banner).
  if (!empty($_POST['delete_banner'])) {
    $bid = (int)$_POST['delete_banner'];
    $st = $pdo->prepare('SELECT id, image_path FROM banners WHERE id=? AND (user_id=? OR ?)');
    $st->execute([$bid, $uid, $isAdmin ? 1 : 0]);
    $row = $st->fetch();
    if ($row) {
      $pdo->prepare('DELETE FROM banners WHERE id=?')->execute([$bid]);
      if ($row['image_path'] !== 'banner-placeholder.jpg') {
        $f = (strpos($row['image_path'], '/') === 0) ? $row['image_path'] : (UPLOAD_DIR . '/' . $row['image_path']);
        if (is_file($f)) { @unlink($f); }
      }
      flash('success', $lang === 'ar' ? 'تم حذف الإعلان' : 'Banner deleted');
    }
    redirect('/dashboard/banners.php');
  }

  // Create a banner. Non-admin banners start pending (selection recorded only, no online payment).
  $titleAr = trim($_POST['title_ar'] ?? '');
  $titleEn = trim($_POST['title_en'] ?? '');
  $linkUrl = trim($_POST['link_url'] ?? '');
  $placement = $_POST['placement'] ?? 'homepage';
  $package = $_POST['package'] ?? 'starter';
  if (!isset($placements[$placement])) { $placement = 'homepage'; }
  if (!isset($packages[$package])) { $package = 'starter'; }
  $price = (float)$packages[$package]['price'];
  $startsAt = trim($_POST['starts_at'] ?? '') ?: null;
  $endsAt = trim($_POST['ends_at'] ?? '') ?: null;
  $imagePath = '';
  if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $_FILES['image']['size'] <= (MAX_UPLOAD_MB * 1024 * 1024)) {
      $dir = UPLOAD_DIR . '/banners';
      if (!is_dir($dir)) { mkdir($dir, 0755, true); }
      $name = 'banner_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
      if (move_uploaded_file($_FILES['image']['tmp_name'], $dir . '/' . $name)) {
        $imagePath = 'banners/' . $name;
      }
    }
  }
  if ($titleAr !== '' && $imagePath !== '') {
    $status = $isAdmin ? 'approved' : 'pending';
    $active = $isAdmin ? 1 : 0;
    $pdo->prepare('INSERT INTO banners (title_ar, title_en, image_path, link_url, placement, user_id, package, price_monthly, status, starts_at, ends_at, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,0)')
      ->execute([$titleAr, $titleEn ?: null, $imagePath, $linkUrl ?: null, $placement, $uid, $package, $price, $status, $startsAt, $endsAt, $active]);
    flash('success', $isAdmin
      ? ($lang === 'ar' ? 'تم إنشاء الإعلان ونشره' : 'Banner created and published')
      : ($lang === 'ar' ? 'تم إرسال الإعلان للمراجعة وسيظهر بعد الموافقة' : 'Banner submitted for review and will show after approval'));
  } else {
    flash('error', $lang === 'ar' ? 'العنوان والصورة مطلوبان' : 'Title and image are required');
  }
  redirect('/dashboard/banners.php');
}

try {
  if ($isAdmin) {
    $banners = $pdo->query('SELECT * FROM banners ORDER BY created_at DESC')->fetchAll();
  } else {
    $st = $pdo->prepare('SELECT * FROM banners WHERE user_id=? ORDER BY created_at DESC');
    $st->execute([$uid]);
    $banners = $st->fetchAll();
  }
} catch (Throwable $e) {
  $banners = [];
}
$pageTitle = t('dash_banners');
require __DIR__ . '/../includes/header.php';
?>
<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('dash_banners')) ?></h1>
    <p class="muted"><?= e(t('banners_note')) ?></p>
    <form method="post" enctype="multipart/form-data" class="auth-card" style="width:100%;max-width:640px;margin-bottom:20px">
      <?= csrf_field() ?>
      <div class="field"><label><?= e($lang === 'ar' ? 'عنوان الإعلان' : 'Banner title') ?></label><input class="input" name="title_ar" required></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'العنوان بالإنجليزية' : 'Title in English') ?></label><input class="input" name="title_en"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'رابط الإعلان' : 'Banner link') ?></label><input class="input" name="link_url" placeholder="https://"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'مكان الظهور' : 'Placement') ?></label><select class="input" name="placement">
        <?php foreach ($placements as $key => $p): ?>
          <option value="<?= e($key) ?>"><?= e($p['label_ar']) ?> — <?= number_format((float)$p['price'], 0) ?> <?= e($lang === 'ar' ? 'ج.م/شهر' : 'EGP/month') ?></option>
        <?php endforeach; ?>
      </select></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'الباقة' : 'Package') ?></label><select class="input" name="package">
        <?php foreach ($packages as $key => $p): ?>
          <option value="<?= e($key) ?>"><?= e($p['label_ar']) ?> — <?= number_format((float)$p['price'], 0) ?> <?= e($lang === 'ar' ? 'ج.م/شهر' : 'EGP/month') ?></option>
        <?php endforeach; ?>
      </select></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'من' : 'From') ?></label><input class="input" type="date" name="starts_at"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'إلى' : 'To') ?></label><input class="input" type="date" name="ends_at"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'صورة الإعلان' : 'Banner image') ?></label><input class="input" type="file" name="image" accept="image/*" required></div>
      <p class="muted"><?= e($lang === 'ar' ? 'تسجيل اختيار فقط — لا يوجد دفع إلكتروني. الإعلان يظهر بعد موافقة الإدارة.' : 'Selection is recorded only — no online payment. The banner shows after admin approval.') ?></p>
      <button class="btn btn-primary" type="submit"><?= e(t('save')) ?></button>
    </form>
    <?php if (!$banners): ?>
      <p class="muted"><?= e(t('banners_empty')) ?></p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e($lang === 'ar' ? 'الإعلان' : 'Banner') ?></th>
            <th><?= e($lang === 'ar' ? 'المكان' : 'Placement') ?></th>
            <th><?= e($lang === 'ar' ? 'الباقة' : 'Package') ?></th>
            <th><?= e($lang === 'ar' ? 'السعر/شهر' : 'Price/month') ?></th>
            <th><?= e($lang === 'ar' ? 'الحالة' : 'Status') ?></th>
            <th></th>
          </tr></thead>
          <tbody>
            <?php foreach ($banners as $b): ?>
              <tr>
                <td><?= e($lang === 'en' && !empty($b['title_en']) ? $b['title_en'] : $b['title_ar']) ?></td>
                <td><?= e($placements[$b['placement']]['label_ar'] ?? $b['placement']) ?></td>
                <td><?= e($packages[$b['package']]['label_ar'] ?? ($b['package'] ?? '—')) ?></td>
                <td><?= number_format((float)$b['price_monthly'], 0) ?> <?= e($lang === 'ar' ? 'ج.م' : 'EGP') ?></td>
                <td><?= e($statusLabels[$b['status']] ?? $b['status']) ?></td>
                <td>
                  <form method="post" style="display:inline" onsubmit="return confirm('<?= e($lang === 'ar' ? 'حذف هذا الإعلان؟' : 'Delete this banner?') ?>')">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost" type="submit" name="delete_banner" value="<?= (int)$b['id'] ?>"><?= e($lang === 'ar' ? 'حذف' : 'Delete') ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>