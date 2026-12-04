<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
require_role(['developer']);

$user = auth_user();
$lang = current_lang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    db()->prepare('INSERT INTO projects (developer_user_id, name_ar, name_en, description_ar, description_en, city_ar, city_en, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            (int)$user['id'],
            trim($_POST['name_ar'] ?? ''),
            trim($_POST['name_en'] ?? '') ?: null,
            trim($_POST['description_ar'] ?? ''),
            trim($_POST['description_en'] ?? '') ?: null,
            trim($_POST['city_ar'] ?? 'الزقازيق'),
            trim($_POST['city_en'] ?? 'Zagazig'),
            'pending',
        ]);
    flash('success', $lang === 'ar' ? 'تم إرسال المشروع للمراجعة' : 'Project submitted for review');
    redirect('/dashboard/projects.php');
}

$rows = db()->prepare('SELECT * FROM projects WHERE developer_user_id=? ORDER BY created_at DESC');
$rows->execute([(int)$user['id']]);
$rows = $rows->fetchAll();

$pageTitle = t('dash_projects');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('dash_projects')) ?></h1>
    <form method="post" class="auth-card" style="width:100%;max-width:640px;margin-bottom:24px">
      <div class="field"><label><?= e($lang === 'ar' ? 'اسم المشروع' : 'Project name') ?></label><input class="input" name="name_ar" required></div>
      <div class="field"><label>Name EN</label><input class="input" name="name_en"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'المدينة' : 'City') ?></label><input class="input" name="city_ar" value="الزقازيق"><input class="input" name="city_en" value="Zagazig" style="margin-top:8px"></div>
      <div class="field"><label><?= e($lang === 'ar' ? 'الوصف' : 'Description') ?></label><textarea class="textarea" name="description_ar"></textarea></div>
      <button class="btn btn-primary" type="submit"><?= e(t('submit')) ?></button>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e($lang === 'ar' ? 'المشروع' : 'Project') ?></th><th><?= e(t('status')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr><td><?= e($r['name_ar']) ?></td><td><span class="status-pill <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
