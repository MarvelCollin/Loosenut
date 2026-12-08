<?php

defined('ABSPATH') || exit;

final class LN_Booking_Admin
{
    public static function register(): void
    {
        add_action('admin_menu', function () {
            add_submenu_page('woocommerce', 'Bookings', 'Bookings', 'edit_shop_orders', 'ln-bookings', [self::class, 'page']);
        }, 60);
    }

    public static function page(): void
    {
        $rows = LN_Booking_Store::upcoming();
        echo '<div class="wrap"><h1>Bookings</h1><p>Drop-off slots from today on. Two repair stands, so at most two bikes per half hour.</p>';
        echo '<table class="widefat striped"><thead><tr><th>Drop-off</th><th>Job</th><th>Customer</th><th>Phone</th><th>Bike</th><th>Paid now</th><th>Order</th><th>Status</th></tr></thead><tbody>';
        if (!$rows) {
            echo '<tr><td colspan="8">No bookings yet.</td></tr>';
        }
        foreach ($rows as $row) {
            $order = wc_get_order((int) $row->order_id);
            $product = wc_get_product((int) $row->product_id);
            $slot = new DateTimeImmutable($row->slot_start, LN_Booking_Schedule::timezone());
            printf(
                '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s">#%d</a> %s</td><td>%s</td></tr>',
                esc_html(LN_Booking_Schedule::label($slot)),
                esc_html($product ? $product->get_name() : '#' . $row->product_id),
                esc_html($order ? $order->get_formatted_billing_full_name() : ''),
                esc_html($order ? $order->get_billing_phone() : ''),
                esc_html($row->bike),
                esc_html($row->payment === 'deposit' ? 'Deposit' : 'Full'),
                esc_url($order ? $order->get_edit_order_url() : '#'),
                (int) $row->order_id,
                esc_html($order ? '(' . wc_get_order_status_name($order->get_status()) . ', ' . $order->get_payment_method_title() . ')' : ''),
                esc_html(ucfirst($row->status))
            );
        }
        echo '</tbody></table></div>';
    }
}
