<?php defined('ABSPATH') || exit; $b = ln_business(); ?>
</main>
<footer class="ln-foot">
    <div class="ln-foot__grid">
        <div class="ln-foot__col">
            <h2 class="ln-foot__head">Visit</h2>
            <p><?php echo esc_html($b['street']); ?><br><?php echo esc_html($b['city'] . ', ' . $b['region'] . ' ' . $b['postcode']); ?></p>
            <p><?php echo esc_html($b['dropoff']); ?>.</p>
        </div>
        <div class="ln-foot__col">
            <h2 class="ln-foot__head">Hours</h2>
            <?php echo do_shortcode('[ln_hours]'); ?>
        </div>
        <div class="ln-foot__col">
            <h2 class="ln-foot__head">Call or write</h2>
            <p><a href="tel:<?php echo esc_attr($b['phone_e164']); ?>"><?php echo esc_html($b['phone']); ?></a><br><a href="mailto:<?php echo esc_attr($b['email']); ?>"><?php echo esc_html($b['email']); ?></a></p>
            <p><a href="<?php echo esc_url(home_url('/contact/')); ?>">Ask for a quote</a></p>
        </div>
        <nav class="ln-foot__col" aria-label="Footer">
            <h2 class="ln-foot__head">Pages</h2>
            <?php wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'menu_class' => 'ln-foot__links', 'depth' => 1, 'fallback_cb' => false]); ?>
        </nav>
    </div>
    <p class="ln-foot__small">Loosenut Bike Clinic is a fictional business on a portfolio demo site; its people, address, prices and reviews are sample content. Photographs and posters are open-licence pictures from Wikimedia Commons, <a href="<?php echo esc_url(home_url('/credits/')); ?>">credited here</a>.</p>
    <p class="ln-foot__mark" aria-hidden="true">Loosenut</p>
</footer>
<canvas class="ln-trail" aria-hidden="true"></canvas>
<?php wp_footer(); ?>
</body>
</html>
