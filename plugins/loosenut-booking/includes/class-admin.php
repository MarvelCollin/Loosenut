<?php

defined('ABSPATH') || exit;

final class LN_Booking_Admin
{
    private const VIEWS = ['today' => 'Today', 'week' => 'Next 7 days', 'all' => 'All upcoming'];

    public static function register(): void
    {
        add_action('admin_menu', function () {
            add_submenu_page('woocommerce', 'Bookings', 'Bookings', 'edit_shop_orders', 'ln-bookings', [self::class, 'page']);
            add_submenu_page('woocommerce', 'Booking settings', 'Booking settings', 'manage_woocommerce', 'ln-booking-settings', [self::class, 'settings']);
        }, 60);
        add_action('admin_head', [self::class, 'styles']);
        add_action('admin_post_ln_booking_settings', [self::class, 'save']);
    }

    public static function styles(): void
    {
        $page = $_GET['page'] ?? '';
        if ($page === 'ln-booking-settings') {
            echo '<style>.ln-adm-week td,.ln-adm-week th{padding:6px 10px 6px 0;vertical-align:middle}.ln-adm-week input[type=time]{width:8.5em}.ln-adm-week tr:has(input[type=checkbox]:not(:checked)) input[type=time]{opacity:.45}.ln-adm-week thead th{font-weight:600}@media (max-width:782px){.ln-adm-week thead{display:none}.ln-adm-week tr{display:grid;grid-template-columns:1fr 1fr;gap:8px 12px;margin-bottom:18px}.ln-adm-week th[scope=row],.ln-adm-week td:first-of-type{grid-column:1/-1;padding:0}.ln-adm-week td{display:block;padding:0}.ln-adm-week td[data-label]::before{content:attr(data-label);display:block;margin-bottom:2px;font-size:13px;color:#50575e}.ln-adm-week input[type=time]{width:100%}}</style>';
            return;
        }
        if ($page !== 'ln-bookings') {
            return;
        }
        echo '<style>.ln-adm-day th{background:#f0f0f1;font-size:14px}.ln-adm-day .ln-adm-count{font-weight:400;color:#50575e;margin-left:.5em}.ln-adm-status{display:inline-block;padding:1px 8px;border-radius:2px;background:#e5f5e8;color:#1d6b34}.ln-adm-status.is-cancelled{background:#fbeaea;color:#8a1f11}.ln-adm-full{color:#8a1f11;font-weight:600}</style>';
    }

    private static function payment(object $row, ?WC_Order $order): string
    {
        if (!$order) {
            return '';
        }
        if ($row->status !== 'confirmed') {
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
        echo '<p>Drop-off slots from today on, grouped by day. ' . (int) LN_Booking_Schedule::stands() . ' repair stands, so at most ' . (int) LN_Booking_Schedule::stands() . ' bikes per half hour. Change stands and closed days under Booking settings. Customers move or cancel their own drop-offs from the link in their email until ' . esc_html(LN_Booking_Manage::cutoff_text()) . ' before; each change adds an order note and emails the shop. To cancel one yourself, set its order to Cancelled.</p>';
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
            if ($row->status === 'confirmed') {
                $per_slot[$row->slot_start] = ($per_slot[$row->slot_start] ?? 0) + 1;
            }
        }
        $day = '';
        foreach ($rows as $row) {
            $slot = new DateTimeImmutable($row->slot_start, LN_Booking_Schedule::timezone());
            $this_day = $slot->format('Y-m-d');
            if ($this_day !== $day) {
                $day = $this_day;
                $count = count(array_filter($rows, fn($r) => strpos($r->slot_start, $this_day) === 0 && $r->status === 'confirmed'));
                echo '<tr class="ln-adm-day"><th colspan="8">' . esc_html(wp_date('l j F', $slot->getTimestamp())) . '<span class="ln-adm-count">' . (int) $count . ' bike' . ($count === 1 ? '' : 's') . '</span></th></tr>';
            }
            $order = wc_get_order((int) $row->order_id) ?: null;
            $product = wc_get_product((int) $row->product_id);
            $full = ($per_slot[$row->slot_start] ?? 0) >= LN_Booking_Schedule::stands();
            $cancelled = $row->status !== 'confirmed';
            printf(
                '<tr><td>%s%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td><span class="ln-adm-status%s">%s</span></td><td><a href="%s">Open #%d</a></td></tr>',
                esc_html(wp_date('g:i a', $slot->getTimestamp())),
                $full && !$cancelled ? ' <span class="ln-adm-full">(full)</span>' : '',
                esc_html($product ? $product->get_name() : '#' . $row->product_id),
                esc_html($order ? $order->get_formatted_billing_full_name() : ''),
                $order && $order->get_billing_phone() ? '<a href="tel:' . esc_attr($order->get_billing_phone()) . '">' . esc_html($order->get_billing_phone()) . '</a>' : '',
                esc_html($row->bike),
                esc_html(self::payment($row, $order)),
                $cancelled ? ' is-cancelled' : '',
                esc_html($row->status === 'withdrawn' ? 'Cancelled by customer' : ucfirst($row->status)),
                esc_url($order ? $order->get_edit_order_url() : '#'),
                (int) $row->order_id
            );
        }
        echo '</tbody></table></div>';
    }

    public static function settings(): void
    {
        $dates = implode("
", LN_Booking_Schedule::closed_dates());
        echo '<div class="wrap"><h1>Booking settings</h1>';
        $problems = get_transient('ln_booking_settings_problems_' . get_current_user_id());
        if ($problems) {
            delete_transient('ln_booking_settings_problems_' . get_current_user_id());
            echo '<div class="notice notice-error"><p>' . esc_html(implode(' ', $problems)) . '</p></div>';
        } elseif (isset($_GET['saved'])) {
            echo '<div class="notice notice-success"><p>Saved. The booking forms, the footer, the service pages and the Google opening hours all show the change straight away.</p></div>';
        }
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('ln_booking_settings');
        echo '<input type="hidden" name="action" value="ln_booking_settings"><table class="form-table" role="presentation">';
        echo '<tr><th scope="row"><label for="ln-stands">Repair stands</label></th><td><input id="ln-stands" name="stands" type="number" min="1" max="6" value="' . (int) LN_Booking_Schedule::stands() . '" class="small-text"><p class="description">How many bikes can be dropped off in the same half hour.</p></td></tr>';
        echo '<tr><th scope="row">Opening hours</th><td><table class="ln-adm-week"><thead><tr><th scope="col">Day</th><th scope="col">Open</th><th scope="col">Shop opens</th><th scope="col">Shop closes</th><th scope="col">First drop-off</th><th scope="col">Last drop-off</th></tr></thead><tbody>';
        $week = LN_Booking_Schedule::week();
        foreach (LN_Booking_Schedule::DAY_NAMES as $day => $name) {
            $row = $week[$day] ?: (LN_Booking_Schedule::DEFAULT_WEEK[$day] ?: ['09:00', '17:00', '09:00', '11:00']);
            printf('<tr><th scope="row">%s</th><td><label><input type="checkbox" name="week[%d][open]" value="1"%s> Open</label></td>', esc_html($name), $day, checked((bool) $week[$day], true, false));
            foreach (['opens', 'closes', 'from', 'to'] as $i => $field) {
                $label = ['Shop opens', 'Shop closes', 'First drop-off', 'Last drop-off'][$i];
                printf('<td data-label="%s"><input type="time" step="1800" name="week[%d][%s]" value="%s" aria-label="%s, %s"></td>', esc_attr($label), $day, $field, esc_attr($row[$i]), esc_attr($name), esc_attr(strtolower($label)));
            }
            echo '</tr>';
        }
        echo '</tbody></table><p class="description">Drop-off slots run every half hour from the first to the last drop-off time, inside shop hours. Customers can book from two hours ahead.</p></td></tr>';
        echo '<tr><th scope="row"><label for="ln-cutoff">Online changes</label></th><td><input id="ln-cutoff" name="cutoff" type="number" min="1" max="168" value="' . (int) LN_Booking_Manage::cutoff_hours() . '" class="small-text"> hours before drop-off<p class="description">Customers can move or cancel a drop-off from the link in their email until this many hours before it. After that they are asked to call.</p></td></tr>';
        echo '<tr><th scope="row"><label for="ln-closed">Closed days</label></th><td><textarea id="ln-closed" name="closed" rows="8" class="regular-text code">' . esc_textarea($dates) . '</textarea><p class="description">One date per line, as YYYY-MM-DD. No drop-off slots are offered on these days.</p></td></tr>';
        echo '</table>';
        submit_button('Save settings');
        echo '</form></div>';
    }

    private static function sync_rank_math(): void
    {
        $titles = get_option('rank-math-options-titles');
        if (!is_array($titles)) {
            return;
        }
        $titles['opening_hours'] = [];
        foreach (LN_Booking_Schedule::week() as $day => $row) {
            if ($row) {
                $titles['opening_hours'][] = ['day' => LN_Booking_Schedule::DAY_NAMES[$day], 'time' => $row[0] . '-' . $row[1]];
            }
        }
        update_option('rank-math-options-titles', $titles);
    }

    public static function save(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('You cannot change booking settings.', 403);
        }
        check_admin_referer('ln_booking_settings');
        $stands = max(1, min(6, absint($_POST['stands'] ?? LN_Booking_Schedule::DEFAULT_STANDS)));
        $dates = [];
        foreach (preg_split('/\s+/', sanitize_textarea_field(wp_unslash($_POST['closed'] ?? ''))) as $line) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $line, LN_Booking_Schedule::timezone());
            if ($date && $date->format('Y-m-d') === $line) {
                $dates[] = $line;
            }
        }
        $dates = array_values(array_unique($dates));
        sort($dates);
        $week = LN_Booking_Schedule::week();
        $problems = [];
        foreach (LN_Booking_Schedule::DAY_NAMES as $day => $name) {
            $posted = (array) wp_unslash($_POST['week'][$day] ?? []);
            if (empty($posted['open'])) {
                $week[$day] = null;
                continue;
            }
            $row = array_map(fn($field) => sanitize_text_field((string) ($posted[$field] ?? '')), ['opens', 'closes', 'from', 'to']);
            if (LN_Booking_Schedule::valid_day($row)) {
                $week[$day] = $row;
            } else {
                $problems[] = $name . ' was not changed: the shop must open before it closes, and drop-offs must start and end inside shop hours.';
            }
        }
        update_option('ln_booking_week', $week);
        self::sync_rank_math();
        if ($problems) {
            set_transient('ln_booking_settings_problems_' . get_current_user_id(), $problems, 120);
        }
        update_option('ln_booking_stands', $stands);
        update_option('ln_booking_change_hours', max(1, min(168, absint($_POST['cutoff'] ?? LN_Booking_Manage::DEFAULT_CUTOFF_HOURS))));
        update_option('ln_booking_closed_dates', $dates);
        LN_Booking_Form::refresh_site();
        wp_safe_redirect(add_query_arg(['page' => 'ln-booking-settings', 'saved' => 1], admin_url('admin.php')));
        exit;
    }
}
