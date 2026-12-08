<?php

defined('ABSPATH') || exit;

final class LN_Booking_Form
{
    public static function register(): void
    {
        add_shortcode('ln_booking', [self::class, 'render']);
        add_shortcode('ln_service_price', [self::class, 'price']);
        add_action('wp_enqueue_scripts', function () {
            wp_register_style('ln-booking', LN_BOOKING_URL . 'assets/booking.css', [], (string) filemtime(__DIR__ . '/../assets/booking.css'));
            wp_register_script('ln-booking', LN_BOOKING_URL . 'assets/booking.js', [], (string) filemtime(__DIR__ . '/../assets/booking.js'), ['strategy' => 'defer', 'in_footer' => true]);
        });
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

    public static function price(array $atts): string
    {
        $product = self::product_for((string) ($atts['service'] ?? ''));
        return $product ? wp_strip_all_tags(wc_price($product->get_price())) : '';
    }

    public static function render(array $atts = []): string
    {
        $atts = shortcode_atts(['service' => '', 'title' => 'Choose a drop-off time'], $atts, 'ln_booking');
        $chosen = $atts['service'] ? self::product_for($atts['service']) : null;
        $services = $chosen ? [$chosen] : self::services();
        if (!$services) {
            return '';
        }
        wp_enqueue_style('ln-booking');
        wp_enqueue_script('ln-booking');

        $days = LN_Booking_Schedule::open_days();
        $first = reset($days);
        $last = end($days);
        $taken = ($first && $last) ? LN_Booking_Store::taken($first[0], end($last)) : [];
        $uid = 'ln' . substr(md5($atts['service'] . wp_rand()), 0, 6);

        ob_start();
        ?>
        <form class="ln-book" method="post" action="<?php echo esc_url(wc_get_cart_url()); ?>" data-ln-booking>
            <?php if ($chosen) : ?>
                <input type="hidden" name="add-to-cart" value="<?php echo esc_attr($chosen->get_id()); ?>">
            <?php else : ?>
                <fieldset class="ln-book__group ln-book__jobs">
                    <legend>Which job?</legend>
                    <?php foreach ($services as $i => $service) : ?>
                        <label class="ln-book__job">
                            <input type="radio" name="add-to-cart" value="<?php echo esc_attr($service->get_id()); ?>" required <?php checked($i, 0); ?>
                                data-price="<?php echo esc_attr($service->get_price()); ?>" data-deposit="<?php echo esc_attr(self::deposit($service)); ?>">
                            <span class="ln-book__job-name"><?php echo esc_html($service->get_name()); ?></span>
                            <span class="ln-book__job-price"><?php echo wp_kses_post(wc_price($service->get_price())); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endif; ?>

            <fieldset class="ln-book__group ln-book__days">
                <legend>Drop-off day</legend>
                <div class="ln-book__daylist" role="presentation">
                    <?php foreach (array_keys($days) as $i => $date) :
                        $stamp = strtotime($date . ' 12:00'); ?>
                        <label class="ln-book__day">
                            <input type="radio" name="ln_day" value="<?php echo esc_attr($date); ?>" <?php checked($i, 0); ?>>
                            <span class="ln-book__dow"><?php echo esc_html(wp_date('D', $stamp)); ?></span>
                            <span class="ln-book__date"><?php echo esc_html(wp_date('j M', $stamp)); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="ln-book__group ln-book__times">
                <legend>Drop-off time</legend>
                <p class="ln-book__hint ln-book__hint--lead">Two repair stands, so two bikes per half hour.</p>
                <?php foreach ($days as $date => $slots) : ?>
                    <div class="ln-book__slots" data-day="<?php echo esc_attr($date); ?>">
                        <p class="ln-book__slots-day"><?php echo esc_html(wp_date('l j F', strtotime($date . ' 12:00'))); ?></p>
                        <?php foreach ($slots as $slot) :
                            $key = LN_Booking_Schedule::key($slot);
                            $free = LN_Booking_Schedule::STANDS - ($taken[$key] ?? 0); ?>
                            <label class="ln-book__slot<?php echo $free < 1 ? ' is-full' : ''; ?>">
                                <input type="radio" name="ln_slot" value="<?php echo esc_attr($key); ?>" required <?php disabled($free < 1); ?>>
                                <span class="ln-book__time"><?php echo esc_html(wp_date('g:i a', $slot->getTimestamp())); ?></span>
                                <span class="ln-book__left"><?php echo $free < 1 ? 'Full' : ($free === 1 ? '1 stand left' : 'Open'); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </fieldset>

            <?php $deposit = $chosen ? self::deposit($chosen) : self::deposit($services[0]); ?>
            <?php if ($chosen && $deposit <= 0) : ?>
                <input type="hidden" name="ln_pay" value="full">
                <p class="ln-book__group ln-book__paynote">You pay <?php echo wp_kses_post(wc_price($chosen->get_price())); ?> at checkout, online or at the counter when you drop off.</p>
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
                    <input id="<?php echo esc_attr($uid); ?>-bike" type="text" name="ln_bike" required maxlength="120" autocomplete="off" aria-describedby="<?php echo esc_attr($uid); ?>-bike-help">
                    <span id="<?php echo esc_attr($uid); ?>-bike-help" class="ln-book__help">Make and model, for example Trek FX 2 or a blue Schwinn cruiser.</span>
                </p>
                <p class="ln-book__field">
                    <label for="<?php echo esc_attr($uid); ?>-notes">Anything we should know <span class="ln-book__optional">(optional)</span></label>
                    <textarea id="<?php echo esc_attr($uid); ?>-notes" name="ln_notes" rows="3" maxlength="600"></textarea>
                </p>
            </div>

            <p class="ln-book__submit">
                <button type="submit" class="ln-book__button">Continue to checkout</button>
                <span class="ln-book__small">Free to move or cancel up to 24 hours before drop-off.</span>
            </p>
        </form>
        <?php
        return (string) ob_get_clean();
    }
}
