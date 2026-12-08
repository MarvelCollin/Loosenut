<?php

defined('ABSPATH') || exit;

final class LN_Booking_Manage
{
    public const DEFAULT_CUTOFF_HOURS = 24;
    private const OFFLINE = ['cod', 'cheque', 'bacs'];
    private const MESSAGES = [
        'moved'     => ['ok', 'Done. Your drop-off has moved, and a new confirmation is on its way to your inbox.'],
        'cancelled' => ['ok', 'Done. The drop-off is cancelled and the stand is free for someone else. A confirmation is on its way to your inbox.'],
        'full'      => ['error', 'Someone took that time a moment ago. Pick another one below.'],
        'slot'      => ['error', 'Pick a new drop-off time from the list.'],
        'late'      => ['error', 'This drop-off is too close to change online. Call the shop and we will sort it out.'],
        'expired'   => ['error', 'This page was open too long. Try again.'],
    ];

    public static function register(): void
    {
        add_shortcode('ln_manage_booking', [self::class, 'render']);
        add_shortcode('ln_change_cutoff', fn() => esc_html(self::cutoff_text()));
        add_action('admin_post_nopriv_ln_manage_booking', [self::class, 'handle']);
        add_action('admin_post_ln_manage_booking', [self::class, 'handle']);
    }

    public static function cutoff_hours(): int
    {
        return max(1, min(168, (int) get_option('ln_booking_change_hours', self::DEFAULT_CUTOFF_HOURS)));
    }

    public static function cutoff_text(): string
    {
        $hours = self::cutoff_hours();
        return $hours . ' hour' . ($hours === 1 ? '' : 's');
    }

    public static function url(WC_Order $order, array $extra = []): string
    {
        return add_query_arg(array_merge(['order' => $order->get_id(), 'key' => $order->get_order_key()], $extra), home_url('/manage-booking/'));
    }

    private static function order_from(array $source): ?WC_Order
    {
        $order = empty($source['order']) ? null : wc_get_order(absint($source['order']));
        $key = sanitize_text_field(wp_unslash((string) ($source['key'] ?? '')));
        if (!$order instanceof WC_Order || $key === '' || !hash_equals($order->get_order_key(), $key)) {
            return null;
        }
        return $order;
    }

    private static function slot_of(object $row): DateTimeImmutable
    {
        return new DateTimeImmutable($row->slot_start, LN_Booking_Schedule::timezone());
    }

    public static function changeable(object $row): bool
    {
        $limit = LN_Booking_Schedule::now()->modify('+' . self::cutoff_hours() . ' hours');
        return $row->status === 'confirmed' && self::slot_of($row) > $limit;
    }

    private static function phone(): string
    {
        return function_exists('ln_business') ? ln_business()['phone'] : '';
    }

    private static function item_name(WC_Order $order, object $row): string
    {
        $item = $order->get_item((int) $row->item_id);
        return $item ? $item->get_name() : 'Drop-off';
    }

    public static function render(): string
    {
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        wp_enqueue_style('ln-booking');
        wp_enqueue_script('ln-booking');
        $order = self::order_from($_GET);
        if (!$order) {
            return '<div class="ln-manage"><div class="ln-manage__note is-error" role="alert"><p>This link does not open a booking. Use the "Move or cancel" link in your confirmation email, or call ' . esc_html(self::phone()) . '.</p></div><p><a class="ln-manage__link" href="' . esc_url(home_url('/book/')) . '">Book a drop-off</a></p></div>';
        }
        $rows = LN_Booking_Store::for_order($order->get_id());
        $done = sanitize_key($_GET['done'] ?? '');
        $out = '<div class="ln-manage">';
        if (isset(self::MESSAGES[$done])) {
            [$kind, $text] = self::MESSAGES[$done];
            $out .= '<div class="ln-manage__note is-' . esc_attr($kind) . '" role="' . ($kind === 'ok' ? 'status' : 'alert') . '" tabindex="-1" data-ln-focus><p>' . esc_html($text) . ($done === 'late' ? ' ' . esc_html(self::phone()) . '.' : '') . '</p></div>';
        }
        $out .= '<p class="ln-manage__intro">Booking for ' . esc_html($order->get_formatted_billing_full_name()) . ', order ' . esc_html($order->get_order_number()) . '. You can move or cancel each drop-off here up to ' . esc_html(self::cutoff_text()) . ' before it.</p>';
        if (!$rows) {
            $out .= '<p>There are no drop-offs on this order.</p>';
        }
        $days = null;
        $taken = [];
        foreach ($rows as $row) {
            $slot = self::slot_of($row);
            $bike = $row->bike !== '' ? ', ' . $row->bike : '';
            $out .= '<article class="ln-manage__item' . ($row->status !== 'confirmed' ? ' is-cancelled' : '') . '">';
            $out .= '<p class="ln-manage__when">' . esc_html(LN_Booking_Schedule::label($slot)) . '</p>';
            $out .= '<p class="ln-manage__what">' . esc_html(self::item_name($order, $row) . $bike) . '</p>';
            if ($row->status !== 'confirmed') {
                $out .= '<p class="ln-manage__state">Cancelled</p></article>';
                continue;
            }
            if ($slot < LN_Booking_Schedule::now()) {
                $out .= '<p class="ln-manage__state">This drop-off time has passed.</p></article>';
                continue;
            }
            if (!self::changeable($row)) {
                $out .= '<p class="ln-manage__state">Less than ' . esc_html(self::cutoff_text()) . ' to go, so this one can no longer be changed online. Call <a href="tel:' . esc_attr(function_exists('ln_business') ? ln_business()['phone_e164'] : '') . '">' . esc_html(self::phone()) . '</a> and we will sort it out.</p></article>';
                continue;
            }
            if ($days === null) {
                $days = LN_Booking_Schedule::open_days();
                $first = reset($days);
                $last = end($days);
                $taken = ($first && $last) ? LN_Booking_Store::taken($first[0], end($last)) : [];
            }
            $hidden = self::hidden_fields($order, $row);
            $out .= '<details class="ln-manage__panel"' . ($done === 'full' || $done === 'slot' ? ' open' : '') . '><summary>Move to another time</summary>';
            $out .= '<form class="ln-book ln-manage__move" method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-ln-booking>' . $hidden . '<input type="hidden" name="do" value="move">';
            $out .= LN_Booking_Form::slot_fields($days, $taken, LN_Booking_Schedule::key($slot));
            $out .= '<p class="ln-book__submit"><button type="submit" class="ln-book__button">Move my drop-off</button></p></form></details>';
            $out .= '<details class="ln-manage__panel"><summary>Cancel this drop-off</summary><form class="ln-manage__cancel" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">' . $hidden . '<input type="hidden" name="do" value="cancel">';
            $out .= '<p>The stand goes back to other riders. ' . (in_array($order->get_payment_method(), self::OFFLINE, true) ? 'Nothing is charged.' : 'We refund what you paid online within three working days.') . '</p>';
            $out .= '<button type="submit" class="ln-manage__danger">Yes, cancel it</button></form></details>';
            $out .= '</article>';
        }
        $live = array_filter($rows, fn($row) => $row->status === 'confirmed');
        $out .= '<p class="ln-manage__links">' . ($live ? '<a class="ln-manage__link" href="' . esc_url(add_query_arg(['ln_ics' => $order->get_id(), 'key' => $order->get_order_key()], home_url('/'))) . '">Add to my calendar</a>' : '') . '<a class="ln-manage__link" href="' . esc_url(home_url('/book/')) . '">Book another job</a></p>';
        return $out . '</div>';
    }

    private static function hidden_fields(WC_Order $order, object $row): string
    {
        return '<input type="hidden" name="action" value="ln_manage_booking">'
            . '<input type="hidden" name="order" value="' . esc_attr($order->get_id()) . '">'
            . '<input type="hidden" name="key" value="' . esc_attr($order->get_order_key()) . '">'
            . '<input type="hidden" name="booking" value="' . esc_attr($row->id) . '">'
            . wp_nonce_field('ln_manage_' . $row->id, '_lnnonce', false, false);
    }

    public static function handle(): void
    {
        $order = self::order_from($_POST);
        if (!$order) {
            wp_safe_redirect(home_url('/manage-booking/'));
            exit;
        }
        $row = LN_Booking_Store::find(absint($_POST['booking'] ?? 0));
        if (!$row || (int) $row->order_id !== $order->get_id()) {
            self::back($order, 'expired');
        }
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_lnnonce'] ?? '')), 'ln_manage_' . $row->id)) {
            self::back($order, 'expired');
        }
        if (!self::changeable($row)) {
            self::back($order, 'late');
        }
        $from = self::slot_of($row);
        $job = self::item_name($order, $row) . ($row->bike !== '' ? ' (' . $row->bike . ')' : '');
        if (($_POST['do'] ?? '') === 'cancel') {
            self::cancel($order, $row, $from, $job);
            self::back($order, 'cancelled');
        }
        $slot = LN_Booking_Schedule::parse(sanitize_text_field(wp_unslash($_POST['ln_slot'] ?? '')));
        if (!$slot || $slot == $from || !LN_Booking_Schedule::is_offered($slot)) {
            self::back($order, 'slot');
        }
        if (!LN_Booking_Store::move_if_free((int) $row->id, $slot)) {
            self::back($order, 'full');
        }
        $item = $order->get_item((int) $row->item_id);
        if ($item) {
            $item->update_meta_data('_ln_slot', LN_Booking_Schedule::key($slot));
            $item->update_meta_data('Drop-off', LN_Booking_Schedule::label($slot));
            $item->save();
        }
        $line = sprintf('Customer moved %s from %s to %s online.', $job, LN_Booking_Schedule::label($from), LN_Booking_Schedule::label($slot));
        $order->add_order_note($line);
        self::send($order, 'Your drop-off has moved to ' . LN_Booking_Schedule::label($slot), 'New drop-off time', '<p>Your drop-off for ' . esc_html($job) . ' has moved from ' . esc_html(LN_Booking_Schedule::label($from)) . ' to <strong>' . esc_html(LN_Booking_Schedule::label($slot)) . '</strong>.</p>', 'Moved: ' . $line);
        self::back($order, 'moved');
    }

    private static function back(WC_Order $order, string $done): void
    {
        wp_safe_redirect(self::url($order, ['done' => $done]));
        exit;
    }

    private static function cancel(WC_Order $order, object $row, DateTimeImmutable $from, string $job): void
    {
        if (!LN_Booking_Store::withdraw((int) $row->id)) {
            return;
        }
        $online = !in_array($order->get_payment_method(), self::OFFLINE, true) && $order->is_paid();
        $line = sprintf('Customer cancelled %s on %s online.', $job, LN_Booking_Schedule::label($from)) . ($online ? ' Refund what they paid.' : '');
        $left = array_filter(LN_Booking_Store::for_order($order->get_id()), fn($r) => $r->status === 'confirmed');
        if (!$left && !$online) {
            add_filter('woocommerce_email_enabled_cancelled_order', '__return_false');
            $order->update_status('cancelled', $line);
            remove_filter('woocommerce_email_enabled_cancelled_order', '__return_false');
        } else {
            $order->add_order_note($line);
        }
        self::send($order, 'Your drop-off on ' . LN_Booking_Schedule::label($from) . ' is cancelled', 'Drop-off cancelled', '<p>Your drop-off for ' . esc_html($job) . ' on ' . esc_html(LN_Booking_Schedule::label($from)) . ' is cancelled. ' . ($online ? 'We refund what you paid online within three working days.' : 'Nothing is charged.') . '</p><p>Need the bike looked at another day? <a href="' . esc_url(home_url('/book/')) . '">Book a new drop-off</a>.</p>', 'Cancelled: ' . $line);
    }

    private static function send(WC_Order $order, string $subject, string $heading, string $body, string $shop_line): void
    {
        $mailer = WC()->mailer();
        $left = array_filter(LN_Booking_Store::for_order($order->get_id()), fn($r) => $r->status === 'confirmed');
        if ($left) {
            $body .= '<p>Your drop-offs now:</p><ul>';
            foreach ($left as $r) {
                $body .= '<li>' . esc_html(LN_Booking_Schedule::label(self::slot_of($r)) . ', ' . self::item_name($order, $r)) . '</li>';
            }
            $body .= '</ul><p><a style="display:inline-block;padding:10px 16px;background:#121310;color:#dcf23a;text-decoration:none;font-weight:bold" href="' . esc_url(self::url($order)) . '">Move or cancel</a></p><p>Online changes close ' . esc_html(self::cutoff_text()) . ' before each drop-off.</p>';
        }
        $mailer->send($order->get_billing_email(), $subject, $mailer->wrap_message($heading, $body));
        $shop = function_exists('ln_business') ? ln_business()['email'] : get_option('admin_email');
        $shop_body = '<p>' . esc_html($shop_line) . '</p><p>' . esc_html($order->get_formatted_billing_full_name() . ', ' . $order->get_billing_phone()) . '</p><p><a href="' . esc_url($order->get_edit_order_url()) . '">Open order ' . esc_html($order->get_order_number()) . '</a> or <a href="' . esc_url(admin_url('admin.php?page=ln-bookings')) . '">see all bookings</a>.</p>';
        $mailer->send($shop, 'Booking change, order ' . $order->get_order_number() . ': ' . $heading, $mailer->wrap_message($heading, $shop_body));
    }
}
