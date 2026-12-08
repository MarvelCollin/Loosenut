<?php

defined('ABSPATH') || exit;

define('LN_THEME_VERSION', '1.0.0');

require_once __DIR__ . '/inc/business.php';
require_once __DIR__ . '/inc/shortcodes.php';
require_once __DIR__ . '/inc/woocommerce.php';
require_once __DIR__ . '/inc/redirects.php';

add_action('after_setup_theme', function () {
    register_nav_menus([
        'primary' => 'Header',
        'footer'  => 'Footer',
    ]);
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_image_size('ln-panel', 720, 900, true);
    add_image_size('ln-wide', 1600, 900, true);
}, 20);

add_filter('hello_elementor_header_footer', '__return_false');
add_filter('hello_elementor_page_title', fn($show) => is_singular('post') || is_home() || is_archive() ? $show : false);

add_action('wp_enqueue_scripts', function () {
    $dir = get_stylesheet_directory_uri() . '/assets';
    $path = get_stylesheet_directory() . '/assets';
    wp_enqueue_style('loosenut', $dir . '/css/loosenut.css', ['hello-elementor'], (string) filemtime($path . '/css/loosenut.css'));
}, 20);

add_action('wp_head', function () {
    $dir = get_stylesheet_directory_uri() . '/assets';
    foreach (['/vendor/gsap.min.js', '/vendor/ScrollTrigger.min.js'] as $file) {
        printf('<link rel="preload" href="%s" as="script">' . "
", esc_url($dir . $file . '?ver=3.13.0'));
    }
}, 2);

add_action('wp_footer', function () {
    $dir = get_stylesheet_directory_uri() . '/assets';
    $path = get_stylesheet_directory() . '/assets';
    printf('<script src="%s"></script>' . "
", esc_url($dir . '/vendor/gsap.min.js?ver=3.13.0'));
    printf('<script src="%s"></script>' . "
", esc_url($dir . '/vendor/ScrollTrigger.min.js?ver=3.13.0'));
    printf('<script src="%s"></script>' . "
", esc_url($dir . '/js/loosenut.js?ver=' . filemtime($path . '/js/loosenut.js')));
}, 1);

add_action('wp_enqueue_scripts', function () {
    foreach (['hello-elementor-header-footer', 'hello-elementor-theme-style'] as $handle) {
        wp_dequeue_style($handle);
    }
    if (!is_user_logged_in()) {
        wp_dequeue_style('dashicons');
    }
}, 100);

add_action('wp_head', function () {
    $dir = get_stylesheet_directory_uri() . '/assets/fonts';
    printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($dir . '/big-shoulders-display-latin-800.woff2'));
    printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($dir . '/young-serif-latin-400.woff2'));
    echo '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Crect width=%2732%27 height=%2732%27 fill=%27%23121310%27/%3E%3Ccircle cx=%2716%27 cy=%2716%27 r=%279%27 fill=%27none%27 stroke=%27%23DCF23A%27 stroke-width=%274%27/%3E%3Ccircle cx=%2716%27 cy=%2716%27 r=%272.5%27 fill=%27%23DCF23A%27/%3E%3C/svg%3E">' . "\n";
    $boot = is_front_page() ? 'true' : 'false';
    echo "<script>(function(d){var r=d.documentElement;r.classList.add('ln-js');setTimeout(function(){if(d.querySelector('.ln-book:not(.is-enhanced)'))r.classList.remove('ln-js')},6000);if(matchMedia('(prefers-reduced-motion: reduce)').matches)return;r.classList.add('ln-motion');try{var l=localStorage.getItem('ln-view')==='list'||matchMedia('(max-height: 499px)').matches;if(l){r.classList.add('ln-list')}if({$boot}&&!l&&!sessionStorage.getItem('ln-boot')){r.classList.add('ln-booting')}}catch(e){}setTimeout(function(){if(!window.lnReady){r.classList.remove('ln-motion','ln-booting')}},6000)})(document);</script>\n";
}, 1);

add_filter('body_class', function (array $classes) {
    $classes[] = 'ln';
    return $classes;
});

add_filter('excerpt_length', fn() => 28);
add_filter('excerpt_more', fn() => '…');
