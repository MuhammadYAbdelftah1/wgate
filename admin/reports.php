<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('reports.handle');

$lang = current_lang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    db()->prepare('UPDATE reports SET status=?, admin_note=? WHERE id=?')
        ->execute([$_POST['status'] ?? 'resolved', trim($_POST['admin_note'] ?? ''), (int)$_POST['id']]);
    flash('success', $lang === 'ar' ? 'تم تحديث البلاغ' : 'Report updated');
    redirect('/admin/reports.php');
}

$rows = db()->query("SELECT r.*, l.title_ar, u.name AS reporter
  FROM reports r
  LEFT JOIN listings l ON l.id=r.listing_id
  LEFT JOIN users u ON u.id=r.reporter_user_id
  ORDER BY FIELD(r.status,'open','reviewing','resolved','dismissed'), r.created_at DESC")->fetchAll();

$pageTitle = t('admin_reports');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('admin_reports')) ?></h1>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= e(t('listing')) ?></th>
            <th><?= e($lang === 'ar' ? 'النوع' : 'Type') ?></th>
            <th><?= e(t('status')) ?></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td>
              <?php if ($r['listing_id']): ?>
                <a href="<?= e(url('/listing.php?id=' . $r['listing_id'])) ?>"><?= e($r['title_ar'] ?? ('#' . $r['listing_id'])) ?></a>
              <?php else: ?>—<?php endif; ?>
              <div class="muted"><?= e($r['message'] ?? '') ?></div>
            </td>
            <td><?= e($r['report_type']) ?></td>
            <td><?= e($r['status']) ?></td>
            <td>
              <form method="post" style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <select class="select" name="status">
                  <option value="reviewing">reviewing</option>
                  <option value="resolved">resolved</option>
                  <option value="dismissed">dismissed</option>
                </select>
                <button class="btn btn-primary btn-sm" type="submit"><?= e(t('save')) ?></button>
              </form>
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
