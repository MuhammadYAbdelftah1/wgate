<?php
declare(strict_types=1);
require_once __DIR__.'/../config.php';
require_once __DIR__ . '/lang_boot.php';
require_once __DIR__.'/db.php';
require_once __DIR__.'/helpers.php';
require_once __DIR__.'/rbac.php';
require_once __DIR__.'/listings_repo.php';
require_once __DIR__.'/security.php';
require_once __DIR__.'/i18n_auto.php';
require_once __DIR__.'/unit_location.php';
ensure_units_location_columns();
// Auto-translate Arabic listing/unit/area content to English on save.
// i18n_autofill_post() only fills English fields that are empty, and never
// overwrites English text a user typed manually.
i18n_autofill_post();
// Keep staff_role in session fresh for admin pages
if (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin' && !array_key_exists('staff_role', $_SESSION['user'])) {
    refresh_auth_user_from_db();
}
