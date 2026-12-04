<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('projects.review');

$lang = current_lang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['action'] === 'approve' ? 'published' : 'archived';
    db()->prepare('UPDATE projects SET status=? WHERE id=?')->execute([$status, (int)$_POST['id']]);
    flash('success', $lang === 'ar' ? 'تم التحديث' : 'Updated');
    redirect('/admin/projects.php');
}

$rows = db()->query("SELECT p.*, u.name AS developer FROM projects p JOIN users u ON u.id=p.developer_user_id ORDER BY FIELD(p.status,'pending','published','draft','archived'), p.created_at DESC")->fetchAll();
$pageTitle = t('nav_projects');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('nav_projects')) ?></h1>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e($lang === 'ar' ? 'المشروع' : 'Project') ?></th><th><?= e($lang === 'ar' ? 'المطور' : 'Developer') ?></th><th><?= e(t('status')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['name_ar']) ?></td>
            <td><?= e($r['developer']) ?></td>
            <td><?= e($r['status']) ?></td>
            <td>
              <?php if ($r['status'] === 'pending'): ?>
              <form method="post" style="display:inline-flex;gap:6px">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-primary btn-sm" name="action" value="approve"><?= e(t('approve')) ?></button>
                <button class="btn btn-outline btn-sm" name="action" value="reject"><?= e(t('reject')) ?></button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4"><?= e(t('no_results')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
