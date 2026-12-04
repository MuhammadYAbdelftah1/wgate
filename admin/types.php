<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('types.manage');

$lang = current_lang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $nameAr = trim($_POST['name_ar'] ?? '');
    $nameEn = trim($_POST['name_en'] ?? '') ?: $nameAr;
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $nameEn) ?: ('type-' . time()));
    db()->prepare('INSERT INTO property_types (name_ar, name_en, slug, is_active, sort_order) VALUES (?, ?, ?, 1, ?)')
        ->execute([$nameAr, $nameEn, $slug, (int)($_POST['sort_order'] ?? 99)]);
    flash('success', $lang === 'ar' ? 'تمت إضافة النوع' : 'Type added');
    redirect('/admin/types.php');
}

$rows = db()->query('SELECT * FROM property_types ORDER BY sort_order, id')->fetchAll();
$pageTitle = t('admin_types');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('admin_types')) ?></h1>
    <form method="post" class="auth-card" style="width:100%;max-width:560px;margin-bottom:20px;display:grid;gap:10px;grid-template-columns:1fr 1fr">
      <?= csrf_field() ?>
      <div class="field"><label>AR</label><input class="input" name="name_ar" required></div>
      <div class="field"><label>EN</label><input class="input" name="name_en"></div>
      <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit"><?= e(t('save')) ?></button></div>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>AR</th><th>EN</th><th>slug</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e($r['name_ar']) ?></td><td><?= e($r['name_en']) ?></td><td><?= e($r['slug']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
