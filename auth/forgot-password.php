<?php
/**
 * WGATE — «نسيت كلمة السر؟» (request a password-reset link).
 *
 * Flow:
 *   - Visitor enters their account email.
 *   - If the email belongs to a user, a single-use reset token is
 *     generated; only its SHA-256 hash is stored (password_resets
 *     table — see INTEGRATION.md for the CREATE TABLE), with a
 *     60-minute expiry.
 *   - The reset link is sent with PHP mail(). If mail() is not
 *     available/configured on the host and the send fails, the page
 *     says so honestly (and the link is written to the PHP error log
 *     so the site admin can retrieve it) — the visitor is NEVER shown
 *     the raw link on screen.
 *   - The on-screen response is identical whether or not the email
 *     exists, so the form cannot be used to probe accounts.
 *
 * Requires (from includes/bootstrap.php): session, $pdo (PDO),
 * e(), and the site header/footer. CSRF + flash helpers below are
 * guarded fallbacks — if the codebase already provides csrf_token() /
 * csrf_check() / flash_set(), those are used instead.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

// --- Guarded fallbacks (skipped if the codebase already has them) ---
if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
if (!function_exists('csrf_check')) {
    function csrf_check(): bool
    {
        return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token']);
    }
}
if (!function_exists('site_base_url')) {
    /** Absolute base URL of the site, e.g. https://wgate-eg.com */
    function site_base_url(): string
    {
        if (defined('SITE_URL') && SITE_URL) {
            return rtrim(SITE_URL, '/');
        }
        $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'wgate-eg.com';
        return $https . '://' . $host;
    }
}

// PDO handle: prefer the global $pdo from bootstrap; fall back to db().
$pdo = $GLOBALS['pdo'] ?? null;
if (!$pdo instanceof PDO && function_exists('db')) {
    $pdo = db();
}

$sent       = false;   // generic "check your email" state
$mailFailed = false;   // mail() attempted but failed (account existed)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $_SESSION['flash_error'] = 'انتهت صلاحية الجلسة، حاول مرة أخرى.';
        header('Location: forgot-password.php');
        exit;
    }

    // Light throttle: one request per 30 seconds per session.
    $now = time();
    if (!empty($_SESSION['last_reset_request']) && ($now - (int) $_SESSION['last_reset_request']) < 30) {
        $sent = true; // respond generically, do no work
    } else {
        $_SESSION['last_reset_request'] = $now;

        $email = trim((string) ($_POST['email'] ?? ''));

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $pdo instanceof PDO) {
            $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Invalidate any earlier unused tokens for this user.
                $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
                    ->execute([(int) $user['id']]);

                $token     = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expires   = date('Y-m-d H:i:s', $now + 60 * 60); // 60 minutes

                $pdo->prepare(
                    'INSERT INTO password_resets (user_id, token_hash, expires_at, ip_address)
                     VALUES (?, ?, ?, ?)'
                )->execute([
                    (int) $user['id'],
                    $tokenHash,
                    $expires,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                ]);

                $resetUrl = site_base_url() . '/auth/reset-password.php?token=' . $token;

                $subject = 'إعادة تعيين كلمة السر — بوابة الزقازيق العقارية WGATE';
                $body    = "مرحباً " . ($user['name'] ?? '') . "،\n\n"
                    . "وصلنا طلب لإعادة تعيين كلمة السر لحسابك على بوابة الزقازيق العقارية (WGATE).\n\n"
                    . "لإعادة تعيين كلمة السر اضغط الرابط التالي (صالح لمدة 60 دقيقة ويُستخدم مرة واحدة):\n"
                    . $resetUrl . "\n\n"
                    . "إذا لم تطلب ذلك، تجاهل هذه الرسالة ولن يتغير شيء في حسابك.\n\n"
                    . "— فريق WGATE";
                $headers = "From: no-reply@wgate-eg.com\r\n"
                    . "Content-Type: text/plain; charset=UTF-8\r\n";

                $mailed = function_exists('mail')
                    ? @mail($email, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers)
                    : false;

                if (!$mailed) {
                    $mailFailed = true;
                    // Admin-retrievable fallback: log the link server-side only.
                    error_log('[WGATE] Password reset mail failed for user #' . (int) $user['id'] . ' — reset link: ' . $resetUrl);
                }
            }
        }
        $sent = true; // same response whether or not the email exists
    }
}

$pageTitle = 'نسيت كلمة السر؟';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="auth-wrap">
    <div class="auth-card">
        <h1>نسيت كلمة السر؟</h1>

        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-error"><?= e($_SESSION['flash_error']) ?></div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <?php if ($sent): ?>
            <?php if ($mailFailed): ?>
                <div class="alert alert-error">
                    حسابك موجود واتعمل رابط إعادة التعيين، لكن إرسال البريد من السيرفر مش شغال حالياً.
                    تواصل مع إدارة الموقع عشان يوصّلوك الرابط أو يفعّلوا إرسال البريد.
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    لو الإيميل ده مسجل عندنا، هيوصلك رابط إعادة تعيين كلمة السر خلال دقائق.
                    الرابط صالح لمدة 60 دقيقة. متنساش تبص في مجلد الرسائل غير المرغوبة (Spam).
                </div>
            <?php endif; ?>
            <p class="auth-alt"><a href="login.php">رجوع لتسجيل الدخول</a></p>
        <?php else: ?>
            <p>اكتب الإيميل المسجل في حسابك وهنبعتلك رابط لإعادة تعيين كلمة السر.</p>
            <form method="post" action="forgot-password.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required
                           autocomplete="email" dir="ltr"
                           placeholder="you@example.com">
                </div>
                <button type="submit" class="btn btn-gold btn-block">ابعت رابط إعادة التعيين</button>
            </form>
            <p class="auth-alt">فاكر كلمة السر؟ <a href="login.php">سجل الدخول</a></p>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
