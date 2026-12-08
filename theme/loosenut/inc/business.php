<?php

defined('ABSPATH') || exit;

function ln_business(): array
{
    return [
        'name'      => 'Loosenut Bike Clinic',
        'street'    => '412 G Street',
        'city'      => 'Davis',
        'region'    => 'CA',
        'postcode'  => '95616',
        'phone'     => '(530) 555-0148',
        'phone_e164' => '+15305550148',
        'email'     => 'shop@loosenut.test',
        'lat'       => 38.5462,
        'lng'       => -121.7405,
        'hours'     => class_exists('LN_Booking_Schedule') ? LN_Booking_Schedule::hours_lines() : [
            ['Tuesday to Friday', '8:00 am to 6:00 pm'],
            ['Saturday', '9:00 am to 4:00 pm'],
            ['Sunday and Monday', 'Closed'],
        ],
        'dropoff'   => 'Drop-offs ' . (class_exists('LN_Booking_Schedule') ? LN_Booking_Schedule::dropoff_text() : 'Tuesday to Friday 8:00 to 11:00 am and Saturday 9:00 am to noon'),
    ];
}
