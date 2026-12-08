<?php

defined('ABSPATH') || exit;

final class LN_Booking_Admin
{
    private const VIEWS = ['today' => 'Today', 'week' => 'Next 7 days', 'all' => 'All upcoming'];

    public static function register(): void
    {
        add_action('admin_menu', function () {
            add_submenu_page('woocommerce', 'Bookings', 'Bookings', 'edit_shop_orders', 'ln-bookings', [self::class, 'page']);
        }, 60);
        add_action('admin_head', [self::class, 'styles']);
    }

    public static function styles(): void
    {
        if (($_GET['page'] ?? '') !== 'ln-bookings') {
            return;
        }
        echo '<style>.ln-adm-day th{background:#f0f0f1;font-size:14px}.ln-adm-day .ln-adm-count{font-weight:400;color:#50575e;margin-left:.5em}.ln-adm-status{display:inline-block;padding:1px 8px;border-radius:2px;background:#e5f5e8;color:#1d6b34}.ln-adm-status.is-cancelled{background:#fbeaea;color:#8a1f11}.ln-adm-full{color:#8a1f11;font-weight:600}</style>';
    }

    private static function payment(object $row, ?WC_Order $order): string
    {
        if (!$order) {
            return '';
        }
        if ($row->status === 'cancelled') {
            return 'Nothing due';
        }
        $item = $order->get_item((int) $row->item_id);
        $total = wp_strip_all_tags(wc_price($item ? (float) $item->get_total() : (float) $order->get_total()));
        if (in_array($order->get_payment_method(), ['cod', 'cheque', 'bacs'], true)) {
            return 'At the counter, ' . $total . ' due';
        }
        if ($row->payment === 'deposit') {
            return $order->is_paid() ? 'Deposit paid online, balance at pickup' : 'Deposit not paid yet';
        }
        return $order->is_paid() ? 'Paid online' : 'Not paid yet';
    }

    public static function page(): void
    {
        $view = sanitize_key($_GET['view'] ?? 'week');
        $view = isset(self::VIEWS[$view]) ? $view : 'week';
        $today = LN_Booking_Schedule::now()->setTime(0, 0);
        $until = $view === 'today' ? $today->modify('+1 day') : ($view === 'week' ? $today->modify('+7 days') : null);
        $rows = array_filter(LN_Booking_Store::upcoming(), function ($row) use ($until) {
            return !$until || new DateTimeImmutable($row->slot_start, LN_Booking_Schedule::timezone()) < $until;
        });

        echo '<div class="wrap"><h1>Bookings</h1>';
        echo '<p>Drop-off slots from today on, grouped by day. Two repair stands, so at most ' . (int) LN_Booking_Schedule::STANDS . ' bikes per half hour. To cancel or move a booking, open its order and change the status or the note.</p>';
        echo '<ul class="subsubsub">';
        $links = [];
        foreach (self::VIEWS as $key => $label) {
            $url = add_query_arg(['page' => 'ln-bookings', 'view' => $key], admin_url('admin.php'));
            $links[] = '<li><a href="' . esc_url($url) . '"' . ($key === $view ? ' class="current" aria-current="page"' : '') . '>' . esc_html($label) . '</a></li>';
        }
        echo implode(' | ', $links) . '</ul><br class="clear">';

        echo '<table class="widefat"><thead><tr><th>Time</th><th>Job</th><th>Customer</th><th>Phone</th><th>Bike</th><th>Payment</th><th>Status</th><th>Order</th></tr></thead><tbody>';
        if (!$rows) {
            echo '<tr><td colspan="8">No bookings for ' . esc_html(strtolower(self::VIEWS[$view])) . '.</td></tr>';
        }
        $per_slot = [];
        foreach ($rows as $row) {
            if ($row->status !== 'cancelled') {
                $per_slot[$row->slot_start] = ($per_slot[$row->slot_start] ?? 0) + 1;
            }
        }
        $day = '';
        foreach ($rows as $row) {
            $slot = new DateTimeImmutable($row->slot_start, LN_Booking_Schedule::timezone());
            $this_day = $slot->format('Y-m-d');
            if ($this_day !== $day) {
                $day = $this_day;
                $count = count(array_filter($rows, fn($r) => strpos($r->slot_start, $this_day) === 0 && $r->status !== 'cancelled'));
                echo '<tr class="ln-adm-day"><th colspan="8">' . esc_html(wp_date('l j F', $slot->getTimestamp())) . '<span class="ln-adm-count">' . (int) $count . ' bike' . ($count === 1 ? '' : 's') . '</span></th></tr>';
            }
            $order = wc_get_order((int) $row->order_id) ?: null;
            $product = wc_get_product((int) $row->product_id);
            $full = ($per_slot[$row->slot_start] ?? 0) >= LN_Booking_Schedule::STANDS;
            $cancelled = $row->status === 'cancelled';
            printf(
                '<tr><td>%s%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><span class="ln-adm-status%s">%s</span></td><td><a href="%s">Open #%d</a></td></tr>',
                esc_html(wp_date('g:i a', $slot->getTimestamp())),
                $full && !$cancelled ? ' <span class="ln-adm-full">(both stands)</span>' : '',
                esc_html($product ? $product->get_name() : '#' . $row->product_id),
                esc_html($order ? $order->get_formatted_billing_full_name() : ''),
                $order && $order->get_billing_phone() ? '<a href="tel:' . esc_attr($order->get_billing_phone()) . '">' . esc_html($order->get_billing_phone()) . '</a>' : '',
                esc_html($row->bike),
                esc_html(self::payment($row, $order)),
                $cancelled ? ' is-cancelled' : '',
                esc_html(ucfirst($row->status)),
                esc_url($order ? $order->get_edit_order_url() : '#'),
                (int) $row->order_id
            );
        }
        echo '</tbody></table></div>';
    }
}
