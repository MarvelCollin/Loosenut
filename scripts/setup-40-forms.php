<?php

$services = require __DIR__ . '/services.php';
$choices = '"Not sure yet"';
foreach ($services as $s) {
    $choices .= ' "' . str_replace('"', '', $s['name']) . '"';
}

$form_body = <<<CF7
<div class="ln-form__pair">
<label>Your name [text* your-name autocomplete:name]</label>
<label>Email [email* your-email autocomplete:email]</label>
</div>
<div class="ln-form__pair">
<label>Phone <span class="ln-form__help">optional, if you would rather we call</span> [tel your-phone autocomplete:tel]</label>
<label>Your bike <span class="ln-form__help">make and model</span> [text* your-bike]</label>
</div>
<div class="ln-form__pair">
<label>What it might need [select your-job {$choices}]</label>
<label>How many bikes [select your-count "1" "2" "3" "4 or more"]</label>
</div>
<label>What is it doing? [textarea* your-message x5 placeholder "The noise, when it happens, what you have already tried."]</label>
[submit "Send it to the bench"]
CF7;

$id = (int) get_option('ln_quote_form_id');
$form = $id ? WPCF7_ContactForm::get_instance($id) : null;
if (!$form) {
    $form = WPCF7_ContactForm::get_template(['title' => 'Quote request']);
}
$form->set_title('Quote request');
$form->set_properties([
    'form' => $form_body,
    'mail' => [
        'active' => true,
        'subject' => 'Quote request: [your-job], [your-count] bike(s), from [your-name]',
        'sender' => 'Loosenut website <shop@loosenut.test>',
        'recipient' => 'shop@loosenut.test',
        'body' => "From: [your-name] <[your-email]>\nPhone: [your-phone]\nBike: [your-bike]\nBikes: [your-count]\nJob: [your-job]\n\n[your-message]\n\n-- \nSent from the quote form on [_site_url]",
        'additional_headers' => 'Reply-To: [your-email]',
        'attachments' => '',
        'use_html' => false,
        'exclude_blank' => false,
    ],
    'mail_2' => [
        'active' => true,
        'subject' => 'We have your note about the [your-bike]',
        'sender' => 'Loosenut Bike Clinic <shop@loosenut.test>',
        'recipient' => '[your-email]',
        'body' => "Hi [your-name],\n\nThanks for writing in about your [your-bike]. Rosa or Dev will read it at the bench and reply with a price, usually the same working day.\n\nWhat you sent:\n[your-message]\n\nIf it is urgent, call (530) 555-0148, Tuesday to Saturday.\n\nLoosenut Bike Clinic\n412 G Street, Davis, CA 95616",
        'additional_headers' => 'Reply-To: shop@loosenut.test',
        'attachments' => '',
        'use_html' => false,
        'exclude_blank' => false,
    ],
    'messages' => array_merge(wpcf7_messages() ? array_map(fn($m) => $m['default'], wpcf7_messages()) : [], [
        'mail_sent_ok' => 'Sent. It is on the bench now, and we reply the same working day.',
        'validation_error' => 'A field needs a second look. It is marked above.',
    ]),
    'additional_settings' => '',
]);
$form->save();
update_option('ln_quote_form_id', $form->id());
WP_CLI::success('Quote form #' . $form->id());
