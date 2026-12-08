<?php

defined('ABSPATH') || exit;

add_filter('woocommerce_checkout_fields', function (array $fields) {
    foreach (['billing_company', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state'] as $key) {
        unset($fields['billing'][$key]);
    }
    $fields['billing']['billing_phone']['required'] = true;
    $fields['billing']['billing_phone']['description'] = 'We call before doing any extra work over $20.';
    $fields['billing']['billing_postcode']['label'] = 'ZIP code';
    $fields['order']['order_comments']['placeholder'] = 'Gate codes, pickup notes, or anything else for the mechanic.';
    return $fields;
});

add_filter('woocommerce_billing_fields', function (array $fields) {
    if (isset($fields['billing_country'])) {
        $fields['billing_country']['class'][] = 'ln-hidden-field';
    }
    return $fields;
});

add_filter('woocommerce_enable_order_notes_field', '__return_true');
add_filter('woocommerce_cart_needs_shipping_address', '__return_false');

add_action('template_redirect', function () {
    if (function_exists('is_shop') && (is_shop() || is_product() || is_product_category() || is_product_tag())) {
        wp_safe_redirect(home_url('/services/'), 301);
        exit;
    }
});

add_filter('woocommerce_return_to_shop_redirect', fn() => home_url('/services/'));
add_filter('woocommerce_continue_shopping_redirect', fn() => home_url('/services/'));

add_action('woocommerce_thankyou', function ($order_id) {
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }
    $slots = [];
    foreach ($order->get_items() as $item) {
        if ($item->get_meta('Drop-off')) {
            $slots[] = $item->get_meta('Drop-off');
        }
    }
    if (!$slots) {
        return;
    }
    $b = ln_business();
    printf(
        '<section class="ln-thanks"><h2>See you %s</h2><p>Bring the bike to %s, %s. If you need to move the time, reply to the confirmation email or call %s.</p></section>',
        esc_html(implode(' and ', $slots)),
        esc_html($b['street']),
        esc_html($b['city']),
        esc_html($b['phone'])
    );
}, 5);

add_filter('woocommerce_order_button_text', fn() => 'Confirm booking');

add_filter('wc_add_to_cart_message_html', fn($message) => isset($_POST['ln_slot']) ? '' : $message);
