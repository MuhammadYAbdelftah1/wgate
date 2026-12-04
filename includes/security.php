<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    $token = $_POST['csrf_token'] ?? ($_POST['_csrf'] ?? '');
    return is_string($token) && $token !== '' && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || $token === '' || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
        http_response_code(419);
        exit(current_lang() === 'ar' ? 'انتهت صلاحية النموذج. أعد المحاولة.' : 'Invalid form token. Try again.');
    }
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
    }
}

function install_guard(): void
{
    if (defined('WGATE_ENV') && WGATE_ENV === 'local') {
        return;
    }
    if (is_file(WGATE_INSTALLED_FLAG)) {
        http_response_code(403);
        exit('Installer locked. Delete storage/.installed only if you intentionally reinstall.');
    }
}

function safe_redirect_path(string $path): string
{
    if ($path === '' || str_contains($path, '://') || str_starts_with($path, '//')) {
        return '/index.php';
    }
    return $path[0] === '/' ? $path : '/' . $path;
}
