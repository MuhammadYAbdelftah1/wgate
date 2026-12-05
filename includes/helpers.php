<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    $url = str_starts_with($path, 'http') ? $path : (WGATE_URL . $path);
    header('Location: ' . $url);
    exit;
}

function url(string $path = '/'): string
{
    if ($path === '') {
        $path = '/';
    }
    if ($path[0] !== '/') {
        $path = '/' . $path;
    }
    return WGATE_URL . $path;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = __DIR__ . '/../assets/' . $path;
    $url = url('/assets/' . $path);
    return is_file($file) ? $url . '?v=' . filemtime($file) : $url;
}

function current_lang(): string
{
    if (!empty($_GET['lang']) && in_array($_GET['lang'], ['ar', 'en'], true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    if (!empty($_COOKIE['wgate_lang']) && in_array($_COOKIE['wgate_lang'], ['ar', 'en'], true)) { $_SESSION['lang'] = $_COOKIE['wgate_lang']; }
  return $_SESSION['lang'] ?? DEFAULT_LANG;
}

function is_rtl(): bool
{
    return current_lang() === 'ar';
}

function lang_dir(): string
{
    return is_rtl() ? 'rtl' : 'ltr';
}

function t(string $key, ?string $fallback = null): string
{
    static $dict = null;
    if ($dict === null) {
        $lang = current_lang();
        $file = WGATE_ROOT . '/lang/' . $lang . '.php';
        $dict = is_file($file) ? require $file : [];
    }
    return $dict[$key] ?? ($fallback ?? $key);
}

function format_price($price, string $currency = 'EGP'): string
{
    $n = (float) $price; if ($n <= 0) { return current_lang() === 'ar' ? 'السعر عند الاستفسار' : 'Price on enquiry'; }
    $formatted = number_format($n, 0, '.', ',');
    return current_lang() === 'ar'
        ? $formatted . ' ج.م'
        : 'EGP ' . $formatted;
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!auth_user()) {
        redirect('/auth/login.php');
    }
}

function require_role(array $roles): void
{
    require_login();
    $user = auth_user();
    if (!$user || !in_array($user['role'], $roles, true)) {
        redirect('/index.php');
    }
}
function user_has_role(string $role): bool
{
  $user = auth_user();
  if (!$user) {
    return false;
  }
  $actual = (string)($user['role'] ?? '');
  // Dashboard role names used by the dashboard nav and forms map onto the
  // stored users.role values (admin, owner, marketer, office, seeker, developer).
  $aliases = [
    'admin' => ['admin'],
    'owner' => ['owner'],
    'marketing' => ['marketer'],
    'marketer' => ['marketer'],
    'broker' => ['office', 'developer'],
    'sales' => ['office', 'developer'],
    'buyer' => ['seeker'],
    'seeker' => ['seeker'],
    'office' => ['office'],
    'developer' => ['developer'],
  ];
  $accepted = $aliases[$role] ?? [$role];
  return in_array($actual, $accepted, true);
}

function current_user_id(): int
{
  $user = auth_user();
  return (int)($user['id'] ?? 0);
}

/** Roles allowed to create/manage their own listings, units, and banners. */
function publisher_roles(): array
{
    return ['owner', 'marketer', 'office', 'developer'];
}

function is_publisher(?array $user = null): bool
{
    $user = $user ?? auth_user();
    $role = (string)($user['role'] ?? '');
    return $role === 'admin' || in_array($role, publisher_roles(), true);
}

function require_publisher(): void
{
    require_login();
    if (!is_publisher()) {
        flash('error', current_lang() === 'ar' ? 'هذه الصفحة للناشرين فقط' : 'Publishers only');
        redirect('/dashboard/favorites.php');
    }
}

function is_admin_user(?array $user = null): bool
{
    $user = $user ?? auth_user();
    return ($user['role'] ?? '') === 'admin';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function generate_code(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function finishing_label(?string $key): string
{
    $map = [
        'none' => t('finish_none', 'بدون'),
        'semi' => t('finish_semi', 'نصف تشطيب'),
        'standard' => t('finish_standard', 'تشطيب عادي'),
        'full' => t('finish_full', 'تشطيب كامل'),
        'lux' => t('finish_lux', 'لوكس'),
        'unknown' => t('finish_unknown', 'غير محدد'),
    ];
    return $map[$key ?? 'unknown'] ?? ($key ?? '');
}
function area_kind_label(?string $key): string
{
    $map = [
        'official' => t('area_kind_official', 'رسمي'),
        'market' => t('area_kind_market', 'سوق'),
        'street' => t('area_kind_street', 'شارع'),
        'landmark' => t('area_kind_landmark', 'معلم'),
    ];
    return $map[$key ?? ''] ?? ($key ?? '');
}

function deal_label(string $deal): string
{
    return $deal === 'rent' ? t('rent', 'إيجار') : t('sale', 'بيع');
}

function status_label(string $status): string
{
    $map = [
        'draft' => t('st_draft', 'مسودة'),
        'pending' => t('st_pending', 'قيد المراجعة'),
        'published' => t('st_published', 'منشور'),
        'paused' => t('st_paused', 'موقوف'),
        'expired' => t('st_expired', 'منتهي'),
        'sold' => t('st_sold', 'تم البيع'),
        'rented' => t('st_rented', 'تم الإيجار'),
        'rejected' => t('st_rejected', 'مرفوض'),
    ];
    return $map[$status] ?? $status;
}

if (!function_exists('area_name')) {
    function area_name(?array $row, string $lang): string
    {
        if (!$row) return '';
        return $lang === 'en' && !empty($row['area_en']) ? (string)$row['area_en'] : (string)($row['area_ar'] ?? '');
    }
}
if (!function_exists('price_conflicts')) {
    function price_conflicts(): array
    {
        $pdo = db();
        $sql = "SELECT p.id AS property_id, p.property_code, p.title_ar, p.title_en, p.area_id, p.property_type_id, l.deal_type, COUNT(l.id) AS n_listings, MIN(l.price) AS min_price, MAX(l.price) AS max_price, COUNT(DISTINCT l.price) AS n_prices FROM properties p JOIN listings l ON l.property_id = p.id AND l.status = 'published' GROUP BY p.id, l.deal_type HAVING COUNT(l.id) >= 2 AND COUNT(DISTINCT l.price) >= 2 ORDER BY (MAX(l.price) - MIN(l.price)) DESC";
        $groups = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($groups as $g) {
            $st = $pdo->prepare("SELECT l.id, l.listing_code, l.price, l.status, l.deal_type, l.published_at, u.name AS publisher_name FROM listings l LEFT JOIN users u ON u.id = l.publisher_user_id WHERE l.property_id = ? AND l.deal_type = ? AND l.status = 'published' ORDER BY l.price ASC, l.id ASC");
            $st->execute([(int)$g['property_id'], $g['deal_type']]);
            $g['listings'] = $st->fetchAll(PDO::FETCH_ASSOC);
            $min = (float)$g['min_price'];
            $max = (float)$g['max_price'];
            $g['diff'] = $max - $min;
            $g['pct'] = $min > 0 ? ($max - $min) / $min * 100 : 0;
            $out[] = $g;
        }
        return $out;
    }
}
if (!function_exists('price_conflicts_count')) {
    function price_conflicts_count(): int
    {
        $pdo = db();
        $row = $pdo->query("SELECT COUNT(*) AS c FROM (SELECT p.id, l.deal_type FROM properties p JOIN listings l ON l.property_id = p.id AND l.status = 'published' GROUP BY p.id, l.deal_type HAVING COUNT(l.id) >= 2 AND COUNT(DISTINCT l.price) >= 2) t")->fetch(PDO::FETCH_ASSOC);
        return (int)($row['c'] ?? 0);
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        return auth_user();
    }
}
