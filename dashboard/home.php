<?php
/**
 * WGATE — Publisher dashboard home (لوحتي)
 * Drop into: dashboard/home.php
 *
 * Layout follows the owner's reference: top tabs, gold "+ إعلان جديد",
 * real stat cards, «إعلاناتي» with status chips, pricing tip card,
 * and the six big shortcut cards kept accessible.
 *
 * Requires: includes/bootstrap.php (session, db, helpers e()/t()/asset(),
 * current_user(), user_has_role()). See INTEGRATION.md for the exact
 * helper/column assumptions and the one-line DB accessor note.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

// --- DB accessor (see INTEGRATION.md: adjust this one line if the site
// exposes the PDO handle differently, e.g. a global $pdo from db.php).
if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = function_exists('db') ? db() : ($GLOBALS['pdo'] ?? null);
}

// --- CSRF shim (uses the site's helpers when present).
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

// --- Access: publishers only (admin/seeker are redirected to their own home).
$user = function_exists('current_user') ? current_user() : null;
if (!$user) { header('Location: ../auth/login.php'); exit; }
$uid = (int)$user['id'];
$allowedRoles = ['owner', 'marketer', 'office', 'developer'];
if (!in_array($user['role'] ?? '', $allowedRoles, true)) {
    header('Location: ../index.php');
    exit;
}

// --- Small POST actions from the rows (resume a paused listing / renew).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && wgate_csrf_ok()) {
    $act = $_POST['act'] ?? '';
    $lid = (int)($_POST['listing_id'] ?? 0);
    if ($lid > 0 && $act === 'resume') {
        $st = $pdo->prepare("UPDATE listings SET status='published', published_at = COALESCE(published_at, NOW())
                             WHERE id = ? AND publisher_user_id = ? AND status = 'paused'");
        $st->execute([$lid, $uid]);
    } elseif ($lid > 0 && $act === 'renew') {
        $st = $pdo->prepare("UPDATE listings
                             SET expires_at = DATE_ADD(GREATEST(COALESCE(expires_at, NOW()), NOW()), INTERVAL 30 DAY),
                                 status = IF(status='expired','published',status)
                             WHERE id = ? AND publisher_user_id = ?");
        $st->execute([$lid, $uid]);
    }
    header('Location: home.php');
    exit;
}

// ---------- Stat cards (all real queries) ----------
// Views: listings.views_count is a running total (no per-day view log in the
// current schema — see INTEGRATION.md). Card is labelled as a total.
$st = $pdo->prepare("SELECT COALESCE(SUM(views_count),0) FROM listings WHERE publisher_user_id = ?");
$st->execute([$uid]);
$totalViews = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM leads ld
                     JOIN listings l ON l.id = ld.listing_id
                     WHERE l.publisher_user_id = ?");
$st->execute([$uid]);
$leadCount = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM favorites f
                     JOIN listings l ON l.id = f.listing_id
                     WHERE l.publisher_user_id = ?");
$st->execute([$uid]);
$favCount = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM listings WHERE publisher_user_id = ? AND status = 'published'");
$st->execute([$uid]);
$activeCount = (int)$st->fetchColumn();

// ---------- «إعلاناتي» with status chips ----------
$chipMap = [
    'all'       => ['label' => 'الكل',          'where' => ''],
    'published' => ['label' => 'نشط',           'where' => "l.status = 'published'"],
    'pending'   => ['label' => 'قيد المراجعة',  'where' => "l.status = 'pending'"],
    'expired'   => ['label' => 'منتهي',         'where' => "l.status IN ('expired','sold','rented')"],
    'paused'    => ['label' => 'موقوف',         'where' => "l.status = 'paused'"],
    'draft'     => ['label' => 'مسودة',         'where' => "l.status = 'draft'"],
];
$counts = [];
$st = $pdo->prepare("SELECT status, COUNT(*) c FROM listings WHERE publisher_user_id = ? GROUP BY status");
$st->execute([$uid]);
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $counts[$r['status']] = (int)$r['c'];
$chipCounts = [
    'all'       => array_sum($counts),
    'published' => $counts['published'] ?? 0,
    'pending'   => $counts['pending'] ?? 0,
    'expired'   => ($counts['expired'] ?? 0) + ($counts['sold'] ?? 0) + ($counts['rented'] ?? 0),
    'paused'    => $counts['paused'] ?? 0,
    'draft'     => $counts['draft'] ?? 0,
];

$filter = $_GET['status'] ?? 'all';
if (!isset($chipMap[$filter])) $filter = 'all';
$where = $chipMap[$filter]['where'];
$sql = "SELECT l.id, l.listing_code, l.price, l.status, l.views_count, l.published_at, l.expires_at, l.wizard_step,
               p.title_ar, p.area_sqm,
               (SELECT file_path FROM listing_media m WHERE m.listing_id = l.id ORDER BY m.is_cover DESC, m.sort_order ASC LIMIT 1) AS cover
        FROM listings l
        JOIN properties p ON p.id = l.property_id
        WHERE l.publisher_user_id = ?" . ($where ? " AND $where" : "") . "
        ORDER BY l.id DESC LIMIT 50";
$st = $pdo->prepare($sql);
$st->execute([$uid]);
$myListings = $st->fetchAll(PDO::FETCH_ASSOC);

$statusPills = [
    'published' => ['نشط', '#1d7a3a'],
    'pending'   => ['قيد المراجعة', '#9a7b00'],
    'draft'     => ['مسودة', '#666'],
    'paused'    => ['موقوف', '#8a5a00'],
    'expired'   => ['منتهي', '#a33'],
    'sold'      => ['تم البيع', '#555'],
    'rented'    => ['تم الإيجار', '#555'],
    'rejected'  => ['مرفوض', '#a33'],
];

// ---------- Pricing tip (real comparison, no invented numbers) ----------
// My published listing whose price-per-m² exceeds the average of comparable
// published listings (same area + same type, price>0, area>0) by the most.
$tip = null;
$st = $pdo->prepare(
    "SELECT l.id, l.listing_code, p.title_ar, (l.price / p.area_sqm) AS ppm
     FROM listings l JOIN properties p ON p.id = l.property_id
     WHERE l.publisher_user_id = ? AND l.status = 'published' AND l.price > 0 AND p.area_sqm > 0");
$st->execute([$uid]);
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $mine) {
    $stc = $pdo->prepare(
        "SELECT COUNT(*) c, AVG(l2.price / p2.area_sqm) avg_ppm
         FROM listings l2 JOIN properties p2 ON p2.id = l2.property_id
         WHERE l2.status = 'published' AND l2.price > 0 AND p2.area_sqm > 0
           AND l2.id <> ? AND p2.area_id = (SELECT area_id FROM properties WHERE id = (SELECT property_id FROM listings WHERE id = ?))
           AND p2.property_type_id = (SELECT property_type_id FROM properties WHERE id = (SELECT property_id FROM listings WHERE id = ?))");
    $stc->execute([$mine['id'], $mine['id'], $mine['id']]);
    $cmp = $stc->fetch(PDO::FETCH_ASSOC);
    if ($cmp && (int)$cmp['c'] >= 2 && $cmp['avg_ppm'] > 0) {
        $pct = (($mine['ppm'] - $cmp['avg_ppm']) / $cmp['avg_ppm']) * 100;
        if ($pct > 0 && ($tip === null || $pct > $tip['pct'])) {
            $tip = ['pct' => $pct, 'listing' => $mine];
        }
    }
}

$pageTitle = 'لوحتي';
if (file_exists(__DIR__ . '/../includes/header.php')) include __DIR__ . '/../includes/header.php';
?>
<style>
.wg-wrap{max-width:1100px;margin:0 auto;padding:16px}
.wg-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.wg-tabs a{padding:10px 18px;border-radius:999px;background:#fff;border:1px solid #cfd8cf;color:#23402f;text-decoration:none;font-weight:700;box-shadow:0 1px 2px rgba(5,43,29,.06)}
.wg-tabs a.on{background:#14532d;color:#fff;border-color:#14532d}
.wg-add{display:inline-block;background:#c9a227;color:#1c2a1e;padding:12px 22px;border-radius:12px;font-weight:800;text-decoration:none;font-size:18px}
.wg-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:16px 0}
.wg-stat{background:#fff;border:1px solid #cfd8cf;border-radius:14px;padding:16px;text-align:center;box-shadow:0 4px 14px rgba(5,43,29,.06)}
.wg-stat b{font-size:30px;color:#14532d;display:block}
.wg-chips{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}
.wg-chips a{padding:8px 14px;border-radius:999px;background:#eee;color:#333;text-decoration:none;font-weight:700}
.wg-chips a.on{background:#14532d;color:#fff}
.wg-row{display:flex;gap:12px;align-items:center;background:#fff;border:1px solid #e8e2cf;border-radius:12px;padding:10px;margin-bottom:8px}
.wg-row img,.wg-nothumb{width:84px;height:64px;object-fit:cover;border-radius:8px;background:#14532d;flex:none}
.wg-pill{padding:3px 10px;border-radius:999px;color:#fff;font-size:13px;font-weight:700}
.wg-act{background:#c9a227;color:#1c2a1e;border:0;padding:8px 14px;border-radius:8px;font-weight:800;cursor:pointer;text-decoration:none}
.wg-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:18px 0}
.wg-card{background:#14532d;color:#fff;border-radius:14px;padding:20px 10px;text-align:center;font-size:19px;font-weight:800;text-decoration:none}
.wg-tip{background:#fff;border:1px solid #cfd8cf;border-radius:14px;padding:16px;margin:16px 0;box-shadow:0 4px 14px rgba(5,43,29,.06)}
</style>

<div class="wg-wrap" dir="rtl">
  <nav class="wg-tabs">
    <a class="on" href="home.php">لوحتي</a>
    <a href="listings.php">إعلاناتي</a>
    <a href="messages.php">الرسائل<?php if ($leadCount): ?> (<?= $leadCount ?>)<?php endif; ?></a>
    <a href="profile.php">الإعدادات</a>
    <span style="flex:1"></span>
    <a class="wg-add" href="wizard.php">+ إعلان جديد</a>
  </nav>

  <h1>أهلاً بك، <?= e($user['name'] ?? '') ?></h1>

  <section class="wg-stats">
    <div class="wg-stat"><b><?= number_format($totalViews) ?></b>مشاهدات إعلاناتي<br><small>إجمالي المشاهدات المسجلة</small></div>
    <div class="wg-stat"><b><?= number_format($leadCount) ?></b>طلبات تواصل</div>
    <div class="wg-stat"><b><?= number_format($favCount) ?></b>مرات الحفظ</div>
    <div class="wg-stat"><b><?= number_format($activeCount) ?></b>إعلانات نشطة</div>
  </section>

  <h2>إعلاناتي</h2>
  <div class="wg-chips">
    <?php foreach ($chipMap as $key => $chip): ?>
      <a class="<?= $filter === $key ? 'on' : '' ?>" href="home.php?status=<?= e($key) ?>">
        <?= e($chip['label']) ?> (<?= $chipCounts[$key] ?>)
      </a>
    <?php endforeach; ?>
  </div>

  <?php if (!$myListings): ?>
    <p>لا توجد إعلانات هنا حالياً.</p>
  <?php endif; ?>
  <?php foreach ($myListings as $l):
      [$pillLabel, $pillColor] = $statusPills[$l['status']] ?? [$l['status'], '#666'];
      $daysLeft = null; $expiryText = '';
      if (!empty($l['expires_at'])) {
          $daysLeft = (int)floor((strtotime($l['expires_at']) - time()) / 86400);
          if ($l['status'] === 'published') {
              $expiryText = $daysLeft < 0 ? 'انتهت مدة الإعلان' : ($daysLeft <= 5 ? "ينتهي قريباً — بعد {$daysLeft} أيام" : "ينتهي بعد {$daysLeft} أيام");
          }
      }
  ?>
    <div class="wg-row">
      <?php if (!empty($l['cover'])): ?>
        <img src="<?= e(asset($l['cover'])) ?>" alt="">
      <?php else: ?>
        <div class="wg-nothumb"></div>
      <?php endif; ?>
      <div style="flex:1">
        <strong><?= e($l['title_ar'] ?? $l['listing_code']) ?></strong><br>
        <?= number_format((float)$l['price']) ?> ج.م · <?= number_format((int)$l['views_count']) ?> مشاهدة
        <?php if ($expiryText): ?><br><small><?= e($expiryText) ?></small><?php endif; ?>
        <?php if ($l['status'] === 'draft' && !empty($l['wizard_step'])): ?><br><small>مسودة · الخطوة <?= (int)$l['wizard_step'] ?> من ٤</small><?php endif; ?>
      </div>
      <span class="wg-pill" style="background:<?= e($pillColor) ?>"><?= e($pillLabel) ?></span>
      <?php if ($l['status'] === 'draft'): ?>
        <a class="wg-act" href="wizard.php?draft=<?= (int)$l['id'] ?>">أكمل</a>
      <?php elseif ($l['status'] === 'paused'): ?>
        <form method="post" style="margin:0">
          <input type="hidden" name="csrf_token" value="<?= e(wgate_csrf_token()) ?>">
          <input type="hidden" name="act" value="resume">
          <input type="hidden" name="listing_id" value="<?= (int)$l['id'] ?>">
          <button class="wg-act" type="submit">تشغيل</button>
        </form>
      <?php elseif ($l['status'] === 'published' && $daysLeft !== null && $daysLeft <= 5): ?>
        <form method="post" style="margin:0">
          <input type="hidden" name="csrf_token" value="<?= e(wgate_csrf_token()) ?>">
          <input type="hidden" name="act" value="renew">
          <input type="hidden" name="listing_id" value="<?= (int)$l['id'] ?>">
          <button class="wg-act" type="submit">تجديد</button>
        </form>
        <a class="wg-act" href="listing-edit.php?id=<?= (int)$l['id'] ?>">تعديل</a>
      <?php else: ?>
        <a class="wg-act" href="listing-edit.php?id=<?= (int)$l['id'] ?>">تعديل</a>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php if ($tip): ?>
    <div class="wg-tip">
      <strong>اعرف إن كان سعر إعلانك مناسباً</strong><br>
      إعلانك «<?= e($tip['listing']['title_ar'] ?? $tip['listing']['listing_code']) ?>» أعلى من المعتاد بنحو <?= (int)round($tip['pct']) ?>٪.
      راجع السعر لتزيد فرص الاتصال.
      <a class="wg-act" href="../listing.php?id=<?= (int)$tip['listing']['id'] ?>#price-analysis">راجع التحليل</a>
    </div>
  <?php else: ?>
    <div class="wg-tip">أسعار إعلاناتك ضمن نطاق السوق، أو لا توجد بيانات مقارنة كافية بعد.</div>
  <?php endif; ?>

  <section class="wg-cards">
    <a class="wg-card" href="listings.php">إعلاناتي</a>
    <a class="wg-card" href="wizard.php">إضافة إعلان</a>
    <a class="wg-card" href="units.php">الوحدات</a>
    <a class="wg-card" href="banners.php">إعلانات البانر</a>
    <a class="wg-card" href="favorites.php">المفضلة</a>
    <a class="wg-card" href="profile.php">حسابي</a>
  </section>
</div>

<?php if (file_exists(__DIR__ . '/../includes/footer.php')) include __DIR__ . '/../includes/footer.php'; ?>
