<?php
/**
 * WGATE — CSV import of listings (استيراد CSV) — marketer/office only.
 * Drop into: dashboard/import.php
 *
 * Template columns:
 * type,deal,area,price,area_sqm,rooms,bathrooms,floor,finishing,title,description,phone
 * - type / area are matched by their Arabic names (property_types.name_ar, areas.name_ar)
 * - deal accepts: sale/بيع/تمليك or rent/إيجار
 * - finishing accepts: semi/نص تشطيب, standard/تشطيب عادي, lux/سوبر لوكس (also full/متشطب)
 * Valid rows are imported as DRAFT listings under the current user.
 * Existing listings are NEVER overwritten — every row creates new records.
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
    exit('الاستيراد متاح للمسوّق والمكتب فقط.');
}

// ---- Template download ----
if (($_GET['template'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="wgate_import_template.csv"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
    $out = fopen('php://output', 'w');
    fputcsv($out, ['type', 'deal', 'area', 'price', 'area_sqm', 'rooms', 'bathrooms', 'floor', 'finishing', 'title', 'description', 'phone']);
    fputcsv($out, ['شقة', 'بيع', 'القومية', '1500000', '120', '3', '2', '4', 'سوبر لوكس', 'شقة ١٢٠ م² في القومية', 'وصف الإعلان', '01004019937']);
    fclose($out);
    exit;
}

// ---- Lookup maps (Arabic name -> id) ----
$typeMap = [];
foreach ($pdo->query("SELECT id, name_ar FROM property_types")->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $typeMap[trim($r['name_ar'])] = (int)$r['id'];
}
$areaMap = [];
foreach ($pdo->query("SELECT id, name_ar FROM areas")->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $areaMap[trim($r['name_ar'])] = (int)$r['id'];
}
$dealMap = ['sale' => 'sale', 'بيع' => 'sale', 'تمليك' => 'sale', 'rent' => 'rent', 'إيجار' => 'rent', 'ايجار' => 'rent'];
$finMap  = ['semi' => 'semi', 'نص تشطيب' => 'semi', 'نصف تشطيب' => 'semi',
            'standard' => 'standard', 'تشطيب عادي' => 'standard',
            'lux' => 'lux', 'سوبر لوكس' => 'lux', 'تشطيب سوبر لوكس' => 'lux',
            'full' => 'full', 'متشطب' => 'full'];

$report = [];   // [rowNumber, ok|error, message]
$imported = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && wgate_csrf_ok() && !empty($_FILES['csv']['tmp_name'])) {
    $fh = fopen($_FILES['csv']['tmp_name'], 'r');
    if ($fh) {
        $header = fgetcsv($fh);
        if ($header) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
        $expected = ['type', 'deal', 'area', 'price', 'area_sqm', 'rooms', 'bathrooms', 'floor', 'finishing', 'title', 'description', 'phone'];
        if (array_map('trim', $header ?? []) !== $expected) {
            $report[] = [0, 'error', 'أعمدة الملف غير مطابقة للقالب. حمّل القالب الجاهز واملأه.'];
        } else {
            $rowNo = 1;
            $insProp = $pdo->prepare("INSERT INTO properties (property_code, title_ar, description_ar, property_type_id, area_id, area_sqm, rooms, bathrooms, floor_no, finishing, owner_user_id, status)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            $insList = $pdo->prepare("INSERT INTO listings (listing_code, property_id, publisher_user_id, deal_type, price, title_ar, description_ar, status, contact_phone)
                                      VALUES ('TMP', ?, ?, ?, ?, ?, ?, 'draft', ?)");
            while (($row = fgetcsv($fh)) !== false) {
                $rowNo++;
                if (count($row) < 12) { $report[] = [$rowNo, 'error', 'صف ناقص الأعمدة.']; continue; }
                [$type, $deal, $area, $price, $sqm, $rooms, $baths, $floor, $fin, $title, $desc, $phone] = array_map('trim', $row);

                if (!isset($typeMap[$type]))        { $report[] = [$rowNo, 'error', "نوع وحدة غير معروف: {$type}"]; continue; }
                if (!isset($dealMap[strtolower($deal)])) { $report[] = [$rowNo, 'error', "عملية غير معروفة: {$deal}"]; continue; }
                if (!isset($areaMap[$area]))        { $report[] = [$rowNo, 'error', "منطقة غير موجودة: {$area}"]; continue; }
                if (!is_numeric($price))            { $report[] = [$rowNo, 'error', 'السعر لازم يكون رقم.']; continue; }
                if ($title === '')                  { $report[] = [$rowNo, 'error', 'العنوان فاضي.']; continue; }
                $finVal = $finMap[$fin] ?? 'unknown';

                $propCode = 'PR-' . strtoupper(bin2hex(random_bytes(4)));
                $insProp->execute([$propCode, $title, $desc, $typeMap[$type], $areaMap[$area],
                                   is_numeric($sqm) ? (float)$sqm : 0,
                                   (int)$rooms, (int)$baths, (int)$floor, $finVal, $uid]);
                $propId = (int)$pdo->lastInsertId();
                $insList->execute([$propId, $uid, $dealMap[strtolower($deal)], (float)$price, $title, $desc, $phone]);
                $lid = (int)$pdo->lastInsertId();
                $pdo->prepare("UPDATE listings SET listing_code = ? WHERE id = ?")
                    ->execute(['LS-' . str_pad((string)$lid, 5, '0', STR_PAD_LEFT), $lid]);
                $imported++;
                $report[] = [$rowNo, 'ok', "اتسجل كمسودة: {$title}"];
            }
        }
        fclose($fh);
    }
}

$pageTitle = 'استيراد إعلانات CSV';
if (file_exists(__DIR__ . '/../includes/header.php')) include __DIR__ . '/../includes/header.php';
?>
<style>
.wg-wrap{max-width:800px;margin:0 auto;padding:16px}
.wg-box{background:#fff;border:1px solid #e8e2cf;border-radius:14px;padding:18px}
.wg-btn{background:#c9a227;color:#1c2a1e;border:0;padding:12px 24px;border-radius:10px;font-weight:800;cursor:pointer}
table.wg{width:100%;border-collapse:collapse;margin-top:14px;background:#fff}
table.wg th,table.wg td{border:1px solid #e8e2cf;padding:7px;text-align:right}
.ok{color:#1d7a3a}.err{color:#a33}
</style>

<div class="wg-wrap" dir="rtl">
  <h1>استيراد إعلانات من ملف CSV</h1>
  <div class="wg-box">
    <p>١) <a href="import.php?template=1"><strong>حمّل القالب الجاهز</strong></a> واملأه (النوع والمنطقة بالعربي زي ما هي مسجلة في الموقع).</p>
    <p>٢) ارفع الملف هنا. كل صف سليم هيتسجل <strong>مسودة</strong> تحت حسابك، ومفيش أي إعلان موجود هيتعدل.</p>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(wgate_csrf_token()) ?>">
      <input type="file" name="csv" accept=".csv" required>
      <button class="wg-btn" type="submit">استيراد</button>
    </form>
  </div>

  <?php if ($report): ?>
    <h2>نتيجة الاستيراد: <?= $imported ?> إعلان اتسجل</h2>
    <table class="wg">
      <tr><th>الصف</th><th>الحالة</th><th>التفاصيل</th></tr>
      <?php foreach ($report as [$rn, $st, $msg]): ?>
        <tr>
          <td><?= (int)$rn ?></td>
          <td class="<?= $st === 'ok' ? 'ok' : 'err' ?>"><?= $st === 'ok' ? 'تمام' : 'خطأ' ?></td>
          <td><?= e($msg) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p><a href="home.php?status=draft">شوف المسودات في لوحتك</a></p>
  <?php endif; ?>
</div>

<?php if (file_exists(__DIR__ . '/../includes/footer.php')) include __DIR__ . '/../includes/footer.php'; ?>
