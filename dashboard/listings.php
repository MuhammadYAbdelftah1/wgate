<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_publisher();

$user = auth_user();
$uid = (int)$user['id'];
$isAdmin = is_admin_user($user);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $delId = (int)($_POST['id'] ?? 0);
    $chk = db()->prepare(
        'SELECT property_id FROM listings WHERE id = ?'
        . ($isAdmin ? '' : ' AND publisher_user_id = ?')
        . ' LIMIT 1'
    );
    $chk->execute($isAdmin ? [$delId] : [$delId, $uid]);
    if ($prop = $chk->fetch()) {
        foreach (['listing_media', 'price_history', 'listing_status_log', 'favorites'] as $t) {
            db()->prepare('DELETE FROM ' . $t . ' WHERE listing_id = ?')->execute([$delId]);
        }
        $del = db()->prepare(
            'DELETE FROM listings WHERE id = ?'
            . ($isAdmin ? '' : ' AND publisher_user_id = ?')
        );
        $del->execute($isAdmin ? [$delId] : [$delId, $uid]);
        db()->prepare(
            'DELETE FROM properties WHERE id = ? AND NOT EXISTS (SELECT 1 FROM listings WHERE property_id = properties.id)'
        )->execute([(int)$prop['property_id']]);
        flash('success', current_lang() === 'ar' ? 'تم حذف الإعلان' : 'Listing deleted');
    } else {
        flash('error', current_lang() === 'ar' ? 'غير مسموح بحذف هذا الإعلان' : 'Not allowed to delete this listing');
    }
    redirect('/dashboard/listings.php');
}

$rows = [];
try {
    if ($isAdmin) {
        $stmt = db()->query(
            'SELECT l.*, a.name_ar AS area_ar
             FROM listings l
             JOIN properties p ON p.id = l.property_id
             LEFT JOIN areas a ON a.id = p.area_id
             ORDER BY l.created_at DESC'
        );
        $rows = $stmt->fetchAll();
    } else {
        $stmt = db()->prepare(
            'SELECT l.*, a.name_ar AS area_ar
             FROM listings l
             JOIN properties p ON p.id = l.property_id
             LEFT JOIN areas a ON a.id = p.area_id
             WHERE l.publisher_user_id = ?
             ORDER BY l.created_at DESC'
        );
        $stmt->execute([$uid]);
        $rows = $stmt->fetchAll();
    }
} catch (Throwable $e) {
}

$pageTitle = t('dash_my_listings');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:16px">
      <h1 style="margin:0"><?= e(t('dash_my_listings')) ?></h1>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/dashboard/add-flow.php?goal=listing&return=dash_listings&reset=1')) ?>">+ <?= e(t('dash_add_listing')) ?></a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th><?= e(t('listing')) ?></th>
            <th><?= e(t('price')) ?></th>
            <th><?= e(t('status')) ?></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['listing_code']) ?></td>
            <td><?= e($r['title_ar']) ?><div class="muted"><?= e($r['area_ar'] ?? '') ?></div></td>
            <td><?= e(format_price($r['price'])) ?></td>
            <td><span class="status-pill <?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span></td>
            <td style="white-space:nowrap">
              <a href="<?= e(url('/listing.php?id=' . $r['id'])) ?>"><?= e(t('details')) ?></a>
              ·
              <a href="<?= e(url('/dashboard/listing-edit.php?id=' . $r['id'])) ?>"><?= e(current_lang() === 'ar' ? 'تعديل' : 'Edit') ?></a>
              <form method="post" style="display:inline" onsubmit="return confirm('<?= e(current_lang() === 'ar' ? 'حذف هذا الإعلان؟' : 'Delete this listing?') ?>')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button type="submit"><?= e(current_lang() === 'ar' ? 'حذف' : 'Delete') ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?>
          <tr><td colspan="5"><?= e(t('no_results')) ?></td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
