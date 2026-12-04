<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (auth_user()) {
    redirect(auth_user()['role'] === 'admin' ? '/admin/index.php' : '/dashboard/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    try {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1');
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch();
        if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
            unset($user['password_hash']);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'] ?? null,
                'role' => $user['role'],
                'staff_role' => $user['staff_role'] ?? null,
                'company_name' => $user['company_name'] ?? null,
                'status' => $user['status'],
            ];
            redirect($user['role'] === 'admin' ? '/admin/index.php' : '/dashboard/index.php');
        }
        $error = current_lang() === 'ar' ? 'بيانات الدخول غير صحيحة' : 'Invalid credentials';
    } catch (Throwable $e) {
        $error = current_lang() === 'ar' ? 'قاعدة البيانات غير جاهزة — شغّل install.php' : 'Database not ready — run install.php';
    }
}

$pageTitle = t('login_title');
$demoAccounts = [
    ['label' => 'أدمن', 'email' => 'admin@wgate.eg', 'pass' => 'Admin@12345'],
    ['label' => 'مالك', 'email' => 'owner@wgate.eg', 'pass' => 'Owner@123'],
    ['label' => 'المشتري', 'email' => 'seeker@wgate.eg', 'pass' => 'Seeker@123'],
    ['label' => 'مسوق', 'email' => 'marketer@wgate.eg', 'pass' => 'Marketer@123'],
    ['label' => 'مكتب', 'email' => 'office@wgate.eg', 'pass' => 'Office@123'],
    ['label' => 'مطور', 'email' => 'developer@wgate.eg', 'pass' => 'Developer@123'],
];
require __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
  <div style="width:min(100%,920px);display:grid;gap:16px;grid-template-columns:1fr 1.1fr;align-items:start">
            <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success"><?= e($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>
        <form class="auth-card reveal" method="post" id="loginForm" style="width:100%;max-width:none">
      <h1><?= e(t('login_title')) ?></h1>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <div class="field">
        <label><?= e(current_lang() === 'ar' ? 'البريد الإلكتروني أو رقم الهاتف' : 'Email or phone') ?></label>
        <input class="input" type="text" name="email" id="loginEmail" required>
      </div>
      <div class="field">
        <label><?= e(t('password')) ?></label>
        <input class="input" type="password" name="password" id="loginPassword" required>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <a href="forgot-password.php"><?= e(current_lang() === 'ar' ? 'نسيت كلمة السر؟' : 'Forgot your password?') ?></a>
        <a class="btn" href="google.php">Google</a>
      </div>
      <button class="btn btn-primary" type="submit"><?= e(t('nav_login')) ?></button>
      <p class="muted"><?= e(t('no_account')) ?> <a href="<?= e(url('/auth/register.php')) ?>"><?= e(t('nav_register')) ?></a></p>
    </form>

    <aside class="auth-card reveal reveal-delay-1" style="width:100%;max-width:none;background:var(--forest);color:var(--ivory)">
      <h2 style="margin:0;font-size:1.15rem;color:var(--champagne)">حسابات تجريبية للاختبار</h2>
      <p class="muted" style="color:rgba(250,247,238,.75);margin:0">اضغط أي حساب عشان يتعبى تلقائي — هتتشال بعد الإطلاق.</p>
      <div style="display:grid;gap:8px;margin-top:8px">
        <?php foreach ($demoAccounts as $acc): ?>
          <button
            type="button"
            class="btn btn-outline demo-fill"
            style="justify-content:space-between;border-color:rgba(250,247,238,.25);color:var(--ivory);width:100%"
            data-email="<?= e($acc['email']) ?>"
            data-pass="<?= e($acc['pass']) ?>"
          >
            <span><?= e($acc['label']) ?></span>
            <span style="opacity:.85;font-size:.82rem"><?= e($acc['email']) ?> / <?= e($acc['pass']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </aside>
  </div>
</div>
<script>
document.querySelectorAll('.demo-fill').forEach((btn) => {
  btn.addEventListener('click', () => {
    document.getElementById('loginEmail').value = btn.dataset.email || '';
    document.getElementById('loginPassword').value = btn.dataset.pass || '';
  });
});
</script>
<style>
@media (max-width: 900px) {
  .auth-wrap > div { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/../includes/footer.php'; ?>
