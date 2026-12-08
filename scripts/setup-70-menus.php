<?php

function ln_menu(string $name, string $location, array $items): void
{
    $menu = wp_get_nav_menu_object($name);
    $menu_id = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu($name);
    foreach (wp_get_nav_menu_items($menu_id) ?: [] as $item) {
        wp_delete_post($item->ID, true);
    }
    foreach ($items as $i => [$title, $path]) {
        $page = get_page_by_path(trim($path, '/'));
        $args = ['menu-item-title' => $title, 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1];
        if ($page) {
            $args += ['menu-item-object' => 'page', 'menu-item-object-id' => $page->ID, 'menu-item-type' => 'post_type'];
        } else {
            $args += ['menu-item-url' => home_url($path), 'menu-item-type' => 'custom'];
        }
        wp_update_nav_menu_item($menu_id, 0, $args);
    }
    $locations = get_theme_mod('nav_menu_locations', []);
    $locations[$location] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
}

ln_menu('Header', 'primary', [
    ['Services', '/services/'],
    ['Prices', '/pricing/'],
    ['Questions', '/faq/'],
    ['Journal', '/journal/'],
    ['Contact', '/contact/'],
]);
ln_menu('Footer', 'footer', [
    ['Book a drop-off', '/book/'],
    ['Services', '/services/'],
    ['Prices', '/pricing/'],
    ['Questions', '/faq/'],
    ['Journal', '/journal/'],
    ['Booking terms', '/booking-terms/'],
    ['Privacy', '/privacy-policy/'],
    ['Picture credits', '/credits/'],
]);

WP_CLI::success('Menus set.');
