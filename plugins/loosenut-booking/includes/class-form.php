<?php

defined('ABSPATH') || exit;

final class LN_Booking_Form
{
    public static function register(): void
    {
        add_shortcode('ln_booking', [self::class, 'render']);
        add_shortcode('ln_service_price', [self::class, 'price']);
        add_shortcode('ln_shop_hours', fn() => esc_html(LN_Booking_Schedule::shop_hours_text()));
        add_shortcode('ln_dropoff_hours', fn() => esc_html(LN_Booking_Schedule::dropoff_text()));
        add_action('woocommerce_update_product', [self::class, 'refresh_pages']);
        add_action('rank_math/vars/register_extra_replacements', function () {
            rank_math_register_var_replacement('ln_price', [
                'name'        => 'Service price',
                'description' => 'Price of the WooCommerce service with the same slug as this page',
                'variable'    => 'ln_price',
                'example'     => '$89',
            ], [self::class, 'page_price']);
        });
        add_action('wp_enqueue_scripts', function () {
            wp_register_style('ln-booking', LN_BOOKING_URL . 'assets/booking.css', [], (string) filemtime(__DIR__ . '/../assets/booking.css'));
            wp_register_script('ln-booking', LN_BOOKING_URL . 'assets/booking.js', [], (string) filemtime(__DIR__ . '/../assets/booking.js'), ['strategy' => 'defer', 'in_footer' => true]);
            if (self::page_has_form()) {
                wp_enqueue_style('ln-booking');
            }
        });
    }

    private static function page_has_form(): bool
    {
        $id = is_singular() ? get_queried_object_id() : 0;
        if (!$id) {
            return false;
        }
        $source = get_post_field('post_content', $id) . get_post_meta($id, '_elementor_data', true);
        return strpos($source, '[ln_booking') !== false || strpos($source, '[ln_manage_booking') !== false;
    }

    public static function services(): array
    {
        return wc_get_products([
            'status'   => 'publish',
            'limit'    => -1,
            'orderby'  => 'menu_order',
            'order'    => 'ASC',
            'meta_key' => '_ln_service',
            'meta_value' => 'yes',
        ]);
    }

    public static function product_for(string $slug): ?WC_Product
    {
        $post = get_page_by_path($slug, OBJECT, 'product');
        $product = $post ? wc_get_product($post->ID) : null;
        return ($product && $product->get_meta('_ln_service') === 'yes') ? $product : null;
    }

    public static function deposit(WC_Product $product): float
    {
        return (float) $product->get_meta('_ln_deposit');
    }

    public static function online_payment(): bool
    {
        if (!WC()->payment_gateways()) {
            return false;
        }
        $offline = ['cod', 'cheque', 'bacs'];
        foreach (WC()->payment_gateways()->get_available_payment_gateways() as $id => $gateway) {
            if (!in_array($id, $offline, true)) {
                return true;
            }
        }
        return false;
    }

    private static function remembered(): array
    {
        if (!WC()->session) {
            return [];
        }
        $form = WC()->session->get('ln_form');
        if ($form) {
            WC()->session->set('ln_form', null);
        }
        return is_array($form) ? $form : [];
    }

    public static function price(array $atts): string
    {
        $product = self::product_for((string) ($atts['service'] ?? ''));
        return $product ? esc_html(self::amount($product)) : '';
    }

    public static function amount(WC_Product $product): string
    {
        $price = (float) $product->get_price();
        $decimals = floor($price) === $price ? 0 : wc_get_price_decimals();
        return html_entity_decode(wp_strip_all_tags(wc_price($price, ['decimals' => $decimals])), ENT_QUOTES, 'UTF-8');
    }

    public static function page_price(): string
    {
        $post = get_post();
        $product = $post ? self::product_for($post->post_name) : null;
        return $product ? self::amount($product) : '';
    }

    public static function refresh_pages(int $product_id): void
    {
        if (get_post_meta($product_id, '_ln_service', true) === 'yes') {
            self::refresh_site();
        }
    }

    public static function refresh_site(): void
    {
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
        do_action('cache_enabler_clear_site_cache');
    }

    public static function slot_fields(array $days, array $taken, string $current = ''): string
    {
        $selected = $current && isset($days[substr($current, 0, 10)]) ? substr($current, 0, 10) : (string) array_key_first($days);
        ob_start();
        ?>
            <fieldset class="ln-book__group ln-book__days">
                <legend>Drop-off day</legend>
                <div class="ln-book__daylist" role="presentation">
                    <?php foreach (array_keys($days) as $date) :
                        $stamp = strtotime($date . ' 12:00'); ?>
                        <label class="ln-book__day">
                            <input type="radio" name="ln_day" value="<?php echo esc_attr($date); ?>" <?php checked($date, $selected); ?>>
                            <span class="ln-book__dow"><?php echo esc_html(wp_date('D', $stamp)); ?></span>
                            <span class="ln-book__date"><?php echo esc_html(wp_date('j M', $stamp)); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="ln-book__group ln-book__times">
                <legend>Drop-off time</legend>
                <p class="ln-book__hint ln-book__hint--lead"><?php echo LN_Booking_Schedule::stands() === 1 ? 'One repair stand, so one bike per half hour.' : esc_html(LN_Booking_Schedule::stands() . ' repair stands, so ' . LN_Booking_Schedule::stands() . ' bikes per half hour.'); ?></p>
                <p class="ln-book__error" data-ln-error="slot" role="alert" hidden></p>
                <?php foreach ($days as $date => $slots) : ?>
                    <div class="ln-book__slots<?php echo $date === $selected ? ' is-selected' : ''; ?>" data-day="<?php echo esc_attr($date); ?>">
                        <p class="ln-book__slots-day"><?php echo esc_html(wp_date('l j F', strtotime($date . ' 12:00'))); ?></p>
                        <?php foreach ($slots as $slot) :
                            $key = LN_Booking_Schedule::key($slot);
                            $free = LN_Booking_Schedule::stands() - ($taken[$key] ?? 0);
                            $mine = $key === $current; ?>
                            <label class="ln-book__slot<?php echo $mine ? ' is-mine' : ($free < 1 ? ' is-full' : ''); ?>">
                                <input type="radio" name="ln_slot" value="<?php echo esc_attr($key); ?>" <?php disabled($free < 1 || $mine); ?>>
                                <span class="ln-book__time"><?php echo esc_html(wp_date('g:i a', $slot->getTimestamp())); ?></span>
                                <span class="ln-book__left"><?php echo $mine ? 'Your time' : ($free < 1 ? 'Full' : ($free === 1 ? '1 stand left' : 'Open')); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </fieldset>
        <?php
        return (string) ob_get_clean();
    }

    public static function render(array $atts = []): string
    {
        $atts = shortcode_atts(['service' => '', 'title' => 'Choose a drop-off time'], $atts, 'ln_booking');
        $chosen = $atts['service'] ? self::product_for($atts['service']) : null;
        $services = $chosen ? [$chosen] : self::services();
        if (!$services) {
            return '';
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        wp_enqueue_style('ln-booking');
        wp_enqueue_script('ln-booking');
        $online = self::online_payment();
        $old = self::remembered();
        $notices = function_exists('wc_print_notices') ? wc_print_notices(true) : '';
        $back = (string) get_permalink();
        if ($chosen) {
            $back .= '#book';
        }

        $days = LN_Booking_Schedule::open_days();
        $first = reset($days);
        $last = end($days);
        $taken = ($first && $last) ? LN_Booking_Store::taken($first[0], end($last)) : [];
        $uid = 'ln' . substr(md5($atts['service'] . wp_rand()), 0, 6);

        ob_start();
        ?>
        <form class="ln-book" method="post" action="<?php echo esc_url(wc_get_cart_url()); ?>" data-ln-booking>
            <input type="hidden" name="ln_back" value="<?php echo esc_url($back); ?>">
            <?php if ($notices) : ?>
                <div class="ln-book__notices" role="alert"><?php echo wp_kses_post($notices); ?></div>
            <?php endif; ?>
            <?php if ($chosen) : ?>
                <input type="hidden" name="add-to-cart" value="<?php echo esc_attr($chosen->get_id()); ?>">
            <?php else : ?>
                <fieldset class="ln-book__group ln-book__jobs">
                    <legend>Which job?</legend>
                    <?php foreach ($services as $i => $service) : ?>
                        <label class="ln-book__job">
                            <input type="radio" name="add-to-cart" value="<?php echo esc_attr($service->get_id()); ?>" required <?php checked(isset($old['product']) ? (int) $old['product'] === $service->get_id() : $i === 0); ?>
                                data-price="<?php echo esc_attr($service->get_price()); ?>" data-deposit="<?php echo esc_attr(self::deposit($service)); ?>">
                            <span class="ln-book__job-name"><?php echo esc_html($service->get_name()); ?></span>
                            <span class="ln-book__job-price"><?php echo wp_kses_post(wc_price($service->get_price())); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>

            <?php echo self::slot_fields($days, $taken); ?>

            <?php $deposit = $chosen ? self::deposit($chosen) : self::deposit($services[0]); ?>
            <?php if (!$online || ($chosen && $deposit <= 0)) : ?>
                <input type="hidden" name="ln_pay" value="full">
                <p class="ln-book__group ln-book__paynote">
                    <?php if (!$online) : ?>
                        Nothing to pay now. You pay <?php echo $chosen ? wp_kses_post(wc_price($chosen->get_price())) : 'the job price'; ?> at the counter when you collect the bike.
                    <?php else : ?>
                        You pay <?php echo wp_kses_post(wc_price($chosen->get_price())); ?> online at checkout.
                    <?php endif; ?>
                </p>
            <?php else : ?>
            <fieldset class="ln-book__group ln-book__pay">
                <legend>How much to pay now</legend>
                <label class="ln-book__option" data-ln-deposit-option<?php echo $deposit <= 0 ? ' hidden' : ''; ?>>
                    <input type="radio" name="ln_pay" value="deposit" <?php checked($deposit > 0); ?>>
                    <span>Deposit of <strong data-ln-deposit><?php echo wp_kses_post(wc_price($deposit)); ?></strong>, the rest when you collect</span>
                </label>
                <label class="ln-book__option">
                    <input type="radio" name="ln_pay" value="full" <?php checked($deposit <= 0); ?>>
                    <span>The full price<?php if ($chosen) : ?>, <strong><?php echo wp_kses_post(wc_price($chosen->get_price())); ?></strong><?php endif; ?></span>
                </label>
            </fieldset>
            <?php endif; ?>

            <div class="ln-book__group ln-book__fields">
                <p class="ln-book__field">
                    <label for="<?php echo esc_attr($uid); ?>-bike">Your bike</label>
                    <input id="<?php echo esc_attr($uid); ?>-bike" type="text" name="ln_bike" required maxlength="120" autocomplete="off" aria-describedby="<?php echo esc_attr($uid); ?>-bike-help" value="<?php echo esc_attr($old['bike'] ?? ''); ?>">
                    <span id="<?php echo esc_attr($uid); ?>-bike-help" class="ln-book__help">Make and model, for example Trek FX 2 or a blue Schwinn cruiser.</span>
                    <span class="ln-book__error" data-ln-error="bike" role="alert" hidden></span>
                </p>
                <p class="ln-book__field">
                    <label for="<?php echo esc_attr($uid); ?>-notes">Anything we should know <span class="ln-book__optional">(optional)</span></label>
                    <textarea id="<?php echo esc_attr($uid); ?>-notes" name="ln_notes" rows="3" maxlength="600"><?php echo esc_textarea($old['notes'] ?? ''); ?></textarea>
                </p>
            </div>

            <p class="ln-book__submit">
                <button type="submit" class="ln-book__button">Continue to checkout</button>
                <span class="ln-book__small">Free to move or cancel online up to <?php echo esc_html(LN_Booking_Manage::cutoff_text()); ?> before drop-off.</span>
            </p>
        </form>
        <?php
        return (string) ob_get_clean();
    }
}
