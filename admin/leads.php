<?php
/**
 * WGATE — Admin: all leads (طلبات التواصل)
 * Drop into: admin/leads.php
 * Admin only.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = function_exists('db') ? db() : ($GLOBALS['pdo'] ?? null);
}

$user = function_exists('current_user') ? current_user() : null;
if (!$user) { header('Location: ../auth/login.php'); exit; }
if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('هذه الصفحة للأدمن فقط.');
}

$st = $pdo->query(
    "SELECT ld.id, ld.visitor_name AS name, ld.visitor_phone AS phone, ld.message, ld.created_at,
            l.id AS listing_id, l.listing_code, p.title_ar,
            u.name AS broker_name, u.company_name AS broker_company
     FROM leads ld
     JOIN listings l ON l.id = ld.listing_id
     LEFT JOIN properties p ON p.id = l.property_id
     LEFT JOIN users u ON u.id = ld.broker_user_id
     ORDER BY ld.created_at DESC, ld.id DESC
     LIMIT 500");
$leads = $st->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'طلبات التواصل';
if (file_exists(__DIR__ . '/../includes/header.php')) include __DIR__ . '/../includes/header.php';
?>
<style>
.wg-wrap{max-width:1000px;margin:0 auto;padding:16px}
table.wg{width:100%;border-collapse:collapse;background:#fff}
table.wg th,table.wg td{border:1px solid #e8e2cf;padding:8px;text-align:right}
table.wg th{background:#14532d;color:#fff}
</style>

<div class="wg-wrap" dir="rtl">
  <h1>كل طلبات التواصل (<?= count($leads) ?>)</h1>

  <?php if (!$leads): ?>
    <p>لا توجد طلبات تواصل مسجلة بعد.</p>
  <?php else: ?>
  <table class="wg">
    <tr>
      <th>الزائر</th><th>التليفون</th><th>الإعلان</th><th>الوسيط</th><th>الرسالة</th><th>الوقت</th>
    </tr>
    <?php foreach ($leads as $ld): ?>
    <tr>
      <td><?= e($ld['name']) ?></td>
      <td><?= e($ld['phone']) ?></td>
      <td><a href="../listing.php?id=<?= (int)$ld['listing_id'] ?>"><?= e($ld['title_ar'] ?? $ld['listing_code']) ?></a><br><small><?= e($ld['listing_code']) ?></small></td>
      <td><?= e($ld['broker_company'] ?: ($ld['broker_name'] ?? '')) ?></td>
      <td><?= e($ld['message'] ?? '') ?></td>
      <td><?= e(date('Y-m-d H:i', strtotime($ld['created_at']))) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>

<?php if (file_exists(__DIR__ . '/../includes/footer.php')) include __DIR__ . '/../includes/footer.php'; ?>
