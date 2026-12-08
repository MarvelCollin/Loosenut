<?php

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once __DIR__ . '/lib/elementor.php';

$credits = json_decode(file_get_contents('/media-src/credits.json'), true);

$alts = [
    'workshop-stand' => 'A teal mountain bike clamped in a repair stand, more bikes hanging on the workshop wall behind it',
    'truing-stand'   => 'A bicycle wheel in a truing stand on a workbench, tools on the pegboard behind',
    'fixed-flat'     => 'An inner tube with a fresh rubber patch over the puncture',
    'cassette'       => 'Close-up of a worn seven-speed cassette and chain',
    'ebike'          => 'An electric bike seen from the drive side, its motor at the cranks',
    'disc-brake'     => 'A hydraulic disc brake caliper and rotor on a front fork',
    'poster-stearns' => 'Poster from 1896: a woman in a plaid skirt riding a yellow Stearns bicycle, with the words Ride a Stearns and be content',
    'poster-falcon'  => 'Art nouveau poster for Falcon bicycles: a winged figure on a bicycle under a falcon',
    'poster-outing'  => 'Cover of Outing magazine, June special bicycle number: riders under red parasols',
    'davis-bikes'    => 'Rows of bicycles parked at the University of California, Davis',
    'davis-rack'     => 'A bicycle rack on a wide sidewalk in Davis, California',
    'old-workshop'   => 'A bicycle mechanic workshop from the 1950s, kept as an exhibit at the Deutsches Museum',
    'workbench'      => 'Bike parts laid out on a workbench during an overhaul: crankset, pedals, cassette and cables',
    'wheel-build'    => 'A nearly finished wheel build in a truing stand, the spokes still unlaced in places',
];

foreach ($credits as $slug => $credit) {
    $source = "/media-src/{$slug}.jpg";
    $id = ln_media($slug);
    if (!$id) {
        $tmp = wp_tempnam($slug . '.jpg');
        copy($source, $tmp);
        $id = media_handle_sideload(['name' => $slug . '.jpg', 'tmp_name' => $tmp], 0, $credit['title']);
        if (is_wp_error($id)) {
            WP_CLI::warning("{$slug}: " . $id->get_error_message());
            continue;
        }
        update_post_meta($id, '_ln_slug', $slug);
    }
    wp_update_post(['ID' => $id, 'post_title' => $credit['title'], 'post_excerpt' => sprintf('%s by %s, %s', $credit['title'], $credit['creator'], $credit['licence'])]);
    update_post_meta($id, '_wp_attachment_image_alt', $alts[$slug] ?? $credit['title']);
    update_post_meta($id, '_ln_credit_title', $credit['title']);
    update_post_meta($id, '_ln_credit_creator', $credit['creator']);
    update_post_meta($id, '_ln_credit_licence', $credit['licence']);
    update_post_meta($id, '_ln_credit_licence_url', $credit['licenceUrl']);
    update_post_meta($id, '_ln_credit_source', $credit['source']);
    WP_CLI::log("media {$slug} #{$id}");
}

WP_CLI::success('Media imported with credits.');
