<?php
/**
 * WGATE — Broker management view (إدارة الإعلانات) — marketer/office only.
 * Drop into: dashboard/broker.php
 *
 * Bulk table of MY listings with checkboxes:
 *  - «إيقاف المحدد»  : pause selected (published/pending -> paused)
 *  - «تجديد المحدد» : renew selected published listings (expires_at + 30 days)
 * Alert strip: how many of my published listings are priced above their
 * area+type average (same computation as the dashboard pricing tip).
 * Also links to the CSV import and to «العملاء» (messages/leads).
 */

require_once __DIR__ . '/../includes/bootstrap.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = function_exists('db') ? db() : ($GLOBALS['pdo'] ?? null);
}
if (!function_exists('wgate_csrf_token')) {
    function wgate_csrf_token(): string {
        if (function_exists('csrf_token')) return csrf_token();
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
        return $_SESSION['csrf_token'];
    }
    function wgate_csrf_ok(): bool {
        if (function_exists('csrf_check')) return csrf_check();
        return isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', (string)$_POST['csrf_token']);
    }
}

$user = function_exists('current_user') ? current_user() : null;
if (!$user) { header('Location: ../auth/login.php'); exit; }
$uid = (int)$user['id'];
if (!in_array($user['role'] ?? '', ['marketer', 'office'], true)) {
    http_response_code(403);
    exit('هذه الصفحة للمسوّق والمكتب فقط.');
}

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && wgate_csrf_ok()) {
    $ids = array_map('intval', $_POST['ids'] ?? []);
    $ids = array_filter($ids, fn($v) => $v > 0);
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if (($_POST['bulk'] ?? '') === 'pause') {
            $st = $pdo->prepare("UPDATE listings SET status = 'paused'
                                 WHERE publisher_user_id = ? AND status IN ('published','pending') AND id IN ($in)");
            $st->execute(array_merge([$uid], $ids));
            $notice = 'تم إيقاف ' . $st->rowCount() . ' إعلان.';
        } elseif (($_POST['bulk'] ?? '') === 'renew') {
            $st = $pdo->prepare("UPDATE listings
                                 SET expires_at = DATE_ADD(GREATEST(COALESCE(expires_at, NOW()), NOW()), INTERVAL 30 DAY)
                                 WHERE publisher_user_id = ? AND status = 'published' AND id IN ($in)");
            $st->execute(array_merge([$uid], $ids));
            $notice = 'تم تجديد ' . $st->rowCount() . ' إعلان لمدة ٣٠ يوم.';
        }
    }
}

$st = $pdo->prepare(
    "SELECT l.id, l.listing_code, l.price, l.status, l.views_count, l.expires_at,
            p.title_ar, p.area_sqm
     FROM listings l JOIN properties p ON p.id = l.property_id
     WHERE l.publisher_user_id = ?
     ORDER BY l.id DESC LIMIT 200");
$st->execute([$uid]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

// ---- Alert strip: my published listings priced above area+type average ----
$aboveCount = 0;
$st = $pdo->prepare(
    "SELECT l.id, (l.price / p.area_sqm) AS ppm, p.area_id, p.property_type_id
     FROM listings l JOIN properties p ON p.id = l.property_id
     WHERE l.publisher_user_id = ? AND l.status = 'published' AND l.price > 0 AND p.area_sqm > 0");
$st->execute([$uid]);
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $mine) {
    $stc = $pdo->prepare(
        "SELECT COUNT(*) c, AVG(l2.price / p2.area_sqm) avg_ppm
         FROM listings l2 JOIN properties p2 ON p2.id = l2.property_id
         WHERE l2.status = 'published' AND l2.price > 0 AND p2.area_sqm > 0
           AND l2.id <> ? AND p2.area_id = ? AND p2.property_type_id = ?");
    $stc->execute([$mine['id'], $mine['area_id'], $mine['property_type_id']]);
    $cmp = $stc->fetch(PDO::FETCH_ASSOC);
    if ($cmp && (int)$cmp['c'] >= 2 && $cmp['avg_ppm'] > 0 && $mine['ppm'] > $cmp['avg_ppm']) $aboveCount++;
}

$statusLabels = ['published' => 'نشط', 'pending' => 'قيد المراجعة', 'draft' => 'مسودة', 'paused' => 'موقوف',
                 'expired' => 'منتهي', 'sold' => 'تم البيع', 'rented' => 'تم الإيجار', 'rejected' => 'مرفوض'];

$pageTitle = 'إدارة الإعلانات';
if (file_exists(__DIR__ . '/../includes/header.php')) include __DIR__ . '/../includes/header.php';
?>
<style>
.wg-wrap{max-width:1050px;margin:0 auto;padding:16px}
.wg-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.wg-tabs a{padding:10px 18px;border-radius:999px;background:#fff;border:1px solid #cfd8cf;color:#23402f;text-decoration:none;font-weight:700;box-shadow:0 1px 2px rgba(5,43,29,.06)}
.wg-tabs a.on{background:#14532d;color:#fff;border-color:#14532d}
.wg-alert{background:#fdecec;border:1px solid #e5a3a3;border-radius:12px;padding:12px;margin-bottom:14px}
.wg-ok{background:#eaf7ee;border:1px solid #a3d9b1;border-radius:12px;padding:12px;margin-bottom:14px}
table.wg{width:100%;border-collapse:collapse;background:#fff}
table.wg th,table.wg td{border:1px solid #e8e2cf;padding:8px;text-align:right}
table.wg th{background:#14532d;color:#fff}
.wg-btn{background:#c9a227;color:#1c2a1e;border:0;padding:10px 20px;border-radius:9px;font-weight:800;cursor:pointer}
</style>

<div class="wg-wrap" dir="rtl">
  <nav class="wg-tabs">
    <a href="home.php">لوحتي</a>
    <a class="on" href="broker.php">الإعلانات</a>
    <a href="messages.php">العملاء</a>
    <a href="import.php">استيراد CSV</a>
    <a href="profile.php">الإعدادات</a>
  </nav>

  <h1>إدارة إعلاناتي</h1>

  <?php if ($notice): ?><div class="wg-ok"><?= e($notice) ?></div><?php endif; ?>

  <?php if ($aboveCount > 0): ?>
    <div class="wg-alert">⚠ <?= $aboveCount ?> إعلانات سعرها أعلى من المعتاد — راجعها لتزيد المكالمات.</div>
  <?php endif; ?>

  <p>
    <a class="wg-btn" style="text-decoration:none" href="import.php">استيراد CSV</a>
    <a class="wg-btn" style="text-decoration:none" href="wizard.php">+ إعلان جديد</a>
  </p>

  <?php if (!$rows): ?>
    <p>لا توجد إعلانات بعد.</p>
  <?php else: ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(wgate_csrf_token()) ?>">
    <table class="wg">
      <tr>
        <th><input type="checkbox" onclick="document.querySelectorAll('.wg-chk').forEach(c=>c.checked=this.checked)"></th>
        <th>الإعلان</th><th>السعر</th><th>المشاهدات</th><th>الحالة</th><th>الانتهاء</th><th></th>
      </tr>
      <?php foreach ($rows as $r):
          $exp = '';
          if (!empty($r['expires_at']) && $r['status'] === 'published') {
              $d = (int)floor((strtotime($r['expires_at']) - time()) / 86400);
              $exp = $d < 0 ? 'منتهي' : ($d <= 5 ? "ينتهي بعد {$d} أيام — التجديد متاح" : "بعد {$d} يوم");
          }
      ?>
      <tr>
        <td><input class="wg-chk" type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>"></td>
        <td><?= e($r['title_ar'] ?? $r['listing_code']) ?><br><small><?= e($r['listing_code']) ?></small></td>
        <td><?= number_format((float)$r['price']) ?> ج.م</td>
        <td><?= number_format((int)$r['views_count']) ?></td>
        <td><?= e($statusLabels[$r['status']] ?? $r['status']) ?></td>
        <td><?= e($exp) ?></td>
        <td><a href="listing-edit.php?id=<?= (int)$r['id'] ?>">تعديل</a></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <p>
      <button class="wg-btn" type="submit" name="bulk" value="pause">إيقاف المحدد</button>
      <button class="wg-btn" type="submit" name="bulk" value="renew">تجديد المحدد (٣٠ يوم)</button>
    </p>
  </form>
  <?php endif; ?>
</div>

<?php if (file_exists(__DIR__ . '/../includes/footer.php')) include __DIR__ . '/../includes/footer.php'; ?>
