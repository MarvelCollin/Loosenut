<?php

require_once __DIR__ . '/lib/elementor.php';

$share = ln_media('old-workshop');
$titles = get_option('rank-math-options-titles', []);
$titles['pt_page_default_rich_snippet'] = 'off';
if ($share) {
    $titles['open_graph_image'] = wp_get_attachment_image_url($share, 'ln-wide') ?: wp_get_attachment_url($share);
    $titles['open_graph_image_id'] = $share;
}
update_option('rank-math-options-titles', $titles);

foreach (get_posts(['post_type' => 'page', 'numberposts' => -1, 'fields' => 'ids']) as $page_id) {
    update_post_meta($page_id, 'rank_math_rich_snippet', 'off');
    foreach (get_post_meta($page_id) as $key => $unused) {
        if (strpos($key, 'rank_math_schema_') === 0) {
            delete_post_meta($page_id, $key);
        }
    }
}

WP_CLI::success('Pages typed as WebPage, share image ' . ($share ?: 'missing') . '.');

