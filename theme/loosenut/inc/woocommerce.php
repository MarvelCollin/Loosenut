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

add_action('woocommerce_checkout_before_customer_details', function () {
    $rows = [];
    foreach (WC()->cart ? WC()->cart->get_cart() : [] as $item) {
        if (empty($item['ln_slot'])) {
            continue;
        }
        $slot = LN_Booking_Schedule::parse($item['ln_slot']);
        $rows[] = '<li><strong>' . esc_html($slot ? LN_Booking_Schedule::label($slot) : $item['ln_slot']) . '</strong> ' . esc_html($item['data']->get_name() . ($item['ln_bike'] ? ', ' . $item['ln_bike'] : '')) . '</li>';
    }
    if ($rows) {
        echo '<div class="ln-co-summary"><p class="ln-co-summary__head">Your booking</p><ul>' . implode('', $rows) . '</ul><p class="ln-co-summary__total">Due at the counter: ' . wp_kses_post(WC()->cart->get_total()) . '</p></div>';
    }
});

add_filter('gettext', function ($translated, $text, $domain) {
    if ($domain !== 'woocommerce') {
        return $translated;
    }
    $map = ['Cart totals' => 'Total', 'Return to shop' => 'See the jobs', 'Proceed to checkout' => 'Continue to checkout', 'Your cart is currently empty.' => 'No drop-off booked yet.'];
    if (isset($map[$text])) {
        return $map[$text];
    }
    if (strpos($text, 'Just to let you know') === 0 && strpos($text, 'processed') !== false) {
        return 'Thanks for booking with us. The details are below.';
    }
    if (strpos($text, 'a reminder of what you') !== false) {
        return 'What you booked:';
    }
    return $translated;
}, 10, 3);

add_filter('woocommerce_order_button_text', fn() => 'Confirm booking');

add_filter('wc_add_to_cart_message_html', fn($message) => isset($_POST['ln_slot']) ? '' : $message);
