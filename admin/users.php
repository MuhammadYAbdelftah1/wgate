<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('users.manage');

$lang = current_lang();
$canStaff = is_super_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $target = db()->prepare('SELECT id, role, staff_role FROM users WHERE id=?');
    $target->execute([$id]);
    $target = $target->fetch();

    if ($target) {
        if ($action === 'activate') {
            db()->prepare("UPDATE users SET status='active' WHERE id=?")->execute([$id]);
        } elseif ($action === 'suspend' && ($target['role'] !== 'admin' || staff_role_of() === 'super_admin')) {
            db()->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$id]);
        } elseif ($action === 'set_staff' && $canStaff) {
            $sr = $_POST['staff_role'] ?? '';
            $allowed = ['super_admin', 'moderator', 'content', 'support', ''];
            if (in_array($sr, $allowed, true)) {
                if ($sr === '') {
                    // demote from admin staff → seeker platform role kept? keep as admin without staff loses access via null → treated as super. Better set role seeker or keep admin with support.
                    db()->prepare("UPDATE users SET role='admin', staff_role=NULL WHERE id=?")->execute([$id]);
                } else {
                    db()->prepare("UPDATE users SET role='admin', staff_role=? WHERE id=?")->execute([$sr, $id]);
                }
            }
        } elseif ($action === 'set_role' && $canStaff) {
            $role = $_POST['role'] ?? 'seeker';
            $allowedRoles = ['seeker', 'owner', 'marketer', 'office', 'developer', 'admin'];
            if (in_array($role, $allowedRoles, true) && (int)$target['id'] !== (int)auth_user()['id']) {
                if ($role === 'admin') {
                    db()->prepare("UPDATE users SET role='admin', staff_role=COALESCE(staff_role,'support') WHERE id=?")->execute([$id]);
                } else {
                    db()->prepare("UPDATE users SET role=?, staff_role=NULL WHERE id=?")->execute([$role, $id]);
                }
            }
        }
        flash('success', $lang === 'ar' ? 'تم التحديث' : 'Updated');
    }
    redirect('/admin/users.php');
}

$rows = db()->query('SELECT id, name, email, phone, role, staff_role, status, company_name, created_at FROM users ORDER BY created_at DESC')->fetchAll();
$pageTitle = t('admin_users');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('admin_users')) ?></h1>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= e(t('name')) ?></th>
            <th><?= e(t('email')) ?></th>
            <th><?= e(t('role')) ?></th>
            <th><?= e(t('staff_role')) ?></th>
            <th><?= e(t('status')) ?></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['name']) ?><div class="muted"><?= e($r['company_name'] ?? '') ?></div></td>
            <td><?= e($r['email']) ?></td>
            <td><?= e($r['role']) ?></td>
            <td><?= e($r['staff_role'] ?? '—') ?></td>
            <td><span class="status-pill"><?= e($r['status']) ?></span></td>
            <td>
              <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center">
                <form method="post" style="display:inline-flex;gap:6px">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <?php if ($r['status'] !== 'active'): ?>
                    <button class="btn btn-primary btn-sm" name="action" value="activate"><?= e($lang === 'ar' ? 'تفعيل' : 'Activate') ?></button>
                  <?php elseif ((int)$r['id'] !== (int)auth_user()['id']): ?>
                    <button class="btn btn-outline btn-sm" name="action" value="suspend"><?= e($lang === 'ar' ? 'إيقاف' : 'Suspend') ?></button>
                  <?php endif; ?>
                </form>
                <?php if ($canStaff && (int)$r['id'] !== (int)auth_user()['id']): ?>
                  <form method="post" style="display:inline-flex;gap:6px;align-items:center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <select class="select" name="staff_role" style="min-height:36px;padding:4px 8px">
                      <option value=""><?= e($lang==='ar'?'بدون طاقم':'No staff') ?></option>
                      <?php foreach (['super_admin','moderator','content','support'] as $sr): ?>
                        <option value="<?= $sr ?>" <?= ($r['staff_role'] ?? '') === $sr ? 'selected' : '' ?>><?= $sr ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-accent btn-sm" name="action" value="set_staff"><?= e(t('save')) ?></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
