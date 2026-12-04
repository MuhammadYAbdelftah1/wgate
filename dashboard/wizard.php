<?php
/**
 * WGATE — Add-listing wizard (إضافة إعلان بخطوات)
 * Drop into: dashboard/wizard.php
 *
 * Steps: ١ الأساسيات ← ٢ الموقع ← ٣ المواصفات والوسائط ← ٤ المراجعة والدفع
 * Draft autosave: every step saves into a draft listing and stores the
 * current step in listings.wizard_step (ALTER in INTEGRATION.md), so the
 * dashboard can offer «أكمل · الخطوة X من ٤». The final step only RECORDS
 * the chosen package (listings.package) — there is NO payment gateway.
 * On finish the listing goes to status='pending' (site moderation flow;
 * see INTEGRATION.md if the site publishes directly instead).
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
if (!in_array($user['role'] ?? '', ['owner', 'marketer', 'office', 'developer'], true)) {
    header('Location: ../index.php');
    exit;
}

$types = $pdo->query("SELECT id, name_ar FROM property_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$areas = $pdo->query("SELECT id, name_ar FROM areas ORDER BY name_ar")->fetchAll(PDO::FETCH_ASSOC);

// Packages are recorded as data only (owner decision: payment comes later).
$packages = [
    'owner_99'   => 'باقة المالك — إعلان واحد / ٣٠ يوم (٩٩ ج.م)',
    'owner_169'  => 'باقة المالك — إعلانان / ٣٠ يوم (١٦٩ ج.م)',
    'owner_229'  => 'باقة المالك — ٣ إعلانات / ٣٠ يوم (٢٢٩ ج.م)',
    'broker_199' => 'اشتراك مسوّق — ١٥ إعلان (١٩٩ ج.م/شهر)',
    'office_499' => 'اشتراك مكتب نمو — ٥٠ إعلان (٤٩٩ ج.م/شهر)',
    'company_1199' => 'اشتراك شركات — ١٥٠ إعلان (١٬١٩٩ ج.م/شهر)',
];

// ---- Resolve the draft being edited ----
$draftId = (int)($_REQUEST['draft'] ?? 0);
$draft = null; $prop = null;
if ($draftId > 0) {
    $st = $pdo->prepare("SELECT * FROM listings WHERE id = ? AND publisher_user_id = ? AND status = 'draft'");
    $st->execute([$draftId, $uid]);
    $draft = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($draft) {
        $st = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
        $st->execute([$draft['property_id']]);
        $prop = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
$step = (int)($_REQUEST['step'] ?? ($draft['wizard_step'] ?? 1));
if ($step < 1) $step = 1;
if ($step > 4) $step = 4;
if (!$draft && $step > 1 && $_SERVER['REQUEST_METHOD'] !== 'POST') { $step = 1; }

$errors = [];

// ---- Save a step ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && wgate_csrf_ok()) {
    $saveStep = (int)($_POST['save_step'] ?? 1);

    if ($saveStep === 1) {
        $title   = trim((string)($_POST['title_ar'] ?? ''));
        $typeId  = (int)($_POST['property_type_id'] ?? 0);
        $deal    = ($_POST['deal_type'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
        $price   = (float)($_POST['price'] ?? 0);
        if ($title === '')  $errors[] = 'اكتب عنوان الإعلان.';
        if ($typeId <= 0)   $errors[] = 'اختر نوع الوحدة.';
        if (!$errors) {
            if (!$draft) {
                $pdo->prepare("INSERT INTO properties (title_ar, property_type_id, owner_user_id, status)
                               VALUES (?, ?, ?, 'active')")
                    ->execute([$title, $typeId, $uid]);
                $propId = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO listings (listing_code, property_id, publisher_user_id, deal_type, price, status, wizard_step)
                               VALUES ('TMP', ?, ?, ?, ?, 'draft', 2)")
                    ->execute([$propId, $uid, $deal, $price]);
                $draftId = (int)$pdo->lastInsertId();
                $pdo->prepare("UPDATE listings SET listing_code = ? WHERE id = ?")
                    ->execute(['LS-' . str_pad((string)$draftId, 5, '0', STR_PAD_LEFT), $draftId]);
            } else {
                $pdo->prepare("UPDATE properties SET title_ar = ?, property_type_id = ? WHERE id = ?")
                    ->execute([$title, $typeId, $draft['property_id']]);
                $pdo->prepare("UPDATE listings SET deal_type = ?, price = ?, wizard_step = 2 WHERE id = ?")
                    ->execute([$deal, $price, $draftId]);
            }
            header('Location: wizard.php?draft=' . $draftId . '&step=2');
            exit;
        }
    }

    if ($draft && $saveStep === 2) {
        $areaId  = (int)($_POST['area_id'] ?? 0);
        $address = trim((string)($_POST['address_ar'] ?? ''));
        $pdo->prepare("UPDATE properties SET area_id = NULLIF(?, 0), address_ar = ? WHERE id = ?")
            ->execute([$areaId, $address, $draft['property_id']]);
        $pdo->prepare("UPDATE listings SET wizard_step = 3 WHERE id = ?")->execute([$draftId]);
        header('Location: wizard.php?draft=' . $draftId . '&step=3');
        exit;
    }

    if ($draft && $saveStep === 3) {
        $finishing = in_array($_POST['finishing'] ?? '', ['semi', 'standard', 'lux'], true) ? $_POST['finishing'] : 'semi';
        $pdo->prepare("UPDATE properties SET area_sqm = ?, rooms = ?, bathrooms = ?, floor_no = ?, finishing = ?, reception_pieces = ? WHERE id = ?")
            ->execute([
                (float)($_POST['area_sqm'] ?? 0),
                (int)($_POST['rooms'] ?? 0),
                (int)($_POST['bathrooms'] ?? 0),
                (int)($_POST['floor_no'] ?? 0),
                $finishing,
                (int)($_POST['reception_pieces'] ?? 0),
                $draft['property_id'],
            ]);
        // Media uploads (first image becomes the cover).
        if (!empty($_FILES['photos']['name'][0])) {
            $dir = __DIR__ . '/../assets/uploads/wizard';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $stSort = $pdo->prepare("SELECT COALESCE(MAX(sort_order), -1) FROM listing_media WHERE listing_id = ?");
            $stSort->execute([$draftId]);
            $sort = (int)$stSort->fetchColumn();
            $stHas = $pdo->prepare("SELECT COUNT(*) FROM listing_media WHERE listing_id = ? AND is_cover = 1");
            $stHas->execute([$draftId]);
            $hasCover = (int)$stHas->fetchColumn() > 0;
            foreach ($_FILES['photos']['name'] as $i => $name) {
                if (($_FILES['photos']['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) continue;
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
                $fn = $draftId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $dir . '/' . $fn)) {
                    $sort++;
                    $pdo->prepare("INSERT INTO listing_media (listing_id, file_path, is_cover, sort_order) VALUES (?, ?, ?, ?)")
                        ->execute([$draftId, 'assets/uploads/wizard/' . $fn, $hasCover ? 0 : 1, $sort]);
                    $hasCover = true;
                }
            }
        }
        $pdo->prepare("UPDATE listings SET wizard_step = 4 WHERE id = ?")->execute([$draftId]);
        header('Location: wizard.php?draft=' . $draftId . '&step=4');
        exit;
    }

    if ($draft && $saveStep === 4) {
        $pkg = array_key_exists($_POST['package'] ?? '', $packages) ? $_POST['package'] : 'owner_99';
        $pdo->prepare("UPDATE listings SET package = ?, status = 'pending', wizard_step = 4 WHERE id = ?")
            ->execute([$pkg, $draftId]);
        header('Location: home.php?status=pending');
        exit;
    }
}

// Refresh draft data after any save attempt.
if ($draftId > 0 && !$draft) {
    $st = $pdo->prepare("SELECT * FROM listings WHERE id = ? AND publisher_user_id = ?");
    $st->execute([$draftId, $uid]);
    $draft = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($draft) {
        $st = $pdo->prepare("SELECT * FROM properties WHERE id = ?");
        $st->execute([$draft['property_id']]);
        $prop = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

$stepNames = [1 => 'الأساسيات', 2 => 'الموقع', 3 => 'المواصفات والوسائط', 4 => 'المراجعة والدفع'];
$pageTitle = 'إضافة إعلان';
if (file_exists(__DIR__ . '/../includes/header.php')) include __DIR__ . '/../includes/header.php';
?>
<style>
.wg-wrap{max-width:800px;margin:0 auto;padding:16px}
.wg-steps{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px}
.wg-steps span{padding:9px 14px;border-radius:999px;background:#eee;font-weight:700}
.wg-steps span.on{background:#14532d;color:#fff}
.wg-steps span.done{background:#c9a227;color:#1c2a1e}
.wg-box{background:#fff;border:1px solid #e8e2cf;border-radius:14px;padding:18px}
.wg-box label{display:block;font-weight:700;margin:12px 0 4px}
.wg-box input,.wg-box select{width:100%;padding:11px;border:1px solid #ccc;border-radius:8px;font-size:16px}
.wg-btn{background:#c9a227;color:#1c2a1e;border:0;padding:13px 26px;border-radius:10px;font-weight:800;font-size:17px;cursor:pointer;margin-top:16px}
.wg-err{background:#fdecec;border:1px solid #e5a3a3;border-radius:10px;padding:10px;margin-bottom:12px}
</style>

<div class="wg-wrap" dir="rtl">
  <h1>إضافة إعلان جديد</h1>
  <div class="wg-steps">
    <span>لوحتي</span>
    <?php foreach ($stepNames as $n => $name): ?>
      <span class="<?= $n === $step ? 'on' : ($n < $step ? 'done' : '') ?>"><?= $n ?>. <?= e($name) ?></span>
    <?php endforeach; ?>
  </div>

  <?php if ($errors): ?>
    <div class="wg-err"><?php foreach ($errors as $er): ?><?= e($er) ?><br><?php endforeach; ?></div>
  <?php endif; ?>

  <form class="wg-box" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(wgate_csrf_token()) ?>">
    <input type="hidden" name="save_step" value="<?= $step ?>">
    <?php if ($draft): ?><input type="hidden" name="draft" value="<?= (int)$draft['id'] ?>"><?php endif; ?>

    <?php if ($step === 1): ?>
      <label>عنوان الإعلان</label>
      <input name="title_ar" required value="<?= e($prop['title_ar'] ?? '') ?>" placeholder="مثال: شقة ١٢٠ م² في حي الجامعة">
      <label>نوع الوحدة</label>
      <select name="property_type_id" required>
        <option value="">اختر النوع</option>
        <?php foreach ($types as $tp): ?>
          <option value="<?= (int)$tp['id'] ?>" <?= (int)($prop['property_type_id'] ?? 0) === (int)$tp['id'] ? 'selected' : '' ?>><?= e($tp['name_ar']) ?></option>
        <?php endforeach; ?>
      </select>
      <label>العملية</label>
      <select name="deal_type">
        <option value="sale" <?= ($draft['deal_type'] ?? '') === 'sale' ? 'selected' : '' ?>>تمليك (بيع)</option>
        <option value="rent" <?= ($draft['deal_type'] ?? '') === 'rent' ? 'selected' : '' ?>>إيجار</option>
      </select>
      <label>السعر (ج.م) — اكتب ٠ لو السعر عند الاستفسار</label>
      <input name="price" type="number" step="0.01" min="0" value="<?= e($draft['price'] ?? '') ?>">
      <button class="wg-btn" type="submit">حفظ ومتابعة</button>

    <?php elseif ($step === 2): ?>
      <label>المنطقة</label>
      <select name="area_id">
        <option value="0">اختر المنطقة</option>
        <?php foreach ($areas as $ar): ?>
          <option value="<?= (int)$ar['id'] ?>" <?= (int)($prop['area_id'] ?? 0) === (int)$ar['id'] ? 'selected' : '' ?>><?= e($ar['name_ar']) ?></option>
        <?php endforeach; ?>
      </select>
      <label>العنوان بالتفصيل</label>
      <input name="address_ar" value="<?= e($prop['address_ar'] ?? '') ?>" placeholder="الشارع وأقرب علامة">
      <button class="wg-btn" type="submit">حفظ ومتابعة</button>

    <?php elseif ($step === 3): ?>
      <label>المساحة (م²)</label>
      <input name="area_sqm" type="number" step="0.01" min="0" value="<?= e($prop['area_sqm'] ?? '') ?>">
      <label>عدد الغرف</label>
      <input name="rooms" type="number" min="0" value="<?= e($prop['rooms'] ?? '') ?>">
      <label>عدد الحمامات</label>
      <input name="bathrooms" type="number" min="0" value="<?= e($prop['bathrooms'] ?? '') ?>">
      <label>الدور</label>
      <input name="floor_no" type="number" min="0" value="<?= e($prop['floor_no'] ?? '') ?>">
      <label>عدد قطع الريسبشن</label>
      <input name="reception_pieces" type="number" min="0" value="<?= e($prop['reception_pieces'] ?? '') ?>">
      <label>طريقة التشطيب</label>
      <select name="finishing">
        <option value="semi"     <?= ($prop['finishing'] ?? '') === 'semi' ? 'selected' : '' ?>>نص تشطيب</option>
        <option value="standard" <?= ($prop['finishing'] ?? '') === 'standard' ? 'selected' : '' ?>>تشطيب عادي</option>
        <option value="lux"      <?= ($prop['finishing'] ?? '') === 'lux' ? 'selected' : '' ?>>تشطيب سوبر لوكس</option>
      </select>
      <label>صور الوحدة (أول صورة هي الرئيسية)</label>
      <input name="photos[]" type="file" accept="image/*" multiple>
      <button class="wg-btn" type="submit">حفظ ومتابعة</button>

    <?php elseif ($step === 4): ?>
      <p><strong>مراجعة سريعة:</strong>
        <?= e($prop['title_ar'] ?? '') ?> —
        <?= ($draft['deal_type'] ?? '') === 'rent' ? 'إيجار' : 'تمليك' ?> —
        <?= number_format((float)($draft['price'] ?? 0)) ?> ج.م</p>
      <label>اختر الباقة (بتتسجل بس — الدفع لاحقاً)</label>
      <select name="package">
        <?php foreach ($packages as $key => $label): ?>
          <option value="<?= e($key) ?>"><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="wg-btn" type="submit">إنهاء وإرسال للمراجعة</button>
    <?php endif; ?>
  </form>

  <p><a href="home.php">رجوع للوحة</a> — المسودة محفوظة تلقائياً وتقدر تكملها في أي وقت.</p>
</div>

<?php if (file_exists(__DIR__ . '/../includes/footer.php')) include __DIR__ . '/../includes/footer.php'; ?>
