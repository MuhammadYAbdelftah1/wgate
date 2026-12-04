<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('duplicates.merge');

$lang = current_lang();
$propertyId = (int)($_GET['property_id'] ?? 0);
$candidates = [];
$source = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $keep = (int)($_POST['keep_id'] ?? 0);
    $merge = (int)($_POST['merge_id'] ?? 0);
    if (merge_properties($keep, $merge, (int)auth_user()['id'])) {
        flash('success', $lang === 'ar' ? 'تم دمج السجلات مع الحفاظ على الإعلانات والتاريخ' : 'Merged — listings & history kept');
    } else {
        flash('error', $lang === 'ar' ? 'فشل الدمج' : 'Merge failed');
    }
    redirect('/admin/duplicates.php?property_id=' . $keep);
}

// Auto scan: properties that have near-duplicates
$scan = [];
try {
    $scan = db()->query("SELECT p.id, p.property_code, p.title_ar, p.area_sqm, p.rooms, a.name_ar AS area_ar, t.name_ar AS type_ar,
        (SELECT COUNT(*) FROM properties p2
          WHERE p2.id<>p.id AND p2.status='active'
            AND p2.property_type_id=p.property_type_id
            AND (p.area_id IS NULL OR p2.area_id=p.area_id)
            AND (p.area_sqm IS NULL OR p2.area_sqm BETWEEN p.area_sqm*0.85 AND p.area_sqm*1.15)
        ) AS near_count
      FROM properties p
      LEFT JOIN areas a ON a.id=p.area_id
      JOIN property_types t ON t.id=p.property_type_id
      WHERE p.status='active'
      HAVING near_count > 0
      ORDER BY near_count DESC, p.id DESC
      LIMIT 40")->fetchAll();
} catch (Throwable $e) {
}

if ($propertyId > 0) {
    $st = db()->prepare("SELECT p.*, a.name_ar AS area_ar, t.name_ar AS type_ar FROM properties p LEFT JOIN areas a ON a.id=p.area_id JOIN property_types t ON t.id=p.property_type_id WHERE p.id=?");
    $st->execute([$propertyId]);
    $source = $st->fetch();
    if ($source) {
        $candidates = find_duplicate_candidates($propertyId);
    }
}

$pageTitle = t('admin_duplicates');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('admin_duplicates')) ?></h1>
    <p class="muted"><?= e($lang==='ar'?'كشف تقريبي حسب المنطقة والنوع والمساحة والغرف — ثم دمج يدوي مع حفظ التاريخ.':'Heuristic match by area/type/size/rooms — then manual merge keeping history.') ?></p>

    <div class="table-wrap" style="margin-bottom:24px">
      <table>
        <thead><tr><th>#</th><th><?= e(t('property')) ?></th><th><?= e($lang==='ar'?'مرشحين':'Near') ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($scan as $r): ?>
          <tr>
            <td><?= e($r['property_code']) ?></td>
            <td><?= e($r['title_ar']) ?><div class="muted"><?= e($r['area_ar'] ?? '') ?> · <?= e($r['type_ar']) ?> · <?= $r['area_sqm']?(int)$r['area_sqm'].' m²':'' ?></div></td>
            <td><?= (int)$r['near_count'] ?></td>
            <td><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/duplicates.php?property_id='.$r['id'])) ?>"><?= e($lang==='ar'?'مراجعة':'Review') ?></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$scan): ?><tr><td colspan="4"><?= e(t('no_results')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($source): ?>
      <h2 style="color:var(--forest)"><?= e($source['title_ar']) ?> · <?= e($source['property_code']) ?></h2>
      <?php if (!$candidates): ?>
        <p class="muted"><?= e($lang==='ar'?'لا مرشحين قريبين.':'No close candidates.') ?></p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th><?= e(t('property')) ?></th><th><?= e(t('area_sqm')) ?></th><th><?= e(t('rooms')) ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($candidates as $c): ?>
              <tr>
                <td><?= e($c['title_ar']) ?><div class="muted"><?= e($c['property_code']) ?> · <?= e($c['area_ar'] ?? '') ?></div></td>
                <td><?= $c['area_sqm'] ? (int)$c['area_sqm'] : '—' ?></td>
                <td><?= $c['rooms'] !== null ? (int)$c['rooms'] : '—' ?></td>
                <td>
                  <form method="post" onsubmit="return confirm('Merge into <?= e($source['property_code']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="keep_id" value="<?= (int)$source['id'] ?>">
                    <input type="hidden" name="merge_id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-accent btn-sm" type="submit"><?= e($lang==='ar'?'دمج في الحالي':'Merge into current') ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
