<?php
/*
Plugin Name: Loosenut mail
Description: Sends all mail through the local Mailpit SMTP server.
*/

add_action('phpmailer_init', function ($mailer) {
    $mailer->isSMTP();
    $mailer->Host = getenv('LN_SMTP_HOST') ?: 'mailpit';
    $mailer->Port = (int) (getenv('LN_SMTP_PORT') ?: 1025);
    $mailer->SMTPAuth = false;
    $mailer->SMTPAutoTLS = false;
});

add_filter('wp_mail_from', fn() => 'shop@loosenut.test');
add_filter('wp_mail_from_name', fn() => 'Loosenut Bike Clinic');
