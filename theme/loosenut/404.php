<?php
defined('ABSPATH') || exit;
get_header();
$jobs = class_exists('LN_Booking_Form') ? LN_Booking_Form::services() : [];
?>
<section class="ln-page ln-lost">
    <p class="ln-lost__code" aria-hidden="true">404</p>
    <h1 class="ln-lost__title">Wrong turn</h1>
    <p class="ln-lost__lede">This page is not on the wall. It may have moved, or the link was mistyped. Here is where most riders are heading.</p>
    <p class="ln-lost__actions">
        <a class="ln-lost__primary" href="<?php echo esc_url(home_url('/book/')); ?>">Book a drop-off</a>
        <a class="ln-lost__link" href="<?php echo esc_url(home_url('/')); ?>">Back to the home page</a>
    </p>
    <?php if ($jobs) : ?>
        <h2 class="ln-lost__head">The jobs we do</h2>
        <ul class="ln-lost__jobs">
            <?php foreach ($jobs as $job) : ?>
                <li><a href="<?php echo esc_url(home_url('/services/' . $job->get_slug() . '/')); ?>"><span><?php echo esc_html($job->get_name()); ?></span><span><?php echo esc_html(LN_Booking_Form::amount($job)); ?></span></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p class="ln-lost__small">Still lost? Call <a href="tel:<?php echo esc_attr(ln_business()['phone_e164']); ?>"><?php echo esc_html(ln_business()['phone']); ?></a> and we will point you the right way.</p>
</section>
<?php
get_footer();
