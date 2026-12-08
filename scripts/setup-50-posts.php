<?php

require_once __DIR__ . '/lib/elementor.php';

$category = get_term_by('slug', 'from-the-bench', 'category');
$category_id = $category ? (int) $category->term_id : (int) wp_insert_term('From the bench', 'category', ['slug' => 'from-the-bench'])['term_id'];
$uncat = get_term_by('slug', 'uncategorized', 'category');
if ($uncat) {
    wp_update_term($uncat->term_id, 'category', ['name' => 'Notes', 'slug' => 'notes']);
}
wp_delete_post(1, true);
wp_delete_post(2, true);
$sample = get_page_by_path('sample-page');
if ($sample) {
    wp_delete_post($sample->ID, true);
}

$posts = [
    'goatheads-why-davis-tyres-go-flat' => [
        'title' => 'Goatheads: why Davis tires go flat in summer',
        'date' => '2026-06-12 09:10:00',
        'image' => 'fixed-flat',
        'description' => 'Puncture vine thorns cause most summer flats in Davis. How to spot goatheads, which tubes, tires and sealants stop them, and what to check after a ride.',
        'keyword' => 'goathead flat tire Davis',
        'body' => <<<HTML
<p>If you ride in Davis between May and October, you will meet goatheads. They are the seeds of puncture vine, a low weed that grows along dry roadsides, bike path shoulders and the edges of parking lots all over the valley. Each seed has two or three hard spines, sharp enough to go straight through a tire and into the tube.</p>
<p>Most of the flats we fix in summer are goatheads. Here is what helps.</p>
<h2>Find the thorn before you fit a new tube</h2>
<p>A goathead usually stays in the tire after it makes the hole. Fit a new tube without pulling it out and you will have another flat before you get home. Run your fingers slowly around the inside of the tire, and look at the outside in good light. Pull out anything that is stuck in, then check again: there is often more than one.</p>
<h2>Stop the next one</h2>
<ul>
<li><strong>Thorn-resistant tubes.</strong> Thicker rubber at the tread side. Heavier and a little slower, but they shrug off most goatheads. About $10 more than a standard tube.</li>
<li><strong>Sealant.</strong> A liquid inside the tube or tubeless tire that plugs small holes as they happen. It works well against thorns and needs topping up every few months, because it dries out in the heat.</li>
<li><strong>Puncture-resistant tires.</strong> A tire with a protective belt under the tread. The single best change for a commuter who rides the same route every day.</li>
<li><strong>Tire liners.</strong> A plastic strip between tire and tube. Cheap and effective, but they can rub a hole in the tube if they shift, so we fit them carefully or not at all.</li>
</ul>
<h2>After a ride through the dirt</h2>
<p>If you had to ride on a gravel shoulder or across a dry field, stop and look at your tires before you set off again. A goathead that has only just gone in can be flicked out before it reaches the tube. It takes thirty seconds and saves you a walk.</p>
<h2>When to bring it in</h2>
<p>If you get more than two flats a month, something else may be going on: a worn tire, a rim strip that has slipped, or a sharp edge on the rim. Book a flat fix and we will find the cause, not just the hole.</p>
HTML,
    ],
    'chain-wear-ten-second-check' => [
        'title' => 'Chain wear: the ten-second check that saves a cassette',
        'date' => '2026-08-21 08:30:00',
        'image' => 'cassette',
        'description' => 'How to measure bicycle chain wear with a chain checker or a ruler, when to replace the chain, and why changing it early saves money on cassettes and chainrings.',
        'keyword' => 'bicycle chain wear check',
        'body' => <<<HTML
<p>Chains do not really stretch. The pins and rollers wear, and every bit of wear adds a little length. A worn chain sits higher on the teeth of the cassette and chainrings and slowly wears them into a new shape. Change the chain in time and the cassette lasts for two or three chains. Leave it too long and the new chain will skip on the old cassette, so you end up buying both.</p>
<h2>With a chain checker</h2>
<p>A chain checker is a small tool with two hooks. Drop it into the chain: if the hook at the 0.5% mark falls in, the chain is due. On 11 and 12-speed chains we change at 0.5%. On older 8, 9 and 10-speed drivetrains you can go to 0.75%, but not past it.</p>
<h2>With a ruler</h2>
<p>No checker? Use a steel ruler. A new chain measures exactly 12 inches over 24 links, pin to pin, because each link is half an inch. Line up the zero mark with the middle of a pin and look at the pin at the 12-inch mark.</p>
<ul>
<li>Right on the mark: the chain is fine.</li>
<li>About 1/16 inch past it: that is 0.5% wear. Time for a new chain.</li>
<li>About 1/8 inch past: the cassette is probably worn too.</li>
</ul>
<h2>How often</h2>
<p>On a commuter that does a few miles a day, a chain lasts roughly 2,000 to 3,000 miles. Dusty summer roads and wet winters both shorten that. Checking once a month takes ten seconds and costs nothing.</p>
<h2>Keep it clean</h2>
<p>Most chain wear comes from grit mixed into old lube. Wipe the chain with a rag after a dusty ride, and lube it sparingly: a drop on each roller, then wipe the outside dry. In summer we use a dry wax lube, which picks up less of the Davis dust.</p>
<p>If you would rather we look, every safety check and tune includes a chain wear reading on the ticket.</p>
HTML,
    ],
    'drop-off-checklist' => [
        'title' => 'Before you bring your bike in: a drop-off checklist',
        'date' => '2026-10-03 10:00:00',
        'image' => 'workbench',
        'description' => 'What to do before dropping your bike off for a repair: note the symptoms, take off bags and lights, bring e-bike keys and set a budget, so the job is quicker and cheaper.',
        'keyword' => 'bike repair drop-off checklist',
        'body' => <<<HTML
<p>A few minutes before you leave home can make the repair quicker, and sometimes cheaper. This is what we ask every rider who books a drop-off slot.</p>
<h2>Write down what it is doing</h2>
<p>Noises are hard to reproduce in the shop. Note when it happens: in which gear, uphill or on the flat, when you brake, when you stand up on the pedals. "A click every turn of the pedals, only in the big gears" tells us more than "it makes a noise".</p>
<h2>Take off what you will need</h2>
<ul>
<li>Lights, bike computers and phone mounts, unless they are part of the problem.</li>
<li>Panniers, baskets and child seats, unless we are fitting or adjusting them.</li>
<li>Anything valuable in a bag or a saddle pack.</li>
</ul>
<h2>E-bikes: bring the key</h2>
<p>We need the key to the battery lock and the display if it comes off. You do not need to bring the charger. Charge the battery to at least half, so we can test the motor under load.</p>
<h2>Set a budget</h2>
<p>Tell us how much you want to spend before we call. We always ask before fitting parts over $20, but knowing your limit up front means fewer phone calls and a quicker turnaround.</p>
<h2>Arrive on time</h2>
<p>We have two repair stands and book two bikes every half hour, so the slot you picked is held until fifteen minutes past. If you are running late, call and we will move you.</p>
<h2>Pick-up</h2>
<p>We text you when the bike is ready, with the work done and the final price. We keep finished bikes for a week, so there is no rush.</p>
HTML,
    ],
];

foreach ($posts as $slug => $p) {
    $existing = get_page_by_path($slug, OBJECT, 'post');
    $data = [
        'post_type' => 'post',
        'post_status' => 'publish',
        'post_title' => $p['title'],
        'post_name' => $slug,
        'post_content' => $p['body'],
        'post_excerpt' => $p['description'],
        'post_date' => $p['date'],
        'post_category' => [$category_id],
        'comment_status' => 'closed',
    ];
    if ($existing) {
        $data['ID'] = $existing->ID;
    }
    $id = wp_insert_post($data);
    set_post_thumbnail($id, ln_media($p['image']));
    update_post_meta($id, 'rank_math_description', $p['description']);
    update_post_meta($id, 'rank_math_focus_keyword', $p['keyword']);
    WP_CLI::log("post {$slug} #{$id}");
}

WP_CLI::success('Journal posts saved.');
