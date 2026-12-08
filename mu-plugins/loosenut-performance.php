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
