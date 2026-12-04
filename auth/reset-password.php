<?php
/**
 * WGATE — إعادة تعيين كلمة السر (set a new password from a reset link).
 *
 * URL: /auth/reset-password.php?token=<64 hex chars>
 *
 *   - The token is looked up by its SHA-256 hash in password_resets.
 *   - It must be unused and unexpired (60 minutes from issue).
 *   - On a valid POST: the user's password is replaced with
 *     password_hash(..., PASSWORD_DEFAULT), the token is marked used,
 *     and every other open token for that user is invalidated too.
 *   - The visitor is redirected to login.php with a success flash.
 *
 * ASSUMPTION: the users table password column is named `password`
 * (see INTEGRATION.md — rename in the UPDATE below if the live
 * column is `password_hash`).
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

// PDO handle: prefer the global $pdo from bootstrap; fall back to db().
$pdo = $GLOBALS['pdo'] ?? null;
if (!$pdo instanceof PDO && function_exists('db')) {
    $pdo = db();
}

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$error = null;
$reset = null; // password_resets row when the token is valid

if ($pdo instanceof PDO && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare(
        'SELECT id, user_id, expires_at, used_at, (expires_at >= NOW()) AS is_valid
           FROM password_resets
          WHERE token_hash = ?
          LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && $row['used_at'] === null && !empty($row['is_valid'])) {
        $reset = $row;
    }
}

if ($reset === null) {
    $error = 'رابط إعادة التعيين غير صالح أو انتهت صلاحيته. اطلب رابطاً جديداً.';
}

if ($error === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'انتهت صلاحية الجلسة، حاول مرة أخرى من الرابط اللي وصلك.';
    } else {
        $pass1 = (string) ($_POST['password'] ?? '');
        $pass2 = (string) ($_POST['password_confirm'] ?? '');

        if (mb_strlen($pass1) < 8) {
            $error = 'كلمة السر لازم تكون 8 حروف أو أرقام على الأقل.';
        } elseif ($pass1 !== $pass2) {
            $error = 'كلمتا السر غير متطابقتين، راجعهم وحاول تاني.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($pass1, PASSWORD_DEFAULT), (int) $reset['user_id']]);

            // Burn this token and every other open token for the user.
            $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
                ->execute([(int) $reset['user_id']]);

            $_SESSION['flash_success'] = 'تم تغيير كلمة السر بنجاح. سجل الدخول بكلمة السر الجديدة.';
            header('Location: login.php');
            exit;
        }
    }
}

$pageTitle = 'إعادة تعيين كلمة السر';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="auth-wrap">
    <div class="auth-card">
        <h1>إعادة تعيين كلمة السر</h1>

        <?php if ($error !== null && $reset === null): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
            <p class="auth-alt"><a href="forgot-password.php">اطلب رابط إعادة تعيين جديد</a></p>
        <?php else: ?>
            <?php if ($error !== null): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>
            <p>اكتب كلمة سر جديدة لحسابك (8 حروف أو أرقام على الأقل).</p>
            <form method="post" action="reset-password.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="form-group">
                    <label for="password">كلمة السر الجديدة</label>
                    <input type="password" id="password" name="password" required
                           autocomplete="new-password" dir="ltr" minlength="8">
                </div>
                <div class="form-group">
                    <label for="password_confirm">تأكيد كلمة السر</label>
                    <input type="password" id="password_confirm" name="password_confirm" required
                           autocomplete="new-password" dir="ltr" minlength="8">
                </div>
                <button type="submit" class="btn btn-gold btn-block">حفظ كلمة السر الجديدة</button>
            </form>
            <p class="auth-alt"><a href="login.php">رجوع لتسجيل الدخول</a></p>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
