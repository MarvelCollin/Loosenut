<?php

require_once __DIR__ . '/lib/elementor.php';

$services = require __DIR__ . '/services.php';
$category = get_term_by('slug', 'services', 'product_cat');
$category_id = $category ? (int) $category->term_id : (int) wp_insert_term('Services', 'product_cat', ['slug' => 'services'])['term_id'];

$order = 0;
foreach ($services as $slug => $s) {
    $existing = get_page_by_path($slug, OBJECT, 'product');
    $product = $existing ? wc_get_product($existing->ID) : new WC_Product_Simple();
    $product->set_name($s['name']);
    $product->set_slug($slug);
    $product->set_status('publish');
    $product->set_catalog_visibility('hidden');
    $product->set_sku($s['sku']);
    $product->set_regular_price((string) $s['price']);
    $product->set_virtual(true);
    $product->set_sold_individually(false);
    $product->set_tax_status('none');
    $product->set_short_description($s['short']);
    $product->set_description($s['lede']);
    $product->set_category_ids([$category_id]);
    $product->set_reviews_allowed(false);
    $product->set_menu_order($order++);
    $image = ln_media($s['image']);
    if ($image) {
        $product->set_image_id($image);
    }
    $product->update_meta_data('_ln_service', 'yes');
    $product->update_meta_data('_ln_deposit', (string) $s['deposit']);
    $product->update_meta_data('_ln_time', $s['time']);
    $id = $product->save();
    WP_CLI::log("service {$slug} #{$id} \${$s['price']} deposit \${$s['deposit']}");
}

WP_CLI::success('Service products saved.');
