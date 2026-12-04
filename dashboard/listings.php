<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
require_role(['admin', 'owner', 'marketer', 'office', 'developer', 'seeker']);

$user = auth_user();
$isAdmin = ($user['role'] ?? '') === 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
            verify_csrf();
            $delId = (int)($_POST['id'] ?? 0);
                $chk = db()->prepare('SELECT property_id FROM listings WHERE id=?' . ($isAdmin ? "" : ' AND publisher_user_id=?'));
                    $chk->execute($isAdmin ? [$delId] : [$delId, (int)$user['id']]);
                        if ($prop = $chk->fetch()) {
                                    foreach (['listing_media', 'price_history', 'listing_status_log', 'favorites'] as $t) {
                                                    db()->prepare('DELETE FROM ' . $t . ' WHERE listing_id=?')->execute([$delId]);
                                    }
                                            db()->prepare('DELETE FROM listings WHERE id=?')->execute([$delId]);
                                                    db()->prepare('DELETE FROM properties WHERE id=? AND NOT EXISTS (SELECT 1 FROM listings WHERE property_id=properties.id)')->execute([(int)$prop['property_id']]);
                        }
                                flash('success', 'تم حذف الإعلان');
                                    redirect('/dashboard/listings.php');
}
$rows = [];
try {
    $stmt = db()->prepare('SELECT l.*, a.name_ar AS area_ar FROM listings l JOIN properties p ON p.id=l.property_id LEFT JOIN areas a ON a.id=p.area_id WHERE (? OR l.publisher_user_id=?) ORDER BY l.created_at DESC');
    $stmt->execute([$isAdmin ? 1 : 0, (int)$user['id']]);
    $rows = $stmt->fetchAll();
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
      <a class="btn btn-primary btn-sm" href="<?= e(url('/dashboard/listing-form.php')) ?>"><?= e(t('dash_add_listing')) ?></a>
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
              <a href="<?= e(url('/dashboard/listing-edit.php?id=' . $r['id'])) ?>"><?= e(current_lang()==='ar'?'تعديل':'Edit') ?></a>
                                      <form method="post" style="display:inline">
                                              <?= csrf_field() ?>
                                                              <input type="hidden" name="action" value="delete">
                                                                              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                                                              <button type="submit">حذف</button>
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
