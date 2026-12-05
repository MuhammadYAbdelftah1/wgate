<?php
/**
 * WGATE — الرسائل (leads on my listings)
 * Drop into: dashboard/messages.php
 */

require_once __DIR__ . '/../includes/bootstrap.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = function_exists('db') ? db() : ($GLOBALS['pdo'] ?? null);
}

$user = function_exists('current_user') ? current_user() : null;
if (!$user) { header('Location: ../auth/login.php'); exit; }
$uid = (int)$user['id'];
if (!in_array($user['role'] ?? '', ['owner', 'marketer', 'office', 'developer'], true)) {
    header('Location: ../index.php');
    exit;
}

$st = $pdo->prepare(
    "SELECT ld.id, ld.visitor_name AS name, ld.visitor_phone AS phone, ld.message, ld.created_at,
            l.id AS listing_id, l.listing_code, p.title_ar
     FROM leads ld
     JOIN listings l ON l.id = ld.listing_id
     LEFT JOIN properties p ON p.id = l.property_id
     WHERE l.publisher_user_id = ? OR ld.broker_user_id = ?
     ORDER BY ld.created_at DESC, ld.id DESC
     LIMIT 200");
$st->execute([$uid, $uid]);
$leads = $st->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'الرسائل';
if (file_exists(__DIR__ . '/../includes/header.php')) include __DIR__ . '/../includes/header.php';
?>
<style>
.wg-wrap{max-width:900px;margin:0 auto;padding:16px}
.wg-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.wg-tabs a{padding:10px 18px;border-radius:999px;background:#fff;border:1px solid #cfd8cf;color:#23402f;text-decoration:none;font-weight:700;box-shadow:0 1px 2px rgba(5,43,29,.06)}
.wg-tabs a.on{background:#14532d;color:#fff;border-color:#14532d}
.wg-lead{background:#fff;border:1px solid #e8e2cf;border-radius:12px;padding:14px;margin-bottom:10px}
.wg-lead b{color:#14532d}
</style>

<div class="wg-wrap" dir="rtl">
  <nav class="wg-tabs">
    <a href="home.php">لوحتي</a>
    <a href="listings.php">إعلاناتي</a>
    <a class="on" href="messages.php">الرسائل</a>
    <a href="profile.php">الإعدادات</a>
  </nav>

  <h1>طلبات التواصل على إعلاناتي</h1>

  <?php if (!$leads): ?>
    <p>لا توجد طلبات تواصل بعد. لما حد يبعت طلب من صفحة إعلانك هيظهر هنا.</p>
  <?php endif; ?>

  <?php foreach ($leads as $ld): ?>
    <div class="wg-lead">
      <b><?= e($ld['name']) ?></b> — <?= e($ld['phone']) ?><br>
      بخصوص: <a href="../listing.php?id=<?= (int)$ld['listing_id'] ?>"><?= e($ld['title_ar'] ?? $ld['listing_code']) ?></a>
      (<?= e($ld['listing_code']) ?>)<br>
      <?php if (!empty($ld['message'])): ?><?= e($ld['message']) ?><br><?php endif; ?>
      <small><?= e(date('Y-m-d H:i', strtotime($ld['created_at']))) ?></small>
    </div>
  <?php endforeach; ?>
</div>

<?php if (file_exists(__DIR__ . '/../includes/footer.php')) include __DIR__ . '/../includes/footer.php'; ?>
