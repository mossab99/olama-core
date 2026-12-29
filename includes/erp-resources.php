<?php
defined('ABSPATH') || exit;

// Directory names are the catalog IDs. Older modules use different text domains and page slugs.
function olama_erp_module($slug) {
    if (!is_string($slug)) return 'common';
    $slug = preg_replace('/^olama-/', '', (string)$slug);
    $aliases = [
        'academy-media-library'=>'media-library', 'registration'=>'invoice', 'tools'=>'performance-monitor',
        'security-monitor'=>'performance-monitor', 'communications'=>'messages', 'exam'=>'exam-engine',
        'exams'=>'exam-management', 'student-gateway'=>'student-gateway',
    ];
    foreach (['exam-management','exam-engine','performance-monitor','student-evaluation','student-gateway',
        'attendance','core','dashboard','emis','employees','invoice','kg','login','media-library',
        'messages','oracle-sync','pdf-tools','school','stores','supervision','transportation','users'] as $module) {
        if ($slug === $module || strpos($slug,$module.'-') === 0) return $module;
    }
    foreach ($aliases as $prefix=>$module) {
        if ($slug === $prefix || strpos($slug,$prefix.'-') === 0) return $module;
    }
    return 'common';
}

function olama_erp_catalog($module, $lang) {
    static $cache = [];
    $module = olama_erp_module($module);
    $lang = $lang === 'ar' ? 'ar' : 'en';
    if (!isset($cache[$lang][$module])) {
        $file = __DIR__ . "/../languages/erp/{$module}.json";
        $pairs = is_readable($file) ? json_decode(file_get_contents($file), true) : [];
        $cache[$lang][$module] = $pairs[$lang] ?? [];
    }
    return $cache[$lang][$module];
}

function olama_erp_dictionary($lang, $module = 'common') {
    static $base = [];
    if (!isset($base[$lang])) {
        $dictionary = [];
        foreach (['Olama_School_Helpers','OS_Helpers'] as $class) {
            if (is_callable([$class,'erp_translations'])) $dictionary += $class::erp_translations();
        }
        foreach (olama_erp_strings()['labels'] as [$en,$ar]) $dictionary[$en] = $ar;
        if (function_exists('apply_filters')) $dictionary = apply_filters('olama_erp_dictionary', $dictionary);
        $base[$lang] = olama_erp_catalog('common',$lang) + ($lang === 'ar' ? $dictionary : array_flip($dictionary));
    }
    if ($module === 'common') return $base[$lang];
    return olama_erp_catalog($module,$lang) + $base[$lang];
}

// Only UI strings belong here. Stored enum values, identifiers and personal data remain unchanged.
function olama_erp_ui($source, $module = 'common') {
    if (!is_string($source) || $source === '') return $source;
    $lang = olama_erp_language();
    $key = trim($source);
    $specific = olama_erp_catalog($module,$lang);
    $value = $specific[$key] ?? olama_erp_dictionary($lang)[$key] ?? null;
    if ($value === null || $key === '') return $source;
    return $source === $key ? $value : str_replace($key, $value, $source);
}

function olama_erp_translate($value, $source, $domain) {
    if (strpos($domain, 'olama-') !== 0 && $domain !== 'academy-media-library') return $value;
    if ($domain === 'olama-login') return $value; // Login already chooses a complete language pair.
    $translated = olama_erp_ui($source, $domain);
    if ($translated !== $source) return $translated;
    if (!olama_erp_rtl() && !preg_match('/[\x{0600}-\x{06ff}]/u',$source)) return $source;
    return $value;
}

function olama_erp_enqueue_language($module = '') {
    static $loaded = [];
    if ($module === '') $module = olama_erp_module($_GET['page'] ?? '');
    if (isset($loaded[$module])) return;
    $lang = olama_erp_language();
    $dir = $lang === 'ar' ? 'rtl' : 'ltr';
    $script = OLAMA_CORE_PATH . 'assets/erp-language.js';
    if (!$loaded) {
        wp_enqueue_script('olama-erp-language', OLAMA_CORE_URL.'assets/erp-language.js', [], filemtime($script), false);
        $labels = olama_erp_dictionary($lang,$module);
        $code = 'window.olamaLocale=' . wp_json_encode(compact('lang','dir','labels'), JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) . ';';
    } else {
        $extra = wp_json_encode(olama_erp_catalog($module,$lang), JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE);
        $code = 'Object.assign(window.olamaLocale.labels,' . $extra . ');';
    }
    $loaded[$module] = true;
    if (wp_script_is('olama-erp-language','done')) {
        wp_print_inline_script_tag($code);
    } else {
        wp_add_inline_script('olama-erp-language', $code, 'before');
    }
}

function olama_erp_shortcode_module($tag) {
    $special = ['olama_family_gateway'=>'student-gateway','olama_student_gateway'=>'student-gateway',
        'olama_exam'=>'exam-engine','olama_staff_attendance'=>'attendance','olama_communications'=>'messages'];
    return $special[$tag] ?? 'school';
}

add_action('wp_enqueue_scripts', static function () {
    global $post;
    if (!$post || !is_string($post->post_content)) return;
    preg_match_all('/\[(olama_[a-z0-9_]+|student-section-pswd)\b/', $post->post_content, $tags);
    foreach (array_unique($tags[1]) as $tag) {
        if ($tag !== 'olama_login' && shortcode_exists($tag)) olama_erp_enqueue_language(olama_erp_shortcode_module($tag));
    }
}, 1);

add_filter('do_shortcode_tag', static function ($html, $tag) {
    if (!is_string($html) || $html === '' || $tag === 'olama_login' ||
        ($tag !== 'student-section-pswd' && strpos($tag,'olama_') !== 0)) return $html;
    if (wp_doing_ajax() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST)) return $html;
    $module = olama_erp_shortcode_module($tag);
    olama_erp_enqueue_language($module);
    $lang = olama_erp_language();
    return '<div data-olama-view="'.esc_attr($module).'" lang="'.$lang.'" dir="'.($lang==='ar'?'rtl':'ltr').'">'.$html.'</div>';
}, 10, 2);