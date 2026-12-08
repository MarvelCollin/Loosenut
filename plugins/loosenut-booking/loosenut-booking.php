<?php
/*
Plugin Name: Loosenut Booking
Description: Drop-off slot booking for WooCommerce service products, paid at the counter or online with a deposit.
Version: 1.0.0
Requires Plugins: woocommerce
Text Domain: loosenut-booking
*/

defined('ABSPATH') || exit;

define('LN_BOOKING_DIR', __DIR__);
define('LN_BOOKING_URL', plugin_dir_url(__FILE__));
define('LN_BOOKING_DB_VERSION', '1');

require_once __DIR__ . '/includes/class-schedule.php';
require_once __DIR__ . '/includes/class-store.php';
require_once __DIR__ . '/includes/class-form.php';
require_once __DIR__ . '/includes/class-cart.php';
require_once __DIR__ . '/includes/class-admin.php';
require_once __DIR__ . '/includes/class-notify.php';
require_once __DIR__ . '/includes/class-manage.php';

register_activation_hook(__FILE__, ['LN_Booking_Store', 'install']);

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        return;
    }
    if (get_option('ln_booking_db_version') !== LN_BOOKING_DB_VERSION) {
        LN_Booking_Store::install();
    }
    LN_Booking_Form::register();
    LN_Booking_Cart::register();
    LN_Booking_Admin::register();
    LN_Booking_Notify::register();
    LN_Booking_Manage::register();
});
