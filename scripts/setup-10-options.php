<?php

$options = [
    'blogname'                 => 'Loosenut Bike Clinic',
    'blogdescription'          => 'Bike repair and servicing in Davis, California',
    'timezone_string'          => 'America/Los_Angeles',
    'date_format'              => 'F j, Y',
    'time_format'              => 'g:i a',
    'start_of_week'            => 1,
    'default_comment_status'   => 'closed',
    'default_ping_status'      => 'closed',
    'comment_registration'     => 1,
    'users_can_register'       => 0,
    'blog_public'              => 1,
    'uploads_use_yearmonth_folders' => 1,
    'thumbnail_size_w'         => 300,
    'thumbnail_size_h'         => 300,
    'medium_size_w'            => 600,
    'medium_size_h'            => 0,
    'medium_large_size_w'      => 900,
    'large_size_w'             => 1400,
    'large_size_h'             => 0,
    'ln_booking_closed_dates'  => ['2026-12-24', '2026-12-25', '2026-12-26', '2026-12-31', '2027-01-01'],

    'woocommerce_store_address'      => '412 G Street',
    'woocommerce_store_city'         => 'Davis',
    'woocommerce_store_postcode'     => '95616',
    'woocommerce_default_country'    => 'US:CA',
    'woocommerce_currency'           => 'USD',
    'woocommerce_price_num_decimals' => '2',
    'woocommerce_currency_pos'       => 'left',
    'woocommerce_calc_taxes'         => 'no',
    'woocommerce_ship_to_countries'  => 'disabled',
    'woocommerce_allowed_countries'  => 'specific',
    'woocommerce_specific_allowed_countries' => ['US'],
    'woocommerce_enable_coupons'     => 'no',
    'woocommerce_enable_reviews'     => 'no',
    'woocommerce_manage_stock'       => 'no',
    'woocommerce_enable_guest_checkout' => 'yes',
    'woocommerce_checkout_phone_field' => 'required',
    'woocommerce_checkout_company_field' => 'hidden',
    'woocommerce_checkout_address_2_field' => 'hidden',
    'woocommerce_enable_checkout_login_reminder' => 'no',
    'woocommerce_enable_signup_and_login_from_checkout' => 'no',
    'woocommerce_enable_myaccount_registration' => 'no',
    'woocommerce_registration_generate_password' => 'yes',
    'woocommerce_cart_redirect_after_add' => 'no',
    'woocommerce_enable_ajax_add_to_cart' => 'no',
    'woocommerce_onboarding_profile' => ['completed' => true, 'skipped' => true, 'industry' => [['slug' => 'other']]],
    'woocommerce_task_list_hidden'   => 'yes',
    'woocommerce_task_list_complete' => 'yes',
    'woocommerce_coming_soon'        => 'no',
    'woocommerce_store_pages_only'   => 'no',
    'woocommerce_show_marketplace_suggestions' => 'no',
    'woocommerce_allow_tracking'     => 'no',
    'woocommerce_analytics_enabled'  => 'no',
    'woocommerce_feature_order_attribution_enabled' => 'no',
    'woocommerce_email_from_name'    => 'Loosenut Bike Clinic',
    'woocommerce_email_from_address' => 'shop@loosenut.test',
    'woocommerce_email_footer_text'  => 'Loosenut Bike Clinic, 412 G Street, Davis, CA 95616. (530) 555-0148. A demo shop: no real bikes are repaired.',
    'woocommerce_email_base_color'   => '#121310',
    'woocommerce_email_background_color' => '#e4e2dc',
    'woocommerce_email_body_background_color' => '#f6f3ec',
    'woocommerce_email_text_color'   => '#121310',
    'woocommerce_hold_stock_minutes' => '30',

    'woocommerce_cod_settings' => [
        'enabled'            => 'yes',
        'title'              => 'Pay at the counter',
        'description'        => 'Pay by card, Apple Pay, Google Pay or cash when you collect the bike. Nothing is charged online.',
        'instructions'       => 'Pay at the counter when you collect the bike from 412 G Street.',
        'enable_for_methods' => [],
        'enable_for_virtual' => 'yes',
    ],
    'woocommerce_cheque_settings' => ['enabled' => 'no'],
    'woocommerce_bacs_settings'   => ['enabled' => 'no'],
    'woocommerce_stripe_settings' => [
        'enabled'                => 'yes',
        'title'                  => 'Card, Apple Pay or Google Pay',
        'description'            => 'Pay securely with Stripe.',
        'testmode'               => 'yes',
        'test_publishable_key'   => '',
        'test_secret_key'        => '',
        'test_webhook_secret'    => '',
        'publishable_key'        => '',
        'secret_key'             => '',
        'webhook_secret'         => '',
        'capture'                => 'yes',
        'payment_request'        => 'yes',
        'saved_cards'            => 'no',
        'logging'                => 'no',
        'upe_checkout_experience_enabled' => 'yes',
    ],

    'limit_login_allowed_retries'  => 4,
    'limit_login_lockout_duration' => 1200,
    'limit_login_allowed_lockouts' => 4,
    'limit_login_long_duration'    => 86400,
    'limit_login_lockout_notify'   => 'email',
    'limit_login_notify_email_after' => 3,
    'limit_login_hide_dashboard_widget' => 0,
    'limit_login_active_app'       => 'local',

    'elementor_google_font'          => '0',
    'elementor_font_display'         => 'swap',
    'elementor_disable_color_schemes' => 'yes',
    'elementor_disable_typography_schemes' => 'yes',
    'elementor_load_fa4_shim'        => '',
    'elementor_css_print_method'     => 'external',
    'elementor_cpt_support'          => ['page', 'post'],
    'elementor_onboarded'            => true,
    'elementor_tracker_notice'       => '1',
    'elementor_allow_tracking'       => 'no',
    'elementor_experiment-e_font_icon_svg' => 'active',
    'elementor_experiment-e_optimized_markup' => 'active',
    'elementor_experiment-e_local_google_fonts' => 'inactive',

    'cache_enabler' => [
        'version'                         => '1.8.17',
        'use_trailing_slashes'            => 1,
        'permalink_structure'             => 'has_trailing_slash',
        'cache_expires'                   => 1,
        'cache_expiry_time'               => 6,
        'clear_site_cache_on_saved_post'  => 1,
        'clear_site_cache_on_saved_comment' => 0,
        'clear_site_cache_on_saved_term'  => 1,
        'clear_site_cache_on_saved_user'  => 0,
        'clear_site_cache_on_changed_plugin' => 1,
        'convert_image_urls_to_webp'      => 0,
        'mobile_cache'                    => 0,
        'compress_cache'                  => 1,
        'minify_html'                     => 1,
        'minify_inline_css_js'            => 0,
        'excluded_post_ids'               => '',
        'excluded_page_paths'             => '/^\/(cart|checkout|my-account|book|wp-json)\/?/',
        'excluded_query_strings'          => '/^(?!(fbclid|ref|mc_(cid|eid)|utm_(source|medium|campaign|term|content|expid)|gclid|fb_(action_ids|action_types|source)|age-verified|usqp|cn-reloaded|_ga|_ke)).+$/',
        'excluded_cookies'                => '/^(wp-postpass|wordpress_logged_in|comment_author|woocommerce_items_in_cart|wp_woocommerce_session)_?/',
    ],
];

foreach ($options as $key => $value) {
    update_option($key, $value);
}

$rm_modules = ['link-counter', 'analytics', 'seo-analysis', 'sitemap', 'rich-snippet', 'woocommerce', 'local-seo', 'image-seo', 'redirections', '404-monitor'];
update_option('rank_math_modules', $rm_modules);
update_option('rank_math_wizard_completed', true);
update_option('rank_math_registration_skip', true);
update_option('rank_math_is_configured', true);

$titles = get_option('rank-math-options-titles', []);
$titles = array_merge(is_array($titles) ? $titles : [], [
    'knowledgegraph_type'  => 'company',
    'knowledgegraph_name'  => 'Loosenut Bike Clinic',
    'website_name'         => 'Loosenut Bike Clinic',
    'local_business_type'  => 'BikeStore',
    'local_address'        => ['streetAddress' => '412 G Street', 'addressLocality' => 'Davis', 'addressRegion' => 'CA', 'postalCode' => '95616', 'addressCountry' => 'US'],
    'local_address_format' => '{address} {locality}, {region} {postalcode}',
    'opening_hours'        => [
        ['day' => 'Tuesday', 'time' => '08:00-18:00'],
        ['day' => 'Wednesday', 'time' => '08:00-18:00'],
        ['day' => 'Thursday', 'time' => '08:00-18:00'],
        ['day' => 'Friday', 'time' => '08:00-18:00'],
        ['day' => 'Saturday', 'time' => '09:00-16:00'],
    ],
    'opening_hours_format' => 'off',
    'phone_numbers'        => [['type' => 'customer support', 'number' => '+1-530-555-0148']],
    'price_range'          => '$$',
    'geo'                  => '38.5462, -121.7405',
    'email'                => 'shop@loosenut.test',
    'url'                  => home_url('/'),
    'title_separator'      => '·',
    'homepage_title'       => 'Bike repair in Davis, CA, booked online · Loosenut Bike Clinic',
    'homepage_description' => 'Tune-ups, overhauls, wheel truing, brake and e-bike service at 412 G Street, Davis. Book a half-hour drop-off slot online and pay when you collect.',
    'pt_page_title'        => '%title% %sep% %sitename%',
    'pt_post_title'        => '%title% %sep% %sitename%',
    'pt_product_robots'    => ['noindex'],
    'pt_product_custom_robots' => 'on',
    'noindex_empty_taxonomies' => 'on',
    'disable_author_archives' => 'on',
    'disable_date_archives' => 'on',
]);
update_option('rank-math-options-titles', $titles);

$general = get_option('rank-math-options-general', []);
$general = array_merge(is_array($general) ? $general : [], [
    'breadcrumbs' => 'off',
    'strip_category_base' => 'on',
    'attachment_redirect_urls' => 'on',
]);
update_option('rank-math-options-general', $general);

$sitemap = get_option('rank-math-options-sitemap', []);
$sitemap = array_merge(is_array($sitemap) ? $sitemap : [], ['pt_product_sitemap' => 'off', 'pt_attachment_sitemap' => 'off', 'authors_sitemap' => 'off']);
update_option('rank-math-options-sitemap', $sitemap);

WC_Install::create_pages();
$wc_pages = [
    'woocommerce_cart_page_id'      => ['Cart', '[woocommerce_cart]'],
    'woocommerce_checkout_page_id'  => ['Checkout', '[woocommerce_checkout]'],
    'woocommerce_myaccount_page_id' => ['Your account', '[woocommerce_my_account]'],
];
foreach ($wc_pages as $option => [$title, $shortcode]) {
    $id = (int) get_option($option);
    if ($id) {
        wp_update_post(['ID' => $id, 'post_title' => $title, 'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->']);
        update_post_meta($id, '_wp_page_template', 'default');
        update_post_meta($id, 'rank_math_robots', ['noindex', 'nofollow']);
    }
}
$shop = (int) get_option('woocommerce_shop_page_id');
if ($shop) {
    wp_update_post(['ID' => $shop, 'post_status' => 'draft']);
}

$kit_id = (int) get_option('elementor_active_kit');
if (!$kit_id && class_exists('\Elementor\Plugin')) {
    $kit_id = (int) \Elementor\Plugin::$instance->kits_manager->create_default();
    update_option('elementor_active_kit', $kit_id);
}
if ($kit_id) {
    $kit = get_post_meta($kit_id, '_elementor_page_settings', true);
    $kit = is_array($kit) ? $kit : [];
    $kit = array_merge($kit, [
        'system_colors' => [
            ['_id' => 'primary', 'title' => 'Primary', 'color' => '#121310'],
            ['_id' => 'secondary', 'title' => 'Secondary', 'color' => '#E4E2DC'],
            ['_id' => 'text', 'title' => 'Text', 'color' => '#F0EFEA'],
            ['_id' => 'accent', 'title' => 'Accent', 'color' => '#DCF23A'],
        ],
        'custom_colors' => [
            ['_id' => 'ground', 'title' => 'Ground (tire black)', 'color' => '#121310'],
            ['_id' => 'ink', 'title' => 'Ink (chalk)', 'color' => '#F0EFEA'],
            ['_id' => 'wall', 'title' => 'Wall (workshop white)', 'color' => '#E4E2DC'],
            ['_id' => 'hivis', 'title' => 'Hi-vis', 'color' => '#DCF23A'],
            ['_id' => 'grease', 'title' => 'Grease', 'color' => '#25261F'],
            ['_id' => 'dim', 'title' => 'Dim on dark', 'color' => '#AEAC9F'],
        ],
        'system_typography' => [
            ['_id' => 'primary', 'title' => 'Display', 'typography_typography' => 'custom', 'typography_font_family' => 'Big Shoulders Display', 'typography_font_weight' => '800', 'typography_text_transform' => 'uppercase'],
            ['_id' => 'secondary', 'title' => 'Display small', 'typography_typography' => 'custom', 'typography_font_family' => 'Big Shoulders Display', 'typography_font_weight' => '800'],
            ['_id' => 'text', 'title' => 'Text', 'typography_typography' => 'custom', 'typography_font_family' => 'Young Serif', 'typography_font_weight' => '400'],
            ['_id' => 'accent', 'title' => 'Buttons', 'typography_typography' => 'custom', 'typography_font_family' => 'Big Shoulders Display', 'typography_font_weight' => '800', 'typography_text_transform' => 'uppercase'],
        ],
        'custom_typography' => [],
        'default_generic_fonts' => 'Georgia, serif',
        'container_width' => ['unit' => 'px', 'size' => 1440, 'sizes' => []],
        'container_padding' => ['unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true],
        'space_between_widgets' => ['column' => '0', 'row' => '0', 'isLinked' => true, 'unit' => 'px', 'size' => 0],
        'body_background_background' => 'classic',
        'body_background_color' => '#121310',
        'body_color' => '#F0EFEA',
        'body_typography_typography' => 'custom',
        'body_typography_font_family' => 'Young Serif',
        'link_normal_color' => '#F0EFEA',
        'h1_typography_typography' => 'custom',
        'h1_typography_font_family' => 'Big Shoulders Display',
        'h1_typography_font_weight' => '800',
        'h2_typography_typography' => 'custom',
        'h2_typography_font_family' => 'Big Shoulders Display',
        'h2_typography_font_weight' => '800',
        'button_typography_typography' => 'custom',
        'button_typography_font_family' => 'Big Shoulders Display',
        'button_typography_font_weight' => '800',
        'button_text_color' => '#121310',
        'button_background_color' => '#DCF23A',
        'button_border_radius' => ['unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true],
        'site_name' => 'Loosenut Bike Clinic',
        'site_description' => 'Bike repair and servicing in Davis, California',
        'hello_header_logo_display' => 'no',
        'hello_footer_logo_display' => 'no',
    ]);
    update_post_meta($kit_id, '_elementor_page_settings', $kit);
}

foreach (['keys', 'ssl', 'style', '3ds', 'sca', 'phpver', 'wcver', 'curl'] as $notice) {
    update_option('wc_stripe_show_' . $notice . '_notice', 'no');
}
foreach (get_users(['role' => 'administrator', 'fields' => 'ID']) as $admin_id) {
    wp_set_current_user((int) $admin_id);
    if (class_exists('\Elementor\User')) {
        \Elementor\User::set_user_notice('onboarding_finish_setup', true);
    }
}

WP_CLI::success('Options, payments, SEO, cache, security and Elementor kit set.');
