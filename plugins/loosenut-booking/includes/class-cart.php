<?php

defined('ABSPATH') || exit;

final class LN_Booking_Cart
{
    public static function register(): void
    {
        add_filter('woocommerce_add_to_cart_validation', [self::class, 'validate'], 10, 3);
        add_filter('woocommerce_add_cart_item_data', [self::class, 'item_data'], 10, 2);
        add_filter('woocommerce_add_to_cart_redirect', [self::class, 'redirect']);
        add_action('woocommerce_before_calculate_totals', [self::class, 'prices'], 20);
        add_filter('woocommerce_get_item_data', [self::class, 'display'], 10, 2);
        add_action('woocommerce_after_checkout_validation', [self::class, 'recheck'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [self::class, 'line_item'], 10, 3);
        add_action('woocommerce_checkout_order_processed', [self::class, 'record_order'], 10, 3);
        add_action('woocommerce_store_api_checkout_order_processed', [self::class, 'record_order']);
        foreach (['cancelled', 'refunded', 'failed'] as $status) {
            add_action("woocommerce_order_status_{$status}", fn($order_id) => LN_Booking_Store::set_status_for_order((int) $order_id, 'cancelled'));
        }
        foreach (['processing', 'on-hold', 'completed'] as $status) {
            add_action("woocommerce_order_status_{$status}", fn($order_id) => LN_Booking_Store::set_status_for_order((int) $order_id, 'confirmed'));
        }
        add_filter('woocommerce_order_item_display_meta_key', [self::class, 'meta_label']);
    }

    private static function is_service(int $product_id): bool
    {
        $product = wc_get_product($product_id);
        return $product && $product->get_meta('_ln_service') === 'yes';
    }

    private static function requested_slot(): ?DateTimeImmutable
    {
        $value = isset($_POST['ln_slot']) ? sanitize_text_field(wp_unslash($_POST['ln_slot'])) : '';
        return $value ? LN_Booking_Schedule::parse($value) : null;
    }

    private static function in_cart(string $key): int
    {
        $count = 0;
        foreach (WC()->cart ? WC()->cart->get_cart() : [] as $item) {
            if (($item['ln_slot'] ?? '') === $key) {
                $count++;
            }
        }
        return $count;
    }

    public static function validate(bool $passed, int $product_id, int $quantity): bool
    {
        if (!self::is_service($product_id)) {
            return $passed;
        }
        $slot = self::requested_slot();
        if (!$slot || !LN_Booking_Schedule::is_offered($slot)) {
            wc_add_notice('Please choose a drop-off time from the list.', 'error');
            return false;
        }
        if (LN_Booking_Store::free_stands($slot) - self::in_cart(LN_Booking_Schedule::key($slot)) < 1) {
            wc_add_notice('Sorry, both repair stands were just taken for ' . LN_Booking_Schedule::label($slot) . '. Please pick another time.', 'error');
            return false;
        }
        $bike = isset($_POST['ln_bike']) ? trim(sanitize_text_field(wp_unslash($_POST['ln_bike']))) : '';
        if ($bike === '') {
            wc_add_notice('Please tell us which bike you are bringing.', 'error');
            return false;
        }
        return $passed;
    }

    public static function item_data(array $data, int $product_id): array
    {
        if (!self::is_service($product_id)) {
            return $data;
        }
        $slot = self::requested_slot();
        $pay = (isset($_POST['ln_pay']) && $_POST['ln_pay'] === 'full') ? 'full' : 'deposit';
        $product = wc_get_product($product_id);
        $deposit = LN_Booking_Form::deposit($product);
        if ($deposit <= 0 || $deposit >= (float) $product->get_price()) {
            $pay = 'full';
        }
        $data['ln_slot'] = LN_Booking_Schedule::key($slot);
        $data['ln_pay'] = $pay;
        $data['ln_bike'] = mb_substr(trim(sanitize_text_field(wp_unslash($_POST['ln_bike'] ?? ''))), 0, 120);
        $data['ln_notes'] = mb_substr(trim(sanitize_textarea_field(wp_unslash($_POST['ln_notes'] ?? ''))), 0, 600);
        $data['ln_unique'] = wp_generate_uuid4();
        return $data;
    }

    public static function redirect(string $url): string
    {
        return isset($_POST['ln_slot']) ? wc_get_checkout_url() : $url;
    }

    public static function prices(WC_Cart $cart): void
    {
        foreach ($cart->get_cart() as $item) {
            if (($item['ln_pay'] ?? '') === 'deposit') {
                $deposit = LN_Booking_Form::deposit(wc_get_product($item['product_id']));
                $item['data']->set_price($deposit);
            }
        }
    }

    private static function balance(array $item): float
    {
        $full = (float) wc_get_product($item['product_id'])->get_regular_price();
        return ($item['ln_pay'] ?? '') === 'deposit' ? max(0, $full - LN_Booking_Form::deposit(wc_get_product($item['product_id']))) : 0.0;
    }

    private static function payment_text(array $item): string
    {
        if (($item['ln_pay'] ?? '') !== 'deposit') {
            return 'Full price';
        }
        return 'Deposit, ' . wp_strip_all_tags(wc_price(self::balance($item))) . ' due at pickup';
    }

    public static function display(array $rows, array $item): array
    {
        if (empty($item['ln_slot'])) {
            return $rows;
        }
        $slot = LN_Booking_Schedule::parse($item['ln_slot']);
        $rows[] = ['key' => 'Drop-off', 'value' => $slot ? LN_Booking_Schedule::label($slot) : $item['ln_slot']];
        $rows[] = ['key' => 'Bike', 'value' => $item['ln_bike']];
        $rows[] = ['key' => 'Payment', 'value' => self::payment_text($item)];
        if (!empty($item['ln_notes'])) {
            $rows[] = ['key' => 'Notes', 'value' => $item['ln_notes']];
        }
        return $rows;
    }

    public static function recheck(array $data, WP_Error $errors): void
    {
        $wanted = [];
        foreach (WC()->cart->get_cart() as $item) {
            if (!empty($item['ln_slot'])) {
                $wanted[$item['ln_slot']] = ($wanted[$item['ln_slot']] ?? 0) + 1;
            }
        }
        foreach ($wanted as $key => $count) {
            $slot = LN_Booking_Schedule::parse($key);
            if (!$slot || !LN_Booking_Schedule::is_offered($slot) || LN_Booking_Store::free_stands($slot) < $count) {
                $errors->add('ln_slot', 'The drop-off time ' . ($slot ? LN_Booking_Schedule::label($slot) : $key) . ' is no longer free. Remove it from your basket and pick another time.');
            }
        }
    }

    public static function line_item(WC_Order_Item_Product $item, string $cart_key, array $values): void
    {
        if (empty($values['ln_slot'])) {
            return;
        }
        $slot = LN_Booking_Schedule::parse($values['ln_slot']);
        $item->add_meta_data('_ln_slot', $values['ln_slot'], true);
        $item->add_meta_data('_ln_pay', $values['ln_pay'], true);
        $item->add_meta_data('Drop-off', $slot ? LN_Booking_Schedule::label($slot) : $values['ln_slot'], true);
        $item->add_meta_data('Bike', $values['ln_bike'], true);
        $item->add_meta_data('Payment', self::payment_text($values), true);
        if (!empty($values['ln_notes'])) {
            $item->add_meta_data('Notes', $values['ln_notes'], true);
        }
    }

    public static function record_order($order_id, $posted = null, $order = null): void
    {
        $order = $order instanceof WC_Order ? $order : wc_get_order($order_id instanceof WC_Order ? $order_id->get_id() : $order_id);
        if (!$order) {
            return;
        }
        $recorded = false;
        foreach ($order->get_items() as $item_id => $item) {
            $key = $item->get_meta('_ln_slot');
            $slot = $key ? LN_Booking_Schedule::parse($key) : null;
            if ($slot) {
                LN_Booking_Store::record($order->get_id(), (int) $item_id, $item->get_product_id(), $slot, (string) $item->get_meta('Bike'), (string) $item->get_meta('_ln_pay'));
                $recorded = true;
            }
        }
        if ($recorded) {
            do_action('cache_enabler_clear_site_cache');
        }
    }

    public static function meta_label(string $key): string
    {
        return $key;
    }
}
