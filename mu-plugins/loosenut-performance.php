<?php
/*
Plugin Name: Loosenut performance
Description: WebP sub-sizes, no emoji script, lighter front end for guests.
*/

add_filter('image_editor_output_format', function (array $formats) {
    $formats['image/jpeg'] = 'image/webp';
    $formats['image/png'] = 'image/webp';
    return $formats;
});
add_filter('big_image_size_threshold', fn() => 1920);
add_filter('wp_editor_set_quality', fn($q, $mime) => $mime === 'image/webp' ? 78 : $q, 10, 2);

remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');
add_filter('emoji_svg_url', '__return_false');

add_action('wp_enqueue_scripts', function () {
    if (is_admin() || is_user_logged_in()) {
        return;
    }
    if (function_exists('is_woocommerce') && !is_cart() && !is_checkout() && !is_account_page()) {
        foreach (['wc-blocks-style', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general', 'wc-blocks-vendors-style'] as $handle) {
            wp_dequeue_style($handle);
        }
        foreach (['wc-cart-fragments', 'woocommerce', 'wc-add-to-cart', 'sourcebuster-js', 'wc-order-attribution'] as $handle) {
            wp_dequeue_script($handle);
        }
    }
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('classic-theme-styles');
}, 99);

add_filter('wpcf7_load_js', '__return_true');
add_filter('wpcf7_load_css', '__return_false');

add_action('wp_default_scripts', function (WP_Scripts $scripts) {
    if (is_admin() || !isset($scripts->registered['jquery'])) {
        return;
    }
    $scripts->registered['jquery']->deps = array_diff($scripts->registered['jquery']->deps, ['jquery-migrate']);
    foreach (['jquery', 'jquery-core'] as $handle) {
        $scripts->add_data($handle, 'group', 1);
    }
});

add_action('wp_enqueue_scripts', function () {
    if (!is_admin() && !is_user_logged_in()) {
        wp_dequeue_style('wc-ppcp-mini-cart-buttons');
    }
}, 100);

function loosenut_unready_payment_sources(): array
{
    static $sources = null;
    if ($sources !== null) {
        return $sources;
    }
    $sources = [];
    $stripe = get_option('woocommerce_stripe_settings', []);
    $stripeKey = ($stripe['testmode'] ?? 'yes') === 'yes' ? ($stripe['test_publishable_key'] ?? '') : ($stripe['publishable_key'] ?? '');
    if ($stripeKey === '') {
        $sources[] = 'woocommerce-gateway-stripe';
        $sources[] = 'js.stripe.com';
    }
    $paypal = get_option('woocommerce_ppcp-gateway_settings', []);
    if (($paypal['enabled'] ?? 'no') !== 'yes') {
        $sources[] = 'woocommerce-paypal-payments';
        $sources[] = 'paypal.com';
    }
    return $sources;
}

add_filter('script_loader_tag', function (string $tag, string $handle, string $src) {
    if (is_admin()) {
        return $tag;
    }
    foreach (loosenut_unready_payment_sources() as $needle) {
        if (str_contains($src, $needle)) {
            return '';
        }
    }
    return $tag;
}, 10, 3);

add_filter('max_srcset_image_width', fn() => 1400);
add_filter('wp_omit_loading_attr_threshold', fn() => 1);
add_filter('wp_get_loading_optimization_attributes', function (array $attrs, string $tag) {
    static $leadClaimed = false;
    if (is_admin() || $tag !== 'img') {
        return $attrs;
    }
    if (!$leadClaimed) {
        $leadClaimed = true;
        unset($attrs['loading']);
        $attrs['fetchpriority'] = 'high';
        return $attrs;
    }
    unset($attrs['fetchpriority']);
    $attrs['loading'] = 'lazy';
    return $attrs;
}, 10, 2);

function loosenut_is_lean_front(): bool
{
    return !is_admin() && !is_user_logged_in() && !isset($_GET['elementor-preview']) && !wp_doing_ajax();
}

add_action('wp_footer', function () {
    if (!loosenut_is_lean_front()) {
        return;
    }
    foreach (['elementor-frontend', 'elementor-frontend-modules', 'elementor-webpack-runtime'] as $handle) {
        wp_dequeue_script($handle);
    }
}, 11);

add_action('wp_enqueue_scripts', function () {
    foreach (['swv', 'contact-form-7'] as $handle) {
        wp_script_add_data($handle, 'strategy', 'defer');
    }
}, 100);

function loosenut_inline_css_file(string $src): ?string
{
    $url = strtok($src, '?');
    $base = content_url();
    if (!str_starts_with($url, $base) || !str_ends_with($url, '.css')) {
        return null;
    }
    $file = WP_CONTENT_DIR . substr($url, strlen($base));
    if (!is_readable($file) || filesize($file) > 70000) {
        return null;
    }
    $css = (string) file_get_contents($file);
    $dir = dirname($url) . '/';
    return preg_replace_callback('/url\(\s*([\'"]?)(?!data:|https?:|\/|#)([^\'")]+)\1\s*\)/i', fn($m) => 'url(' . $m[1] . $dir . $m[2] . $m[1] . ')', $css);
}

add_action('wp_head', function () {
    if (!loosenut_is_lean_front()) {
        return;
    }
    $styles = wp_styles();
    $styles->all_deps($styles->queue);
    foreach ($styles->to_do as $handle) {
        $item = $styles->registered[$handle] ?? null;
        if (!$item || !$item->src || !empty($item->extra['conditional'])) {
            continue;
        }
        $css = loosenut_inline_css_file((string) $item->src);
        if ($css === null) {
            continue;
        }
        $media = $item->args && $item->args !== 'all' ? $item->args : '';
        $item->src = false;
        $before = $item->extra['after'] ?? [];
        $item->extra['after'] = array_merge([$media ? '@media ' . $media . '{' . $css . '}' : $css], $before);
    }
    $styles->to_do = [];
}, 7);

add_action('after_setup_theme', function () {
    $themes = array_filter([wp_get_theme(), wp_get_theme()->parent()]);
    $key = implode('|', array_map(fn($t) => $t->get_stylesheet() . '@' . $t->get('Version'), $themes));
    $saved = get_transient('loosenut_post_templates');
    if (is_array($saved) && ($saved['key'] ?? '') === $key) {
        foreach ($saved['templates'] as $hash => $templates) {
            wp_cache_add('post_templates-' . $hash, $templates, 'themes', 1800);
        }
        return;
    }
    add_action('shutdown', function () use ($themes, $key) {
        $templates = [];
        foreach ($themes as $theme) {
            $theme->get_post_templates();
            $hash = md5($theme->get_theme_root() . '/' . $theme->get_stylesheet());
            $value = wp_cache_get('post_templates-' . $hash, 'themes');
            if (!is_array($value)) {
                return;
            }
            $templates[$hash] = $value;
        }
        set_transient('loosenut_post_templates', ['key' => $key, 'templates' => $templates], DAY_IN_SECONDS);
    });
}, 1);

add_action('switch_theme', fn() => delete_transient('loosenut_post_templates'));
add_action('upgrader_process_complete', fn() => delete_transient('loosenut_post_templates'));

add_filter('wp_calculate_image_sizes', function ($sizes, $size, $src) {
    if (is_array($size) && (int) $size[0] === 720 && (int) $size[1] === 900) {
        return '(max-width: 900px) 46vw, 240px';
    }
    return $sizes;
}, 10, 3);

add_filter('wp_content_img_tag', function (string $html) {
    static $panel = 0;
    if (is_admin() || !is_front_page() || !str_contains($html, 'size-ln-panel')) {
        return $html;
    }
    if (in_array($panel++, [1, 7, 8, 9], true)) {
        $html = str_replace('<img ', '<img loading="eager" ', preg_replace('/ loading="[a-z]+"/', '', $html));
    }
    return $html;
}, 5);
