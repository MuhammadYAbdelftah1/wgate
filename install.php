<?php
/**
 * One-time installer for Hostinger.
 * Delete this file after success.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/security.php';

install_guard();

$messages = [];
$ok = false;

$dbHost = trim($_POST['db_host'] ?? (defined('DB_HOST') ? DB_HOST : 'localhost'));
$dbName = trim($_POST['db_name'] ?? (defined('DB_NAME') ? DB_NAME : ''));
$dbUser = trim($_POST['db_user'] ?? (defined('DB_USER') ? DB_USER : ''));
$dbPass = (string)($_POST['db_pass'] ?? (defined('DB_PASS') ? DB_PASS : ''));

// Detect wrong local XAMPP config uploaded to Hostinger
$looksLocal = ($dbUser === 'root' && ($dbHost === '127.0.0.1' || $dbHost === 'localhost') && $dbPass === '');
if ($looksLocal && empty($_POST['db_user'])) {
    $dbHost = 'localhost';
    $dbName = 'u812099672_re';
    $dbUser = 'u812099672_re';
    $dbPass = 'No2026@@';
    $messages[] = 'تم اكتشاف إعدادات XAMPP المحلية — تم تعبئة بيانات Hostinger تلقائيًا. اضغط تثبيت الآن.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        // Save correct config.local.php on the server
        $configBody = "<?php\ndeclare(strict_types=1);\n\n"
            . "define('WGATE_URL', '');\n"
            . "define('DB_HOST', " . var_export($dbHost, true) . ");\n"
            . "define('DB_NAME', " . var_export($dbName, true) . ");\n"
            . "define('DB_USER', " . var_export($dbUser, true) . ");\n"
            . "define('DB_PASS', " . var_export($dbPass, true) . ");\n"
            . "define('DB_CHARSET', 'utf8mb4');\n"
            . "define('WGATE_ENV', 'production');\n";
        file_put_contents(__DIR__ . '/config.local.php', $configBody);

        $schema = file_get_contents(__DIR__ . '/sql/schema.sql');
        $areas = file_get_contents(__DIR__ . '/sql/seed_areas.sql');
        $pdo->exec($schema);
        $pdo->exec($areas);

        $pass = $_POST['admin_pass'] ?? 'Admin@12345';
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $email = trim($_POST['admin_email'] ?? 'admin@wgate.eg');
        $stmt = $pdo->prepare('UPDATE users SET password_hash = ?, email = ? WHERE role = ? LIMIT 1');
        $stmt->execute([$hash, $email, 'admin']);

        $count = (int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
        if ($count === 0) {
            $ownerHash = password_hash('Owner@123', PASSWORD_DEFAULT);
            $seekerHash = password_hash('Seeker@123', PASSWORD_DEFAULT);
            $pdo->exec("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES
              ('مالك تجريبي', 'owner@wgate.eg', '01011111111', '{$ownerHash}', 'owner', 'active'),
              ('باحث تجريبي', 'seeker@wgate.eg', '01022222222', '{$seekerHash}', 'seeker', 'active')");

            $ownerId = (int) $pdo->query("SELECT id FROM users WHERE email='owner@wgate.eg'")->fetchColumn();
            $areaId = (int) $pdo->query("SELECT id FROM areas WHERE name_ar='القومية' LIMIT 1")->fetchColumn();
            $area2 = (int) $pdo->query("SELECT id FROM areas WHERE name_ar='فلل الجامعة' LIMIT 1")->fetchColumn();
            $typeApt = (int) $pdo->query("SELECT id FROM property_types WHERE slug='apartment'")->fetchColumn();
            $typeVilla = (int) $pdo->query("SELECT id FROM property_types WHERE slug='villa'")->fetchColumn();

            $st = $pdo->prepare('INSERT INTO properties (property_code, owner_user_id, area_id, property_type_id, title_ar, title_en, description_ar, area_sqm, rooms, bathrooms, floor_no, has_elevator, finishing, lat, lng) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute(['PR-DEMO-001', $ownerId, $areaId ?: null, $typeApt, 'شقة واسعة بالقومية', 'Spacious apartment in Kawmia', 'شقة مشرقة قريبة من الخدمات.', 145, 3, 2, 4, 1, 'full', 30.5870, 31.5020]);
            $p1 = (int) $pdo->lastInsertId();
            $st->execute(['PR-DEMO-002', $ownerId, $area2 ?: null, $typeVilla, 'فيلا فلل الجامعة', 'University Villas house', 'فيلا هادئة بموقع مميز.', 280, 5, 3, null, 0, 'lux', 30.5750, 31.4900]);
            $p2 = (int) $pdo->lastInsertId();

            $ls = $pdo->prepare('INSERT INTO listings (listing_code, property_id, publisher_user_id, deal_type, price, rent_period, title_ar, title_en, description_ar, status, is_featured, views_count, contact_phone, contact_whatsapp, published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())');
            $ls->execute(['LS-DEMO-001', $p1, $ownerId, 'sale', 2850000, 'none', 'شقة للبيع بالقومية', 'Apartment for sale in Kawmia', 'تشطيب كامل، أسانسير.', 'published', 1, 12, '01011111111', '01011111111']);
            $l1 = (int) $pdo->lastInsertId();
            $ls->execute(['LS-DEMO-002', $p2, $ownerId, 'sale', 6750000, 'none', 'فيلا للبيع فلل الجامعة', 'Villa for sale', 'مساحة واسعة.', 'published', 0, 5, '01011111111', '01011111111']);
            $l2 = (int) $pdo->lastInsertId();

            $ph = $pdo->prepare('INSERT INTO price_history (property_id, listing_id, price, deal_type, note) VALUES (?,?,?,?,?)');
            $ph->execute([$p1, $l1, 2850000, 'sale', 'أول نشر']);
            $ph->execute([$p2, $l2, 6750000, 'sale', 'أول نشر']);
        }

        if (!is_dir(__DIR__ . '/storage')) {
            mkdir(__DIR__ . '/storage', 0755, true);
        }
        file_put_contents(__DIR__ . '/storage/.installed', date('c'));

        $messages = ['تم التثبيت بنجاح. احذف ملف install.php الآن.'];
        $ok = true;
    } catch (Throwable $e) {
        $messages[] = 'خطأ: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WGATE Installer</title>
  <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
  <div class="auth-wrap">
    <form class="auth-card" method="post">
      <h1>تثبيت بوابة WGATE</h1>
      <p class="muted">أدخل بيانات قاعدة بيانات Hostinger ثم اضغط تثبيت.</p>
      <?php foreach ($messages as $m): ?>
        <div class="alert <?= $ok ? 'alert-success' : 'alert-error' ?>"><?= htmlspecialchars($m) ?></div>
      <?php endforeach; ?>
      <?php if (!$ok): ?>
        <div class="field">
          <label>DB Host</label>
          <input class="input" name="db_host" value="<?= htmlspecialchars($dbHost) ?>" required>
        </div>
        <div class="field">
          <label>DB Name</label>
          <input class="input" name="db_name" value="<?= htmlspecialchars($dbName) ?>" required>
        </div>
        <div class="field">
          <label>DB User</label>
          <input class="input" name="db_user" value="<?= htmlspecialchars($dbUser) ?>" required>
        </div>
        <div class="field">
          <label>DB Password</label>
          <input class="input" type="text" name="db_pass" value="<?= htmlspecialchars($dbPass) ?>" required>
        </div>
        <hr style="border:0;border-top:1px solid #ddd;margin:8px 0">
        <div class="field">
          <label>بريد الأدمن</label>
          <input class="input" type="email" name="admin_email" value="admin@wgate.eg" required>
        </div>
        <div class="field">
          <label>كلمة مرور الأدمن</label>
          <input class="input" type="text" name="admin_pass" value="Admin@12345" required>
        </div>
        <button class="btn btn-primary" type="submit">تثبيت الآن</button>
      <?php else: ?>
        <a class="btn btn-accent" href="index.php">الذهاب للموقع</a>
        <a class="btn btn-outline" href="auth/login.php">دخول الأدمن</a>
      <?php endif; ?>
    </form>
  </div>
</body>
</html>
