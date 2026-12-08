<?php

defined('ABSPATH') || exit;

final class LN_Booking_Notify
{
    public static function register(): void
    {
        add_filter('woocommerce_thankyou_order_received_text', [self::class, 'received_text'], 10, 2);
        add_action('woocommerce_before_thankyou', [self::class, 'thanks_block'], 5);
        add_action('template_redirect', [self::class, 'calendar']);
        foreach (['customer_processing_order', 'customer_on_hold_order', 'customer_completed_order'] as $id) {
            add_filter("woocommerce_email_subject_{$id}", [self::class, 'subject'], 10, 2);
        }
        add_filter('woocommerce_email_heading_customer_processing_order', [self::class, 'heading'], 10, 2);
        add_filter('woocommerce_email_heading_customer_on_hold_order', [self::class, 'heading'], 10, 2);
        add_action('woocommerce_email_before_order_table', [self::class, 'email_block'], 5, 4);
        foreach (['new_order', 'cancelled_order', 'failed_order'] as $id) {
            add_filter("woocommerce_email_recipient_{$id}", [self::class, 'shop_recipient']);
        }
    }

    private static function business(): array
    {
        return function_exists('ln_business') ? ln_business() : ['street' => '', 'city' => '', 'region' => '', 'postcode' => '', 'phone' => '', 'email' => get_option('admin_email')];
    }

    public static function bookings(WC_Order $order): array
    {
        $out = [];
        $cancelled = array_map('intval', array_column(array_filter(LN_Booking_Store::for_order($order->get_id()), fn($row) => $row->status !== 'confirmed'), 'item_id'));
        foreach ($order->get_items() as $item_id => $item) {
            if (in_array((int) $item_id, $cancelled, true)) {
                continue;
            }
            $key = $item->get_meta('_ln_slot');
            $slot = $key ? LN_Booking_Schedule::parse($key) : null;
            if ($slot) {
                $out[] = ['item' => (int) $item_id, 'slot' => $slot, 'label' => LN_Booking_Schedule::label($slot), 'job' => $item->get_name(), 'bike' => (string) $item->get_meta('Bike')];
            }
        }
        usort($out, fn($a, $b) => $a['slot'] <=> $b['slot']);
        return $out;
    }

    private static function labels(array $bookings): string
    {
        return implode(' and ', array_unique(array_column($bookings, 'label')));
    }

    private static function calendar_url(WC_Order $order): string
    {
        return add_query_arg(['ln_ics' => $order->get_id(), 'key' => $order->get_order_key()], home_url('/'));
    }

    public static function received_text($text, $order)
    {
        if (!$order instanceof WC_Order || !self::bookings($order)) {
            return $text;
        }
        return 'Booking confirmed. A copy is on its way to ' . esc_html($order->get_billing_email()) . '.';
    }

    public static function thanks_block($order_id): void
    {
        $order = wc_get_order($order_id);
        $bookings = $order ? self::bookings($order) : [];
        if (!$bookings) {
            return;
        }
        $b = self::business();
        $days = array_unique(array_map(fn($booking) => wp_date('l j F', $booking['slot']->getTimestamp(), LN_Booking_Schedule::timezone()), $bookings));
        echo '<section class="ln-thanks"><h2>See you ' . esc_html(count($bookings) === 1 ? self::labels($bookings) : implode(' and ', $days)) . '</h2><ul class="ln-thanks__list">';
        foreach ($bookings as $booking) {
            echo '<li><strong>' . esc_html($booking['label']) . '</strong>, ' . esc_html($booking['job']) . ($booking['bike'] ? ', ' . esc_html($booking['bike']) : '') . '</li>';
        }
        echo '</ul><p>Bring the bike to ' . esc_html($b['street'] . ', ' . $b['city']) . '. You pay at the counter when you collect it. Need another time? Move or cancel online up to ' . esc_html(LN_Booking_Manage::cutoff_text()) . ' before.</p>';
        echo '<p class="ln-thanks__cal"><a href="' . esc_url(self::calendar_url($order)) . '">Add to my calendar</a> <a href="' . esc_url(LN_Booking_Manage::url($order)) . '">Move or cancel</a></p></section>';
    }

    public static function calendar(): void
    {
        if (empty($_GET['ln_ics']) || empty($_GET['key'])) {
            return;
        }
        $order = wc_get_order(absint($_GET['ln_ics']));
        if (!$order || !hash_equals($order->get_order_key(), sanitize_text_field(wp_unslash($_GET['key'])))) {
            status_header(404);
            exit;
        }
        $b = self::business();
        $location = trim($b['street'] . ', ' . $b['city'] . ', ' . $b['region'] . ' ' . $b['postcode'], ', ');
        $escape = fn($s) => addcslashes((string) $s, ",;\\");
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Loosenut Bike Clinic//Bookings//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];
        foreach (self::bookings($order) as $i => $booking) {
            $start = $booking['slot']->setTimezone(new DateTimeZone('UTC'));
            $end = $start->modify('+' . LN_Booking_Schedule::SLOT_MINUTES . ' minutes');
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:ln-' . $order->get_id() . '-' . $booking['item'] . '@' . wp_parse_url(home_url(), PHP_URL_HOST);
            $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $lines[] = 'DTSTART:' . $start->format('Ymd\THis\Z');
            $lines[] = 'DTEND:' . $end->format('Ymd\THis\Z');
            $lines[] = 'SUMMARY:' . $escape('Bike drop-off at Loosenut: ' . $booking['job']);
            $lines[] = 'LOCATION:' . $escape($location);
            $lines[] = 'DESCRIPTION:' . $escape(($booking['bike'] ? $booking['bike'] . '. ' : '') . 'Order ' . $order->get_order_number() . '. Move or cancel: ' . LN_Booking_Manage::url($order));
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';
        nocache_headers();
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="loosenut-drop-off-' . $order->get_order_number() . '.ics"');
        echo implode("\r\n", $lines) . "\r\n";
        exit;
    }

    public static function subject($subject, $order)
    {
        $bookings = $order instanceof WC_Order ? self::bookings($order) : [];
        return $bookings ? 'Your drop-off is booked: ' . self::labels($bookings) : $subject;
    }

    public static function heading($heading, $order)
    {
        return ($order instanceof WC_Order && self::bookings($order)) ? 'See you at the bench' : $heading;
    }

    public static function email_block($order, $sent_to_admin, $plain_text, $email = null): void
    {
        if (!$order instanceof WC_Order || $sent_to_admin) {
            return;
        }
        $bookings = self::bookings($order);
        if (!$bookings) {
            return;
        }
        $b = self::business();
        $where = $b['street'] . ', ' . $b['city'];
        $steps = [
            'Bring the bike to ' . $where . ' at the time above. We hold the slot until 15 minutes past.',
            'Bring the key for any lock you leave on it, and the charger if it is an e-bike.',
            'You pay at the counter when you collect the bike.',
            'Plans changed? Move or cancel online up to ' . LN_Booking_Manage::cutoff_text() . ' before, or call ' . $b['phone'] . '.',
        ];
        if ($plain_text) {
            echo "YOUR DROP-OFF\n";
            foreach ($bookings as $booking) {
                echo $booking['label'] . ': ' . $booking['job'] . ($booking['bike'] ? ', ' . $booking['bike'] : '') . "\n";
            }
            echo "\n" . implode("\n", array_map(fn($s) => '- ' . $s, $steps)) . "\n\nMove or cancel: " . LN_Booking_Manage::url($order) . "\nAdd it to your calendar: " . self::calendar_url($order) . "\n\n";
            return;
        }
        echo '<div style="margin:0 0 24px;padding:18px 20px;background:#dcf23a;color:#121310">';
        echo '<p style="margin:0 0 8px;font-size:13px;letter-spacing:.06em;text-transform:uppercase">Your drop-off</p>';
        foreach ($bookings as $booking) {
            echo '<p style="margin:0 0 4px;font-size:18px"><strong>' . esc_html($booking['label']) . '</strong><br>' . esc_html($booking['job'] . ($booking['bike'] ? ', ' . $booking['bike'] : '')) . '</p>';
        }
        echo '<ul style="margin:12px 0 0;padding-left:18px">';
        foreach ($steps as $step) {
            echo '<li style="margin:0 0 4px">' . esc_html($step) . '</li>';
        }
        echo '</ul><p style="margin:14px 0 0"><a style="display:inline-block;padding:10px 16px;background:#121310;color:#dcf23a;text-decoration:none;font-weight:bold" href="' . esc_url(LN_Booking_Manage::url($order)) . '">Move or cancel</a> &nbsp; <a style="color:#121310" href="' . esc_url(self::calendar_url($order)) . '">Add it to your calendar</a></p></div>';
    }

    public static function shop_recipient($recipient): string
    {
        $email = self::business()['email'] ?? '';
        return $email ?: (string) $recipient;
    }
}
