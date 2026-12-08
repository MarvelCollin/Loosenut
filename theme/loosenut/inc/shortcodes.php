<?php

defined('ABSPATH') || exit;

add_shortcode('ln_recent_posts', function ($atts) {
    $atts = shortcode_atts(['count' => 3], $atts);
    $posts = get_posts(['numberposts' => (int) $atts['count'], 'post_status' => 'publish']);
    if (!$posts) {
        return '';
    }
    $out = '<ul class="ln-posts">';
    foreach ($posts as $post) {
        $thumb = get_the_post_thumbnail($post, 'medium_large', ['class' => 'ln-posts__img', 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 100vw, 33vw']);
        $out .= sprintf(
            '<li class="ln-posts__item"><a class="ln-posts__link" href="%s"><span class="ln-posts__media ln-reveal">%s</span><span class="ln-posts__title">%s</span><span class="ln-posts__meta">%s</span></a></li>',
            esc_url(get_permalink($post)),
            $thumb,
            esc_html(get_the_title($post)),
            esc_html(get_the_date('', $post) . ', ' . max(1, (int) round(str_word_count(wp_strip_all_tags($post->post_content)) / 220)) . ' min read')
        );
    }
    return $out . '</ul>';
});

add_shortcode('ln_credits', function () {
    $items = get_posts([
        'post_type'   => 'attachment',
        'numberposts' => -1,
        'meta_key'    => '_ln_credit_source',
        'orderby'     => 'title',
        'order'       => 'ASC',
    ]);
    $out = '<ul class="ln-credits">';
    foreach ($items as $item) {
        $licence = get_post_meta($item->ID, '_ln_credit_licence', true);
        $licence_url = get_post_meta($item->ID, '_ln_credit_licence_url', true);
        $out .= sprintf(
            '<li><a href="%s" rel="noopener">%s</a> by %s, %s via Wikimedia Commons.</li>',
            esc_url(get_post_meta($item->ID, '_ln_credit_source', true)),
            esc_html(get_post_meta($item->ID, '_ln_credit_title', true)),
            esc_html(get_post_meta($item->ID, '_ln_credit_creator', true)),
            $licence_url ? sprintf('<a href="%s" rel="noopener license">%s</a>', esc_url($licence_url), esc_html($licence)) : esc_html($licence)
        );
    }
    return $out . '</ul>';
});

function ln_service_area(): array
{
    return [
        ['Davis', ['95616', '95617', '95618'], 'Free on jobs over $150, otherwise $15'],
        ['UC Davis campus', ['95616'], 'Free on jobs over $150, otherwise $15'],
        ['El Macero', ['95618'], 'Free on jobs over $150, otherwise $15'],
        ['Woodland', ['95695', '95776'], '$25 each way'],
        ['Dixon', ['95620'], '$25 each way'],
        ['Winters', ['95694'], '$25 each way'],
        ['West Sacramento', ['95605', '95691'], '$25 each way'],
    ];
}

add_shortcode('ln_area_check', function () {
    $zips = [];
    foreach (ln_service_area() as [$place, $codes, $fee]) {
        foreach ($codes as $code) {
            $zips[$code] = $zips[$code] ?? $place . ': ' . $fee;
        }
    }
    $rows = '';
    foreach (ln_service_area() as [$place, $codes, $fee]) {
        $rows .= sprintf('<li><span class="ln-area__place">%s</span> <span class="ln-area__zip">%s</span> <span class="ln-area__fee">%s</span></li>', esc_html($place), esc_html(implode(', ', $codes)), esc_html($fee));
    }
    return sprintf(
        '<div class="ln-area" data-zips="%s"><form class="ln-area__check" novalidate><label for="ln-zip">Your ZIP code</label><span class="ln-area__row"><input id="ln-zip" name="zip" inputmode="numeric" autocomplete="postal-code" maxlength="5" pattern="[0-9]{5}" aria-describedby="ln-zip-out"><button type="submit">Check</button></span><output id="ln-zip-out" class="ln-area__out" aria-live="polite"></output></form><ul class="ln-area__list">%s</ul></div>',
        esc_attr(wp_json_encode($zips)),
        $rows
    );
});

add_shortcode('ln_hours', function () {
    $out = '<dl class="ln-hours">';
    foreach (ln_business()['hours'] as [$days, $time]) {
        $out .= sprintf('<dt>%s</dt><dd>%s</dd>', esc_html($days), esc_html($time));
    }
    return $out . '</dl>';
});
