<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('banners.manage');
$pdo = db();
$lang = current_lang();
$uid = current_user_id();
$placements = banner_placements();
$packages = banner_packages();
$statusLabels = [
  'pending' => $lang === 'ar' ? 'قيد الانتظار' : 'Pending',
  'approved' => $lang === 'ar' ? 'معتمد' : 'Approved',
  'rejected' => $lang === 'ar' ? 'مرفوض' : 'Rejected',
  'paused' => $lang === 'ar' ? 'متوقف مؤقتًا' : 'Paused',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Moderation actions on any banner.
  if (!empty($_POST['banner_action']) && !empty($_POST['banner_id'])) {
    $bid = (int)$_POST['banner_id'];
    $action = $_POST['banner_action'];
    if ($action === 'approve' || $action === 'resume') {
      $pdo->prepare("UPDATE banners SET status='approved', is_active=1 WHERE id=?")->execute([$bid]);
      flash('success', $lang === 'ar' ? 'تم اعتماد الإعلان' : 'Banner approved');
    } elseif ($action === 'reject') {
      $pdo->prepare("UPDATE banners SET status='rejected', is_active=0 WHERE id=?")->execute([$bid]);
      flash('success', $lang === 'ar' ? 'تم رفض الإعلان' : 'Banner rejected');
    } elseif ($action === 'pause') {
      $pdo->prepare("UPDATE banners SET status='paused', is_active=0 WHERE id=?")->execute([$bid]);
      flash('success', $lang === 'ar' ? 'تم إيقاف الإعلان مؤقتًا' : 'Banner paused');
    } elseif ($action === 'delete') {
      $st = $pdo->prepare('SELECT image_path FROM banners WHERE id=?');
      $st->execute([$bid]);
      $row = $st->fetch();
      if ($row) {
        $pdo->prepare('DELETE FROM banners WHERE id=?')->execute([$bid]);
        if ($row['image_path'] !== 'banner-placeholder.jpg') {
          $f = (strpos($row['image_path'], '/') === 0) ? $row['image_path'] : (UPLOAD_DIR . '/' . $row['image_path']);
          if (is_file($f)) { @unlink($f); }
        }
        flash('success', $lang === 'ar' ? 'تم حذف الإعلان' : 'Banner deleted');
      }
    }
    redirect('/admin/banners.php');
  }

  // Admin creates a banner directly (approved at once).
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
  $imagePath = 'banner-placeholder.jpg';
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
  if ($titleAr !== '') {
    $pdo->prepare('INSERT INTO banners (title_ar, title_en, image_path, link_url, placement, user_id, package, price_monthly, status, starts_at, ends_at, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,0)')
      ->execute([$titleAr, $titleEn ?: null, $imagePath, $linkUrl ?: null, $placement, $uid, $package, $price, 'approved', $startsAt, $endsAt, 1]);
    flash('success', $lang === 'ar' ? 'تم إنشاء الإعلان ونشره' : 'Banner created and published');
  } else {
    flash('error', $lang === 'ar' ? 'العنوان مطلوب' : 'Title is required');
  }
  redirect('/admin/banners.php');
}

$rows = $pdo->query('SELECT b.*, u.name AS owner_name, u.email AS owner_email FROM banners b LEFT JOIN users u ON u.id = b.user_id ORDER BY b.created_at DESC')->fetchAll();
$pageTitle = t('admin_banners');
require __DIR__ . '/../includes/header.php';
?>
<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('admin_banners')) ?></h1>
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
      <div class="field"><label><?= e($lang === 'ar' ? 'صورة الإعلان' : 'Banner image') ?></label><input class="input" type="file" name="image" accept="image/*"></div>
      <p class="muted"><?= e($lang === 'ar' ? 'إعلان ينشئه المدير يُنشر مباشرة.' : 'A banner created by an admin is published at once.') ?></p>
      <button class="btn btn-primary" type="submit"><?= e(t('save')) ?></button>
    </form>
    <?php if (!$rows): ?>
      <p class="muted"><?= e(t('banners_empty')) ?></p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr>
            <th><?= e($lang === 'ar' ? 'الإعلان' : 'Banner') ?></th>
            <th><?= e($lang === 'ar' ? 'المالك' : 'Owner') ?></th>
            <th><?= e($lang === 'ar' ? 'المكان' : 'Placement') ?></th>
            <th><?= e($lang === 'ar' ? 'الباقة' : 'Package') ?></th>
            <th><?= e($lang === 'ar' ? 'السعر/شهر' : 'Price/month') ?></th>
            <th><?= e($lang === 'ar' ? 'الحالة' : 'Status') ?></th>
            <th><?= e($lang === 'ar' ? 'إجراءات' : 'Actions') ?></th>
          </tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= e($r['title_ar']) ?></td>
                <td><?= e($r['owner_name'] ?? '') ?><?= !empty($r['owner_email']) ? '<br><span class="muted">' . e($r['owner_email']) . '</span>' : '' ?></td>
                <td><?= e($placements[$r['placement']]['label_ar'] ?? $r['placement']) ?></td>
                <td><?= e($packages[$r['package']]['label_ar'] ?? ($r['package'] ?? '—')) ?></td>
                <td><?= number_format((float)$r['price_monthly'], 0) ?> <?= e($lang === 'ar' ? 'ج.م' : 'EGP') ?></td>
                <td><?= e($statusLabels[$r['status']] ?? $r['status']) ?></td>
                <td>
                  <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="banner_id" value="<?= (int)$r['id'] ?>">
                    <?php if ($r['status'] === 'pending' || $r['status'] === 'rejected'): ?>
                      <button class="btn btn-ghost" type="submit" name="banner_action" value="approve"><?= e($lang === 'ar' ? 'اعتماد' : 'Approve') ?></button>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'pending'): ?>
                      <button class="btn btn-ghost" type="submit" name="banner_action" value="reject"><?= e($lang === 'ar' ? 'رفض' : 'Reject') ?></button>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'approved'): ?>
                      <button class="btn btn-ghost" type="submit" name="banner_action" value="pause"><?= e($lang === 'ar' ? 'إيقاف مؤقت' : 'Pause') ?></button>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'paused'): ?>
                      <button class="btn btn-ghost" type="submit" name="banner_action" value="resume"><?= e($lang === 'ar' ? 'استئناف' : 'Resume') ?></button>
                    <?php endif; ?>
                    <button class="btn btn-ghost" type="submit" name="banner_action" value="delete" onclick="return confirm('<?= e($lang === 'ar' ? 'حذف هذا الإعلان؟' : 'Delete this banner?') ?>')"><?= e($lang === 'ar' ? 'حذف' : 'Delete') ?></button>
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