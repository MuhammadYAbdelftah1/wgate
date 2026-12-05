<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_access();
require_perm('areas.manage');

$lang = current_lang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_area' && can('areas.manage')) {
        db()->prepare('INSERT INTO areas (district_id, name_ar, name_en, kind, is_active) VALUES (?, ?, ?, ?, 1)')
            ->execute([
                ($_POST['district_id'] ?? '') !== '' ? (int)$_POST['district_id'] : null,
                trim($_POST['name_ar'] ?? ''),
                trim($_POST['name_en'] ?? '') ?: trim($_POST['name_ar'] ?? ''),
                $_POST['kind'] ?? 'market',
            ]);
        $newId = (int) db()->lastInsertId();
        // Same cycle: stay here and open unit form for the new area (no re-navigation)
        flash('success', $lang === 'ar' ? 'تمت إضافة المنطقة — أكمل النوع ثم الوحدة' : 'Area added — continue with type then unit');
        redirect('/dashboard/add-flow.php?goal=unit&return=admin_units&reset=1&area_id=' . $newId);
    }

    

    redirect('/admin/areas.php');
}

$districts = db()->query('SELECT * FROM districts ORDER BY sort_order')->fetchAll();
$areas = db()->query('SELECT a.*, d.name_ar AS district_ar,
    (SELECT COUNT(*) FROM units u WHERE u.area_id=a.id) AS units_count
  FROM areas a
  LEFT JOIN districts d ON d.id=a.district_id
  ORDER BY a.kind, a.sort_order, a.id')->fetchAll();



$pageTitle = t('admin_areas');
require __DIR__ . '/../includes/header.php';
?>

<div class="panel-layout">
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="panel-main">
    <h1><?= e(t('admin_areas')) ?></h1>
    <p class="muted"><?= e(t('after_area_add_unit')) ?></p>

    <div class="grid-2" style="align-items:start;margin-bottom:24px">
      <form method="post" class="auth-card" style="width:100%;max-width:none;display:grid;gap:10px;grid-template-columns:1fr 1fr">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_area">
        <h3 style="grid-column:1/-1;margin:0;color:var(--forest)"><?= e(t('add_area')) ?></h3>
        <div class="field"><label>AR</label><input class="input" name="name_ar" required></div>
        <div class="field"><label>EN</label><input class="input" name="name_en"></div>
        <div class="field">
          <label><?= e($lang === 'ar' ? 'الحي' : 'District') ?></label>
          <select class="select" name="district_id">
            <option value="">—</option>
            <?php foreach ($districts as $d): ?>
              <option value="<?= (int)$d['id'] ?>"><?= e($d['name_ar']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label><?= e($lang === 'ar' ? 'النوع' : 'Kind') ?></label>
          <select class="select" name="kind">
            <option value="official"><?= e(area_kind_label('official')) ?></option>
            <option value="market" selected><?= e(area_kind_label('market')) ?></option>
            <option value="street"><?= e(area_kind_label('street')) ?></option>
            <option value="landmark"><?= e(area_kind_label('landmark')) ?></option>
          </select>
        </div>
        <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit"><?= e(t('save')) ?></button></div>
      </form>

    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= e(t('location')) ?></th>
            <th><?= e($lang === 'ar' ? 'النوع' : 'Kind') ?></th>
            <th><?= e(t('unit')) ?></th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($areas as $r): ?>
          <tr>
            <td>
              <?= e($lang === 'en' ? $r['name_en'] : $r['name_ar']) ?>
              <div class="muted"><?= e($r['district_ar'] ?? '—') ?></div>
            </td>
            <td><?= e(area_kind_label($r['kind'])) ?></td>
            <td><?= (int)$r['units_count'] ?></td>
            <td><a class="btn btn-outline btn-sm" href="<?= e(url('/dashboard/add-flow.php?goal=unit&return=admin_units&reset=1&area_id=' . $r['id'])) ?>"><?= e(t('add_unit')) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
