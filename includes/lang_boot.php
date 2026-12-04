<?php
/**
 * WGATE — language boot snippet.
 *
 * Resolves the active language with this priority:
 *   1. ?lang= query parameter (only 'ar' or 'en' are accepted)
 *   2. 'wgate_lang' cookie
 *   3. $_SESSION['lang']
 *   4. DEFAULT: 'ar'  (Arabic is the site's first language)
 *
 * The resolved choice is persisted to BOTH the session and a 30-day
 * cookie, so a visitor who switches once stays switched everywhere
 * (public pages, dashboards, admin) without needing ?lang= again.
 *
 * Exposes:
 *   $LANG            — 'ar' or 'en'
 *   WGATE_LANG       — same value as a constant
 *   WGATE_DIR        — 'rtl' for Arabic, 'ltr' for English
 *   lang_url(array $overrides = [], ?string $base = null): string
 *                    — URL of the current (or given) page with the
 *                      lang parameter set/overridden, other query
 *                      parameters preserved.
 *   lang_switch_url(string $target): string
 *                    — URL of the current page in the other language.
 *
 * INTEGRATION (see INTEGRATION.md for the full note):
 *   In includes/bootstrap.php, require this file AFTER session_start()
 *   and BEFORE lang/ar.php / lang/en.php are loaded, then load the
 *   language file for $LANG:
 *
 *       require_once __DIR__ . '/lang_boot.php';
 *       require_once dirname(__DIR__) . '/lang/' . $LANG . '.php';
 *
 *   Requires an active session (bootstrap.php already starts one).
 *   Safe to include more than once (guarded).
 */

if (!defined('WGATE_LANG_BOOT_LOADED')) {
    define('WGATE_LANG_BOOT_LOADED', true);

    // --- Resolve -----------------------------------------------------
    $wgate_supported_langs = ['ar', 'en'];
    $wgate_default_lang    = 'ar';

    $LANG = null;

    // 1) Explicit choice in the URL wins.
    if (isset($_GET['lang']) && in_array($_GET['lang'], $wgate_supported_langs, true)) {
        $LANG = $_GET['lang'];
    }
    // 2) Remembered cookie.
    elseif (isset($_COOKIE['wgate_lang']) && in_array($_COOKIE['wgate_lang'], $wgate_supported_langs, true)) {
        $LANG = $_COOKIE['wgate_lang'];
    }
    // 3) Session value.
    elseif (isset($_SESSION['lang']) && in_array($_SESSION['lang'], $wgate_supported_langs, true)) {
        $LANG = $_SESSION['lang'];
    }
    // 4) Site default: Arabic first.
    else {
        $LANG = $wgate_default_lang;
    }

    // --- Persist -----------------------------------------------------
    $_SESSION['lang'] = $LANG;

    if (($_COOKIE['wgate_lang'] ?? null) !== $LANG) {
        // 30 days, site-wide path. Not HttpOnly: no sensitive data, and
        // client-side code may want to read it. SameSite=Lax is enough.
        setcookie('wgate_lang', $LANG, [
            'expires'  => time() + 60 * 60 * 24 * 30,
            'path'     => '/',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        // Make it visible to the rest of THIS request too.
        $_COOKIE['wgate_lang'] = $LANG;
    }

    define('WGATE_LANG', $LANG);
    define('WGATE_DIR', $LANG === 'ar' ? 'rtl' : 'ltr');

    // --- Helpers -----------------------------------------------------
    if (!function_exists('lang_url')) {
        /**
         * Build a URL for the current page (or $base) with query params
         * merged with $overrides. The active language is always present
         * unless explicitly overridden.
         */
        function lang_url(array $overrides = [], ?string $base = null): string
        {
            $params = $_GET;
            unset($params['lang']);
            $params['lang'] = $GLOBALS['LANG'] ?? 'ar';
            foreach ($overrides as $k => $v) {
                if ($v === null) {
                    unset($params[$k]);
                } else {
                    $params[$k] = $v;
                }
            }
            $path = $base ?? strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
            $qs   = http_build_query($params);
            return $path . ($qs !== '' ? '?' . $qs : '');
        }
    }

    if (!function_exists('lang_switch_url')) {
        /** URL of the current page switched to the given language. */
        function lang_switch_url(string $target): string
        {
            return lang_url(['lang' => $target]);
        }
    }
}
