<?php
defined('ABSPATH') || exit;

function olama_erp_language() {
    $lang = get_option('olama_school_settings', [])['default_lang'] ?? '';
    if (in_array($lang, ['ar', 'en'], true)) return $lang;
    return strpos((string) get_option('WPLANG', defined('WPLANG') ? WPLANG : ''), 'ar') === 0 ? 'ar' : 'en';
}

function olama_erp_rtl() {
    return olama_erp_language() === 'ar';
}

function olama_erp_strings() {
    static $strings;
    if (!isset($strings)) {
        $strings = require __DIR__ . '/portal-strings.php';
        foreach ($strings['labels'] as $pair) {
            foreach ($pair as $source) $strings['labels'][$source] ??= $pair;
        }
    }
    return $strings;
}

function olama_erp_text($group, $key, $fallback = '') {
    $pair = olama_erp_strings()[$group][$key] ?? null;
    return $pair ? $pair[(int)olama_erp_rtl()] : $fallback;
}

require_once __DIR__.'/erp-resources.php';
add_filter('gettext', 'olama_erp_translate', 100, 3);
add_filter('ngettext', static function ($value, $one, $many, $number, $domain) {
    return olama_erp_translate($value, (int)$number === 1 ? $one : $many, $domain);
}, 100, 5);
add_filter('gettext_with_context', static function ($value, $source, $context, $domain) {
    return olama_erp_translate($value, $source, $domain);
}, 100, 4);

function olama_erp_screen() {
    $page = $_GET['page'] ?? '';
    return is_string($page) && preg_match('/^(olama-|academy-media-library)/', $page);
}

// Localize only the Installed Plugins list. Never change update keys or file paths.
add_filter('all_plugins', static function ($plugins) {
    $aliases = [
        'olama-invoice' => 'olama-registration',
        'olama-exam-engine' => 'olama-exam',
        'olama-media-library' => 'academy-media-library',
        'olama-performance-monitor' => 'olama-tools',
    ];
    foreach ($plugins as $file => &$plugin) {
        $folder = dirname($file);
        if (strpos($folder, 'olama-') !== 0) continue;
        $name = olama_erp_text('modules', $aliases[$folder] ?? $folder);
        if ($name !== '') $plugin['Name'] = (olama_erp_rtl() ? 'علماء · ' : 'Olama · ') . $name;
    }
    unset($plugin);
    return $plugins;
});

// Do not switch the locale of unrelated WordPress screens.
add_filter('plugin_locale', static function ($locale, $domain = '') {
    return strpos($domain, 'olama-') === 0 ? (olama_erp_rtl() ? 'ar' : 'en_US') : $locale;
}, 100, 2);
add_action('admin_enqueue_scripts', static function () {
    if (olama_erp_screen()) olama_erp_enqueue_language();
}, 1);
add_action('admin_menu', static function () {
    global $menu, $submenu;
    foreach ($menu as &$item) {
        $slug = $item[2] ?? '';
        if (!preg_match('/^(olama-|academy-media-library)/', $slug)) continue;
        $item[0] = olama_erp_text('modules', $slug, olama_erp_text('labels', $item[0], $item[0]));
        foreach (($submenu[$slug] ?? []) as $i => $child) {
            $submenu[$slug][$i][0] = olama_erp_text('labels', $child[0], olama_erp_ui($child[0], $slug));
        }
    }
}, PHP_INT_MAX - 2);
