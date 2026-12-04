<?php
/**
 * WGATE — «الدخول بجوجل» — INACTIVE PLACEHOLDER.
 *
 * Google sign-in is deliberately NOT wired up yet: OAuth redirect
 * URIs depend on the final official domain (wgate-eg.com) and no
 * Google client credentials exist in the project. This page exists so
 * the «الدخول بجوجل» button on the login page has an honest target
 * instead of a fake flow. It starts no OAuth, collects nothing, and
 * sends the visitor back to the normal login.
 *
 * When real credentials are available: replace this page with the
 * OAuth start (Google client ID from config, redirect to
 * https://accounts.google.com/o/oauth2/v2/auth with
 * redirect_uri = https://wgate-eg.com/auth/google-callback.php),
 * and see INTEGRATION.md.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

$pageTitle = 'الدخول بجوجل';
require_once __DIR__ . '/../includes/header.php';
?>

<main class="auth-wrap">
    <div class="auth-card">
        <h1>الدخول بجوجل</h1>
        <div class="alert alert-info">
            الدخول بجوجل سيُفعَّل قريباً. حالياً تقدر تسجل الدخول بالإيميل أو رقم التليفون وكلمة السر.
        </div>
        <p class="auth-alt"><a class="btn btn-gold btn-block" href="login.php">المتابعة لتسجيل الدخول</a></p>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
