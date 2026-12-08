<?php

defined('ABSPATH') || exit;

add_action('template_redirect', function () {
    if (!is_404()) {
        return;
    }
    $moved = [
        'services/flat-fix-tyres' => '/services/flat-fix-tires/',
        'goatheads-why-davis-tyres-go-flat' => '/goatheads-why-davis-tires-go-flat/',
    ];
    $path = trim((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    if (isset($moved[$path])) {
        wp_safe_redirect(home_url($moved[$path]), 301);
        exit;
    }
}, 1);
