<?php

require_once __DIR__ . '/lib/elementor.php';

$services = require __DIR__ . '/services.php';
$form_id = (int) get_option('ln_quote_form_id');
$form = '[contact-form-7 id="' . $form_id . '" title="Quote request" html_class="ln-form"]';
$price = fn(string $slug) => '[ln_service_price service="' . $slug . '"]';
$ticket_for = fn(string $slug) => str_replace('%price%', $price($slug), $services[$slug]['ticket']);

$posters = [
    'poster-stearns' => ['Ride a Stearns and be content', 'Poster by Edward Penfield, 1896.'],
    'poster-falcon'  => ['Falcon bicycles', 'Poster by Pal for the Franco-American Bicycle Co., about 1896.'],
    'poster-outing'  => ['Outing, the bicycle number', 'Magazine cover for June, 1890s.'],
];
$wall_order = ['safety-check-tune', 'poster-stearns', 'full-overhaul', 'wheel-true-build', 'poster-falcon', 'flat-fix-tires', 'brake-service', 'poster-outing', 'drivetrain-refresh', 'e-bike-service'];

$panels = [];
foreach ($wall_order as $key) {
    if (isset($posters[$key])) {
        [$title, $note] = $posters[$key];
        $panels[] = ln_con('ln-panel ln-panel--poster', [
            ln_image(ln_media($key), 'ln-panel__img', 'ln-panel'),
            ln_heading($title, 'h2', 'ln-panel__title'),
            ln_text('<p>' . $note . '</p>', 'ln-panel__ticket'),
        ]);
        continue;
    }
    $s = $services[$key];
    $panels[] = ln_con('ln-panel', [
        ln_image(ln_media($s['image']), 'ln-panel__img', 'ln-panel'),
        ln_heading($s['name'], 'h2', 'ln-panel__title'),
        ln_text('<p>' . $ticket_for($key) . '</p>', 'ln-panel__ticket'),
        ln_button('See the job', '/services/' . $key . '/', 'ln-panel__link'),
    ]);
}

$rows = function (array $only = [], bool $pictures = false) use ($services, $price) {
    $out = [];
    foreach ($services as $slug => $s) {
        if ($only && !in_array($slug, $only, true)) {
            continue;
        }
        $out[] = ln_con('ln-row', array_merge($pictures ? [ln_image(ln_media($s['image']), 'ln-row__pic', 'medium_large')] : [], [
            ln_heading($s['name'], 'h3', 'ln-row__name'),
            ln_text('<p>' . $s['short'] . '</p>', 'ln-row__desc'),
            ln_text('<p>' . $s['time'] . '</p>', 'ln-row__time'),
            ln_text('<p>' . ($slug === 'wheel-true-build' ? 'From ' : '') . $price($slug) . '</p>', 'ln-row__price'),
            ln_button('Book', '/services/' . $slug . '/#book', 'ln-row__link'),
        ]));
    }
    return ln_con($pictures ? 'ln-rows ln-rows--pics' : 'ln-rows', $out);
};

$ticket = <<<HTML
<div class="ln-ticket" role="group" aria-label="A Loosenut repair ticket, showing how a drop-off works">
<p class="ln-ticket__head"><span class="ln-ticket__brand">Repair ticket</span><span class="ln-ticket__no">No. 0412</span></p>
<dl>
<dt>In</dt><dd>You book a half-hour slot and wheel the bike in. We hang a ticket like this one on the bars and you tell us what it is doing.</dd>
<dt>Look</dt><dd>It goes on a stand the same morning. Every job starts with a check of the whole bike, so nothing gets fixed on its own.</dd>
<dt>Call</dt><dd>If it needs parts or work over \$20 that you did not book, we call first. No call, no extra charge.</dd>
<dt>Out</dt><dd>We text when it is ready, most often the same day. You pay at the counter when you collect it.</dd>
</dl>
<p class="ln-ticket__stub"><span>Pick-up</span><span>412 G Street</span></p>
</div>
HTML;

$reviews = [
    ['My commuter had a click I had lived with for a year. Rosa found a loose chainring bolt in about two minutes and the tune was done before lunch.', 'Maya, Central Davis'],
    ['Booked a 9:30 drop-off on my phone in a minute, and they texted at three. No guessing about when it would be ready.', 'Tom, El Macero'],
    ['Third goathead flat in a week. They pulled two more thorns out of the tire and talked me into thorn-resistant tubes. Not a flat since.', 'Priya, Woodland'],
    ['Dev rebuilt the back wheel on my e-cargo bike and showed me the spoke tension readings before and after.', 'Luis, UC Davis'],
];
$quotes = [];
foreach ($reviews as [$quote, $who]) {
    $quotes[] = ln_text('<blockquote><p>' . $quote . '</p><cite>' . $who . '</cite></blockquote>', 'ln-quote');
}

$faq_short = [
    ['Do I have to book?', 'Booking gets you a stand at a set time and the bike back the same day in most cases. Walk-ins are welcome for flats and small jobs if a stand is free.'],
    ['Do I pay when I book?', 'No. Booking holds a stand for free. You pay at the counter when you collect the bike, and you can move or cancel online up to [ln_change_cutoff] before, from the link in your confirmation email.'],
    ['What if it needs parts?', 'We charge parts at the shop price and call before fitting anything over $20 that you did not book.'],
    ['How do I pay?', 'At the counter when you collect the bike, by card, Apple Pay, Google Pay or cash.'],
    ['Do you work on e-bikes?', 'Yes: Bosch, Shimano Steps, Brose and Bafang systems, with a battery health report on every e-bike service.'],
];

$home = [
    ln_con('ln-hero', [
        ln_con('ln-hero__intro', [
            ln_heading('Bike repair in Davis, booked online', 'h1', 'ln-hero__title'),
            ln_con('ln-hero__side', [
                ln_text('<p>Pick a job off the wall, choose a half-hour drop-off slot at 412 G Street, and most bikes go home the same day. Flat tire right now? Walk in, no booking needed.</p>', 'ln-hero__lede'),
                ln_button('Book a drop-off', '/book/', 'ln-btn'),
            ]),
        ]),
        ln_con('ln-wall', $panels),
        ln_con('ln-caption', [
            ln_heading('Safety check & tune', 'p', 'ln-caption__title'),
            ln_text('<p>On the stand: ' . $ticket_for('safety-check-tune') . '</p>', 'ln-caption__meta'),
            ln_button('Book this job', '/services/safety-check-tune/', 'ln-caption__link'),
        ]),
    ], ['html_tag' => 'section']),

    ln_section('ln-prices', [
        ln_con('ln-head', [
            ln_heading('What a job costs', 'h2'),
            ln_text('<p>Labor prices for the jobs we do every day. Parts are extra, at the shop price, and we call before fitting anything over $20.</p>', 'ln-intro'),
        ]),
        $rows(),
        ln_button('Full price list, small jobs included', '/pricing/', 'ln-more'),
    ], 'ln-light', 'prices'),

    ln_section('ln-dropoff', [
        ln_con('ln-split ln-split--wide', [
            ln_html($ticket, 'ln-ticket-widget'),
            ln_con('ln-stack', [
                ln_heading('How a drop-off works', 'h2'),
                ln_text('<p>We book one bike per repair stand every half hour, and drop-offs run [ln_dropoff_hours]. That keeps the morning queue short and gets most bikes back out the same afternoon.</p><p>Bigger jobs like an overhaul take three working days, and we tell you which day when you book.</p>'),
                ln_button('Choose a time', '/book/', 'ln-btn'),
            ]),
        ]),
    ], 'ln-dark', 'how'),

    ln_section('ln-bench', [
        ln_con('ln-split', [
            ln_con('ln-stack', [
                ln_heading('Two stands, one long bench', 'h2'),
                ln_text('<p>Loosenut is Rosa Ibarra and Dev Okafor. Rosa ran the repair desk at a campus bike co-op for nine years. Dev builds wheels by hand and takes the e-bikes, which now make up a third of what comes through the door.</p><p>Davis painted the first bike lanes in the United States in 1967, and the city still puts a penny-farthing on its signs. We opened on G Street to keep that many bikes rolling: commuters, kids\' bikes, cargo bikes and the odd 1970s Schwinn that someone\'s uncle left in the garage.</p>'),
            ]),
            ln_image(ln_media('old-workshop'), 'ln-figure ln-reveal ln-drift ln-wide', 'large', 'A 1950s bicycle workshop, preserved at the Deutsches Museum in Munich.'),
        ]),
    ], 'ln-light', 'about'),

    ln_section('ln-areasec', [
        ln_con('ln-split', [
            ln_con('ln-stack', [
                ln_heading('Pickup around Davis', 'h2'),
                ln_text('<p>No car, or no time? Our van collects bikes on Tuesday and Thursday afternoons and brings them back when they are done. Type your ZIP code to see if we come to you and what it costs.</p>'),
                ln_short('[ln_area_check]'),
            ]),
            ln_image(ln_media('davis-bikes'), 'ln-figure ln-reveal ln-tall', 'large', 'Bike parking at the University of California, Davis.'),
        ]),
    ], 'ln-dark', 'area'),

    ln_section('ln-reviews', [
        ln_con('ln-head', [
            ln_heading('What riders say', 'h2'),
            ln_text('<p>Sample reviews, written for this demo site. They are not from real customers.</p>', 'ln-intro'),
        ]),
        ln_con('ln-quotes', $quotes, ['flex_direction' => 'row', 'flex_wrap' => 'nowrap']),
    ], 'ln-hivis-field', 'reviews'),

    ln_section('ln-faq', [
        ln_con('ln-split', [
            ln_con('ln-stack', [
                ln_heading('Before you book', 'h2'),
                ln_text('<p>The questions we hear most at the counter. There are more on the questions page.</p>'),
                ln_button('All questions', '/faq/', 'ln-btn'),
            ]),
            ln_accordion($faq_short),
        ]),
    ], 'ln-dark', 'faq'),

    ln_section('ln-journal', [
        ln_con('ln-head', [
            ln_heading('From the bench', 'h2'),
            ln_text('<p>Short notes on keeping a bike running in the valley, written between repairs.</p>', 'ln-intro'),
        ]),
        ln_short('[ln_recent_posts count="3"]'),
    ], 'ln-light', 'journal'),

    ln_section('ln-quote-sec', [
        ln_con('ln-split', [
            ln_con('ln-stack', [
                ln_heading('Not sure what it needs?', 'h2'),
                ln_text('<p>Tell us what the bike is doing and we reply with a price, usually the same working day. Or call <a href="tel:+15305550148">(530) 555-0148</a> during the hours below.</p>'),
                ln_short('[ln_hours]'),
            ]),
            ln_con('ln-tag', [ln_short($form)]),
        ]),
    ], 'ln-dark', 'quote'),
];

$home_id = ln_save_page('home', 'Home', $home, [
    'title' => 'Bike repair in Davis, CA, booked online · Loosenut Bike Clinic',
    'description' => 'Tune-ups, overhauls, wheel truing, brake and e-bike service at 412 G Street, Davis. Book a half-hour drop-off slot online and pay when you collect.',
    'keyword' => 'bike repair Davis',
]);

$hub_blocks = [
    ln_con('ln-page ln-dark', [
        ln_con('ln-head', [
            ln_heading('Services', 'h1', 'ln-hero__title'),
            ln_text('<p>Seven jobs cover nearly everything that comes through the door. Each one has a fixed labor price, a time you can plan around and a drop-off slot you can book online.</p>', 'ln-intro'),
        ]),
        $rows(),
    ], ['html_tag' => 'section']),
];
foreach ($services as $slug => $s) {
    $hub_blocks[] = ln_section('ln-svc-block', [
        ln_con('ln-split', [
            ln_image(ln_media($s['image']), 'ln-figure ln-reveal ln-wide', 'large'),
            ln_con('ln-stack', [
                ln_heading($s['name'], 'h2'),
                ln_text('<p>' . $s['lede'] . '</p>'),
                ln_heading(($slug === 'wheel-true-build' ? 'From ' : '') . $price($slug), 'p', 'ln-price-big'),
                ln_button('See what is included', '/services/' . $slug . '/', 'ln-btn'),
            ]),
        ]),
    ], array_search($slug, array_keys($services), true) % 2 ? 'ln-dark' : 'ln-light');
}
$hub_id = ln_save_page('services', 'Services', $hub_blocks, [
    'title' => 'Bike repair services and prices in Davis · Loosenut Bike Clinic',
    'description' => 'Safety check and tune, full overhaul, wheel truing, flat fixes, brake, drivetrain and e-bike service in Davis, CA, each with a fixed labor price and online booking.',
    'keyword' => 'bike service Davis',
]);

foreach ($services as $slug => $s) {
    $items = '<ul>' . implode('', array_map(fn($line) => '<li>' . esc_html($line) . '</li>', $s['includes'])) . '</ul>';
    $others = array_values(array_diff(array_keys($services), [$slug]));
    $page = [
        ln_con('ln-svc-hero ln-dark', [
            ln_con('ln-stack', [
                ln_heading($s['name'], 'h1', 'ln-hero__title'),
                ln_text('<p>' . $s['lede'] . '</p>', 'ln-intro'),
                ln_heading(($slug === 'wheel-true-build' ? 'From ' : '') . $price($slug), 'p', 'ln-price-big'),
                ln_text('<p>' . $s['time'] . '. ' . 'Book online, pay at the counter when you collect.' . '</p>' . ($slug === 'flat-fix-tires' ? '<p class="ln-walkin"><strong>Flat right now?</strong> Walk in [ln_shop_hours], no booking needed. Book a slot below only if you want a set time.</p>' : '')),
                ln_button('Book a drop-off', '#book', 'ln-btn'),
            ]),
            ln_image(ln_media($s['image']), 'ln-figure ln-reveal ln-tall', 'large'),
        ], ['html_tag' => 'section']),
        ln_section('ln-included', [
            ln_con('ln-split', [
                ln_con('ln-stack', [
                    ln_heading('What is included', 'h2'),
                    ln_text($items, 'ln-checklist'),
                ]),
                ln_con('ln-stack', [
                    ln_heading('Good to know', 'h2'),
                    ln_accordion($s['faq']),
                ]),
            ]),
        ], 'ln-light'),
        ln_section('ln-book-wrap', [
            ln_con('ln-book-sec', [
                ln_con('ln-stack ln-sticky', [
                    ln_heading('Book a drop-off', 'h2'),
                    ln_text('<p>Bring the bike to 412 G Street at the time you choose. Drop-offs run [ln_dropoff_hours].</p><p>Free to move or cancel online up to [ln_change_cutoff] before. <a href="/booking-terms/">Booking terms</a>.</p>'),
                ]),
                ln_short('[ln_booking service="' . $slug . '"]'),
            ]),
        ], 'ln-dark', 'book'),
        ln_section('ln-other', [
            ln_con('ln-head', [
                ln_heading('Other jobs', 'h2'),
                ln_text('<p>Often booked together. Add a second job in the notes when you book and we do both on the same visit.</p>', 'ln-intro'),
            ]),
            $rows(array_slice($others, 0, 3), true),
            ln_button('All services', '/services/', 'ln-more'),
        ], 'ln-light'),
    ];
    ln_save_page($slug, $s['name'], $page, [
        'title' => $s['name'] . ' in Davis, CA · %ln_price% · Loosenut Bike Clinic',
        'description' => $s['short'] . ' ' . $s['time'] . '. Book a drop-off at 412 G Street, Davis online.',
        'keyword' => strtolower($s['name']) . ' Davis',
    ], $hub_id);
}

$small = [
    ['Inner tube fitted, your tube', '$12'], ['Tire fitted', '$15 a wheel'], ['Tubeless sealant top-up', '$15 a wheel'],
    ['Tubeless conversion', '$30 a wheel'], ['Chain fitted', '$15'], ['Gear or brake cable fitted', '$18 each'],
    ['Brake pads fitted', '$15 a wheel'], ['Hydraulic brake bleed', '$30 a brake'], ['Derailleur hanger aligned', '$15'],
    ['Bottom bracket fitted', '$30'], ['Headset fitted', '$35'], ['Spoke replaced', '$20 plus the spoke'],
    ['Bar tape fitted', '$20'], ['Kickstand, rack or fenders fitted', '$20 each'], ['E-bike diagnostic only', '$45'],
    ['Anything else', '$90 an hour, quoted first'],
];
$small_rows = [];
foreach ($small as [$name, $price]) {
    $small_rows[] = ln_con('ln-row ln-row--small', [
        ln_heading($name, 'h3', 'ln-row__name'),
        ln_text('<p>' . $price . '</p>', 'ln-row__price'),
    ]);
}
ln_save_page('pricing', 'Prices', [
    ln_con('ln-page ln-dark', [
        ln_con('ln-head', [
            ln_heading('Prices', 'h1', 'ln-hero__title'),
            ln_text('<p>Labor prices in US dollars. Parts are extra at the shop price, and we call before fitting anything over $20 that you did not book. No tax is added to labor.</p>', 'ln-intro'),
        ]),
        $rows(),
    ], ['html_tag' => 'section']),
    ln_section('ln-small', [
        ln_con('ln-head', [
            ln_heading('Small jobs', 'h2'),
            ln_text('<p>Done while you wait if a stand is free, or added to any booked job.</p>', 'ln-intro'),
        ]),
        ln_con('ln-rows ln-rows--two', $small_rows),
    ], 'ln-light'),
    ln_section('ln-pickup', [
        ln_con('ln-split', [
            ln_con('ln-stack', [
                ln_heading('Pickup and delivery', 'h2'),
                ln_text('<p>Free inside Davis, El Macero and on the UC Davis campus on jobs over $150, otherwise $15. Woodland, Dixon, Winters and West Sacramento are $25 each way.</p><p>The van runs Tuesday and Thursday afternoons.</p>'),
                ln_button('Book a drop-off', '/book/', 'ln-btn'),
            ]),
            ln_image(ln_media('davis-rack'), 'ln-figure ln-reveal ln-tall', 'large', 'A bike rack on a Davis sidewalk.'),
        ]),
    ], 'ln-dark'),
], [
    'title' => 'Bike repair prices in Davis, CA · Loosenut Bike Clinic',
    'description' => 'Labor prices for tune-ups, overhauls, flats, brakes, wheels and e-bikes, plus small jobs from $12 and pickup and delivery around Davis.',
    'keyword' => 'bike repair prices Davis',
]);

ln_save_page('book', 'Book a drop-off', [
    ln_con('ln-page ln-dark', [
        ln_con('ln-book-sec', [
            ln_con('ln-stack ln-sticky', [
                ln_heading('Book a drop-off', 'h1', 'ln-hero__title'),
                ln_text('<p>Choose the job, a day and a half-hour slot. Nothing to pay online: you pay at the counter when you collect the bike.</p><p>412 G Street, Davis. Free to move or cancel online up to [ln_change_cutoff] before. <a href="/booking-terms/">Booking terms</a>.</p>'),
                ln_short('[ln_hours]'),
            ]),
            ln_short('[ln_booking]'),
        ]),
    ], ['html_tag' => 'section']),
], [
    'title' => 'Book a bike repair drop-off in Davis · Loosenut Bike Clinic',
    'description' => 'Book a half-hour drop-off slot for your bike repair at 412 G Street, Davis. Free to book, pay at the counter when you collect.',
    'keyword' => 'book bike repair Davis',
]);

ln_save_page('contact', 'Contact', [
    ln_con('ln-page ln-dark', [
        ln_con('ln-split', [
            ln_con('ln-stack', [
                ln_heading('Ask for a quote', 'h1', 'ln-hero__title'),
                ln_text('<p>Tell us what the bike is doing and we reply with a price, usually the same working day.</p><p><a href="tel:+15305550148">(530) 555-0148</a><br><a href="mailto:shop@loosenut.test">shop@loosenut.test</a><br>412 G Street, Davis, CA 95616</p>'),
                ln_short('[ln_hours]'),
            ]),
            ln_con('ln-tag', [ln_short($form)]),
        ]),
    ], ['html_tag' => 'section']),
    ln_section('ln-areasec', [
        ln_con('ln-split', [
            ln_con('ln-stack', [
                ln_heading('Where the van goes', 'h2'),
                ln_text('<p>We collect and return bikes across Davis and the towns around it on Tuesday and Thursday afternoons.</p>'),
                ln_short('[ln_area_check]'),
            ]),
            ln_image(ln_media('davis-bikes'), 'ln-figure ln-reveal ln-tall', 'large', 'Bike parking at the University of California, Davis.'),
        ]),
    ], 'ln-light', 'area'),
], [
    'title' => 'Contact and quotes · Loosenut Bike Clinic, Davis',
    'description' => 'Ask for a bike repair quote, call (530) 555-0148 or visit 412 G Street, Davis. Pickup and delivery across Davis, Woodland, Dixon, Winters and West Sacramento.',
    'keyword' => 'bike repair quote Davis',
]);

$faq_all = array_merge($faq_short, [
    ['How long will my bike be gone?', 'A tune, brakes, drivetrain or flat: the same day if you drop off in the morning slot. An e-bike service: the next working day. An overhaul: three working days.'],
    ['Can I wait while you work?', 'For a flat fix, yes, it takes about 20 minutes. For anything longer, the coffee on the corner of 3rd and G is better than our bench.'],
    ['Do you sell bikes?', 'No, only parts and accessories that go on the bikes we repair. We are happy to look over a used bike before you buy it, for $25.'],
    ['Do you work on kids\' bikes?', 'Yes, at the same prices, and we fit training wheels and child seats.'],
    ['What brands do you work on?', 'Anything with two wheels and standard parts, from department-store bikes to carbon road bikes. We are honest when a repair costs more than the bike is worth.'],
    ['What happens if I miss my slot?', 'We hold it until 15 minutes past, then give it to the next walk-in. Call and we will move you to a later slot that day if one is free.'],
]);
ln_save_page('faq', 'Questions', [
    ln_con('ln-page ln-dark', [
        ln_con('ln-split', [
            ln_con('ln-stack ln-sticky', [
                ln_heading('Questions', 'h1', 'ln-hero__title'),
                ln_text('<p>Answers to what riders ask at the counter. If yours is not here, <a href="/contact/">send it to the bench</a>.</p>'),
                ln_button('Book a drop-off', '/book/', 'ln-btn'),
            ]),
            ln_accordion($faq_all),
        ]),
    ], ['html_tag' => 'section']),
], [
    'title' => 'Bike repair questions · Loosenut Bike Clinic, Davis',
    'description' => 'How booking, parts, payment, e-bikes and turnaround times work at Loosenut Bike Clinic in Davis, CA.',
    'keyword' => 'bike repair questions',
]);

ln_save_page('credits', 'Picture credits', [
    ln_con('ln-page ln-dark', [
        ln_heading('Picture credits', 'h1', 'ln-hero__title'),
        ln_text('<p>Loosenut Bike Clinic is a fictional business made for a portfolio demo. The photographs and posters on this site are real pictures with open licenses from Wikimedia Commons. None of them shows this business, its people or its work. Thank you to the photographers and archives below.</p>', 'ln-intro ln-plain'),
        ln_short('[ln_credits]', 'ln-plain'),
    ], ['html_tag' => 'section']),
], ['title' => 'Picture credits · Loosenut Bike Clinic', 'description' => 'Credits and licenses for the open-license photographs and posters used on this demo site.']);

ln_save_page('manage-booking', 'Your booking', [
    ln_con('ln-page ln-dark', [
        ln_heading('Your booking', 'h1', 'ln-hero__title'),
        ln_short('[ln_manage_booking]'),
    ], ['html_tag' => 'section']),
], ['title' => 'Your booking · Loosenut Bike Clinic', 'description' => 'Move or cancel a Loosenut drop-off booking.']);
update_post_meta(ln_page_id('manage-booking'), 'rank_math_robots', ['noindex', 'nofollow']);

ln_save_page('booking-terms', 'Booking terms', [
    ln_con('ln-page ln-dark', [
        ln_heading('Booking terms', 'h1', 'ln-hero__title'),
        ln_text('<p>These are sample terms for a demo site.</p><h2>Booking</h2><p>Booking a drop-off slot is free. Move or cancel up to [ln_change_cutoff] before your slot with the Move or cancel link in your confirmation email, or call the shop. If you miss two slots without telling us, we may ask you to pay up front next time.</p><h2>Paying</h2><p>You pay at the counter when you collect the bike, by card, Apple Pay, Google Pay or cash.</p><h2>Extra work</h2><p>We call before doing work or fitting parts over $20 that you did not book. If we cannot reach you, we do only the booked job.</p><h2>Collecting</h2><p>We keep finished bikes for seven days. After that we may charge $5 a day for storage.</p>', 'ln-plain'),
    ], ['html_tag' => 'section']),
], ['title' => 'Booking terms · Loosenut Bike Clinic', 'description' => 'Booking, cancellation, payment and collection terms for drop-off bookings.']);

$privacy_id = (int) get_option('wp_page_for_privacy_policy');
ln_save_page('privacy-policy', 'Privacy', [
    ln_con('ln-page ln-dark', [
        ln_heading('Privacy', 'h1', 'ln-hero__title'),
        ln_text('<p>This is a sample privacy notice for a demo site.</p><h2>What we keep</h2><p>When you book or send a quote request we keep your name, email, phone number, ZIP code and the details of your bike and the job, so we can do the work and contact you about it.</p><h2>Payments</h2><p>You pay at the counter. Card payments go through the card terminal and we never see or store your card number.</p><h2>Cookies</h2><p>The site sets a basket cookie while you book, and a login cookie if you have an account. There are no advertising or tracking cookies.</p><h2>Your data</h2><p>Write to shop@loosenut.test to see, correct or delete what we hold about you.</p>', 'ln-plain'),
    ], ['html_tag' => 'section']),
], ['title' => 'Privacy · Loosenut Bike Clinic', 'description' => 'What Loosenut Bike Clinic keeps when you book or ask for a quote, and how to have it removed.']);
$privacy = get_page_by_path('privacy-policy');
if ($privacy) {
    update_option('wp_page_for_privacy_policy', $privacy->ID);
}

$journal = get_page_by_path('journal');
$journal_id = $journal ? $journal->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Journal', 'post_name' => 'journal']);
update_post_meta($journal_id, 'rank_math_description', 'Bike maintenance notes from a Davis repair bench: goatheads, chain wear and getting ready for a drop-off.');

update_option('show_on_front', 'page');
update_option('page_on_front', $home_id);
update_option('page_for_posts', $journal_id);

if (class_exists('\Elementor\Plugin')) {
    \Elementor\Plugin::$instance->files_manager->clear_cache();
}
WP_CLI::success('Elementor pages saved.');
