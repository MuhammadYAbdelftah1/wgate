<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('listings.review');

$lang = current_lang();
$statusFilter = $_GET['status'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $pdo = db();
    $cur = $pdo->prepare('SELECT status, property_id, price, deal_type FROM listings WHERE id=?');
    $cur->execute([$id]);
    $listing = $cur->fetch();
    if ($listing) {
        $map = [
            'approve' => 'published',
            'reject' => 'rejected',
            'pause' => 'paused',
            'feature' => null,
        ];
        if ($action === 'feature') {
            if (!can('listings.feature')) {
                flash('error', $lang === 'ar' ? 'لا صلاحية للتمييز' : 'No feature permission');
                redirect('/admin/listings.php');
            }
            $pdo->prepare('UPDATE listings SET is_featured=1, featured_until=DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id=?')->execute([$id]);
        } elseif (isset($map[$action]) && $map[$action]) {
            $new = $map[$action];
            $pdo->prepare('UPDATE listings SET status=?, published_at=IF(?="published", COALESCE(published_at, NOW()), published_at), reject_reason=? WHERE id=?')
                ->execute([$new, $new, trim($_POST['reason'] ?? '') ?: null, $id]);
            $pdo->prepare('INSERT INTO listing_status_log (listing_id, old_status, new_status, changed_by, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $listing['status'], $new, (int)auth_user()['id'], $action]);
            if ($new === 'published') {
                $pdo->prepare('INSERT INTO price_history (property_id, listing_id, price, deal_type, note) VALUES (?, ?, ?, ?, ?)')
                    ->execute([(int)$listing['property_id'], $id, $listing['price'], $listing['deal_type'], 'نشر']);
            }
        }
        flash('success', $lang === 'ar' ? 'تم التحديث' : 'Updated');
    }
    redirect('/admin/listings.php' . ($statusFilter ? '?status=' . urlencode($statusFilter) : ''));
}

$sql = "SELECT l.*, u.name AS publisher, a.name_ar AS area_ar
        FROM listings l
        JOIN users u ON u.id=l.publisher_user_id
        JOIN properties p ON p.id=l.property_id
        LEFT JOIN areas a ON a.id=p.area_id";
$params = [];
if ($statusFilter !== '') {
    $sql .= ' WHERE l.status=?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY FIELD(l.status,"pending","published","paused","rejected","draft","expired","sold","rented"), l.created_at DESC LIMIT 100';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = t('admin_listings');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap">
      <h1 style="margin:0"><?= e(t('admin_listings')) ?></h1>
      <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <a class="btn btn-primary btn-sm" href="<?= e(url('/dashboard/add-flow.php?goal=listing&return=admin_listings&reset=1')) ?>">+ <?= e(t('dash_add_listing')) ?></a>
        <div class="chip-cloud">
          <a class="chip <?= $statusFilter===''?'active':'' ?>" href="<?= e(url('/admin/listings.php')) ?>"><?= e(t('any')) ?></a>
          <a class="chip <?= $statusFilter==='pending'?'active':'' ?>" href="<?= e(url('/admin/listings.php?status=pending')) ?>"><?= e(t('st_pending')) ?></a>
          <a class="chip <?= $statusFilter==='published'?'active':'' ?>" href="<?= e(url('/admin/listings.php?status=published')) ?>"><?= e(t('st_published')) ?></a>
        </div>
      </div>
    </div>
    <div class="table-wrap" style="margin-top:16px">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th><?= e(t('listing')) ?></th>
            <th><?= e(t('price')) ?></th>
            <th><?= e(t('status')) ?></th>
            <th><?= e($lang === 'ar' ? 'إجراءات' : 'Actions') ?></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['listing_code']) ?></td>
            <td>
              <a href="<?= e(url('/listing.php?id=' . $r['id'])) ?>"><?= e($r['title_ar']) ?></a>
              <div class="muted"><?= e($r['publisher']) ?> · <?= e($r['area_ar'] ?? '') ?></div>
            </td>
            <td><?= e(format_price($r['price'])) ?></td>
            <td><span class="status-pill <?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span><?= $r['is_featured'] ? ' ★' : '' ?></td>
            <td>
              <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center">
                <a class="btn btn-outline btn-sm" href="<?= e(url('/listing.php?id=' . (int)$r['id'])) ?>" target="_blank" rel="noopener"><?= e($lang === 'ar' ? 'عرض' : 'View') ?></a>
                <a class="btn btn-outline btn-sm" href="<?= e(url('/dashboard/listing-edit.php?id=' . (int)$r['id'])) ?>"><?= e($lang === 'ar' ? 'تعديل' : 'Edit') ?></a>
                <form method="post" style="display:flex;flex-wrap:wrap;gap:6px">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <?php if ($r['status'] === 'pending'): ?>
                    <button class="btn btn-primary btn-sm" name="action" value="approve"><?= e(t('approve')) ?></button>
                    <button class="btn btn-outline btn-sm" name="action" value="reject"><?= e(t('reject')) ?></button>
                  <?php endif; ?>
                  <?php if ($r['status'] === 'published'): ?>
                    <button class="btn btn-outline btn-sm" name="action" value="pause"><?= e(t('pause')) ?></button>
                    <button class="btn btn-accent btn-sm" name="action" value="feature"><?= e(t('feature')) ?></button>
                  <?php endif; ?>
                </form>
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
