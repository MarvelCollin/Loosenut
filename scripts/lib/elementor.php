<?php

function ln_el_id(): string
{
    return substr(bin2hex(random_bytes(4)), 0, 7);
}

function ln_con_title(string $class): string
{
    $names = array_filter(explode(' ', $class), fn($c) => !in_array($c, ['ln-section', 'ln-dark', 'ln-light', 'ln-hivis-field'], true));
    $first = (string) (reset($names) ?: 'container');
    return ucfirst(str_replace(['ln-', '__', '-'], ['', ' ', ' '], $first));
}

function ln_con(string $class, array $children, array $settings = []): array
{
    return [
        'id'       => ln_el_id(),
        'elType'   => 'container',
        'isInner'  => false,
        'settings' => array_merge(['content_width' => 'full', 'flex_direction' => 'column', 'css_classes' => $class, '_title' => ln_con_title($class)], $settings),
        'elements' => $children,
    ];
}

function ln_section(string $class, array $children, string $tone = 'ln-dark', string $anchor = ''): array
{
    $settings = ['html_tag' => 'section'];
    if ($anchor) {
        $settings['_element_id'] = $anchor;
    }
    return ln_con(trim("ln-section {$tone} {$class}"), $children, $settings);
}

function ln_widget(string $type, array $settings, string $class = ''): array
{
    if ($class) {
        $settings['_css_classes'] = $class;
    }
    return ['id' => ln_el_id(), 'elType' => 'widget', 'widgetType' => $type, 'isInner' => false, 'settings' => $settings, 'elements' => []];
}

function ln_heading(string $text, string $tag = 'h2', string $class = 'ln-h2'): array
{
    return ln_widget('heading', ['title' => $text, 'header_size' => $tag], $class);
}

function ln_text(string $html, string $class = ''): array
{
    return ln_widget('text-editor', ['editor' => $html], $class);
}

function ln_image(int $id, string $class = '', string $size = 'large', string $caption = ''): array
{
    $settings = [
        'image' => ['id' => $id, 'url' => wp_get_attachment_image_url($id, 'full'), 'source' => 'library', 'alt' => get_post_meta($id, '_wp_attachment_image_alt', true)],
        'image_size' => $size,
    ];
    if ($caption !== '') {
        $settings['caption_source'] = 'custom';
        $settings['caption'] = $caption;
    }
    return ln_widget('image', $settings, $class);
}

function ln_button(string $text, string $url, string $class = 'ln-btn'): array
{
    return ln_widget('button', ['text' => $text, 'link' => ['url' => $url, 'is_external' => '', 'nofollow' => '']], $class);
}

function ln_short(string $code, string $class = ''): array
{
    return ln_widget('shortcode', ['shortcode' => $code], $class);
}

function ln_html(string $html, string $class = ''): array
{
    return ln_widget('html', ['html' => $html], $class);
}

function ln_accordion(array $items, string $class = 'ln-acc'): array
{
    $tabs = [];
    foreach ($items as [$q, $a]) {
        $tabs[] = ['_id' => ln_el_id(), 'tab_title' => $q, 'tab_content' => '<p>' . $a . '</p>'];
    }
    return ln_widget('accordion', [
        'tabs' => $tabs,
        'title_html_tag' => 'h3',
        'selected_icon' => ['value' => '', 'library' => ''],
        'selected_active_icon' => ['value' => '', 'library' => ''],
    ], $class);
}

function ln_media(string $slug): int
{
    $found = get_posts(['post_type' => 'attachment', 'meta_key' => '_ln_slug', 'meta_value' => $slug, 'numberposts' => 1, 'fields' => 'ids']);
    return (int) ($found[0] ?? 0);
}

function ln_page_id(string $path): int
{
    $page = get_page_by_path($path);
    return $page ? (int) $page->ID : 0;
}

function ln_save_page(string $slug, string $title, array $elements, array $seo = [], int $parent = 0, string $template = 'elementor_header_footer'): int
{
    $path = $parent ? get_post_field('post_name', $parent) . '/' . $slug : $slug;
    $id = ln_page_id($path);
    $data = ['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_parent' => $parent, 'post_content' => ''];
    if ($id) {
        $data['ID'] = $id;
        wp_update_post($data);
    } else {
        $id = wp_insert_post($data);
    }
    update_post_meta($id, '_wp_page_template', $template);
    if ($elements) {
        update_post_meta($id, '_elementor_edit_mode', 'builder');
        update_post_meta($id, '_elementor_template_type', 'wp-page');
        update_post_meta($id, '_elementor_version', defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '4.0.0');
        update_post_meta($id, '_elementor_data', wp_slash(wp_json_encode($elements)));
        delete_post_meta($id, '_elementor_css');
        delete_post_meta($id, '_elementor_element_cache');
        delete_post_meta($id, '_elementor_page_assets');
    }
    if (!empty($seo['title'])) {
        update_post_meta($id, 'rank_math_title', $seo['title']);
    }
    if (!empty($seo['description'])) {
        update_post_meta($id, 'rank_math_description', $seo['description']);
    }
    if (!empty($seo['keyword'])) {
        update_post_meta($id, 'rank_math_focus_keyword', $seo['keyword']);
    }
    return (int) $id;
}
