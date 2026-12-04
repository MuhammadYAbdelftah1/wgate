<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (auth_user()) {
    redirect('/dashboard/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'seeker';
    $allowed = ['seeker', 'owner', 'marketer', 'office', 'developer'];
    if (!in_array($role, $allowed, true)) {
        $role = 'seeker';
    }
    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = current_lang() === 'ar' ? 'أكمل البيانات (كلمة المرور 6 أحرف على الأقل)' : 'Complete the form (password min 6 chars)';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db()->prepare('INSERT INTO users (name, email, phone, password_hash, role, company_name, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $company = trim($_POST['company_name'] ?? '') ?: null;
            $status = in_array($role, ['office', 'developer'], true) ? 'pending' : 'active';
            $stmt->execute([$name, $email, $phone ?: null, $hash, $role, $company, $status]);
            if ($status === 'pending') {
                flash('success', current_lang() === 'ar' ? 'تم إنشاء الحساب وبانتظار موافقة الإدارة' : 'Account created — awaiting admin approval');
                redirect('/auth/login.php');
            }
            $id = (int) db()->lastInsertId();
            $_SESSION['user'] = [
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'role' => $role,
                'company_name' => $company,
                'status' => $status,
            ];
            redirect('/dashboard/index.php');
        } catch (Throwable $e) {
            $error = current_lang() === 'ar' ? 'البريد مستخدم أو قاعدة البيانات غير جاهزة' : 'Email taken or database not ready';
        }
    }
}

$pageTitle = t('register_title');
require __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
  <form class="auth-card reveal" method="post">
    <h1><?= e(t('register_title')) ?></h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="field">
      <label><?= e(t('name')) ?></label>
      <input class="input" name="name" required>
    </div>
    <div class="field">
      <label><?= e(t('email')) ?></label>
      <input class="input" type="email" name="email" required>
    </div>
    <div class="field">
      <label><?= e(t('phone')) ?></label>
      <input class="input" name="phone">
    </div>
    <div class="field">
      <label><?= e(t('role')) ?></label>
      <select class="select" name="role">
        <option value="seeker"><?= e(t('role_seeker')) ?></option>
        <option value="owner"><?= e(t('role_owner')) ?></option>
        <option value="marketer"><?= e(t('role_marketer')) ?></option>
        <option value="office"><?= e(t('role_office')) ?></option>
        <option value="developer"><?= e(t('role_developer')) ?></option>
      </select>
    </div>
    <div class="field">
      <label><?= e(current_lang() === 'ar' ? 'اسم الشركة (اختياري)' : 'Company (optional)') ?></label>
      <input class="input" name="company_name">
    </div>
    <div class="field">
      <label><?= e(t('password')) ?></label>
      <input class="input" type="password" name="password" minlength="6" required>
    </div>
    <button class="btn btn-primary" type="submit"><?= e(t('nav_register')) ?></button>
    <p class="muted"><?= e(t('have_account')) ?> <a href="<?= e(url('/auth/login.php')) ?>"><?= e(t('nav_login')) ?></a></p>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
