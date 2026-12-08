<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) :
    the_post();
    $thumb_id = get_post_thumbnail_id();
    ?>
    <article <?php post_class('ln-post'); ?>>
        <header class="ln-post-head">
            <h1><?php the_title(); ?></h1>
            <p><?php echo esc_html(get_the_date()); ?>, <?php echo esc_html(max(1, (int) round(str_word_count(wp_strip_all_tags(get_the_content())) / 220))); ?> min read</p>
        </header>
        <?php if ($thumb_id) : ?>
            <figure class="ln-post-figure ln-reveal">
                <?php echo wp_get_attachment_image($thumb_id, 'large', false, ['loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw']); ?>
                <figcaption><?php echo esc_html(get_post_meta($thumb_id, '_ln_credit_title', true) . ', ' . get_post_meta($thumb_id, '_ln_credit_creator', true) . ', ' . get_post_meta($thumb_id, '_ln_credit_licence', true)); ?></figcaption>
            </figure>
        <?php endif; ?>
        <div class="ln-post-body">
            <?php the_content(); ?>
            <p><a class="ln-link" href="<?php echo esc_url(home_url('/book/')); ?>">Book a drop-off</a> or <a class="ln-link" href="<?php echo esc_url(home_url('/journal/')); ?>">read more from the bench</a>.</p>
        </div>
    </article>
<?php
endwhile;
get_footer();
