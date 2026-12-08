# Loosenut Bike Clinic

**Bike repair in Davis, booked online and fixed the same day.**

[![A walk through the Loosenut site: the hook wall, booking a drop-off slot and the owner admin](docs/demo/loosenut-demo.gif)](docs/demo/loosenut-demo.mp4)

Click the loop to watch the full walkthrough ([MP4, 1 min 57 s, 15 MB](docs/demo/loosenut-demo.mp4)).

Loosenut is a WordPress site for a small bike repair shop. Visitors walk past a workshop wall of jobs and old bicycle posters, pick a repair, choose a half-hour drop-off slot and confirm it, with nothing to pay until they collect the bike. The shop owner edits every page in Elementor, sets prices in WooCommerce, and runs the booking rules (repair stands, opening hours, closed days) from one settings screen. Customers move or cancel their own drop-off from the link in their confirmation email, without calling the shop.

## Features

### UX and motion
- **The hook wall:** a curved CSS 3D wall of repair jobs and 1890s posters that turns as you scroll, with a live caption naming the job and its price. No WebGL and no animation library: one requestAnimationFrame loop that only runs while the wall is on screen.
- **Wall / List switch:** a plain list of the same jobs for anyone who prefers it, remembered between visits. Reduced motion and small landscape screens get the list automatically.
- **Boot reveal:** on the first visit the wall spins into place and the caption writes itself in, once per session.
- **Postcard quote form:** a paper repair tag that unfolds on scroll and sends the request to the shop, with a reply-to set to the customer.
- A branded 404 page, a tire-track trail behind the pointer, and reveals built on IntersectionObserver and CSS scroll-driven animations.

### Booking and payments
- A custom plugin (`plugins/loosenut-booking`) books half-hour drop-off slots on WooCommerce. Each slot has two repair stands; a slot that fills while the page is open is refused at checkout with a clear message, and the form keeps what the customer typed.
- Checkout up to **pay at the counter**, a confirmation page that leads with the drop-off time, and an **Add to my calendar** (.ics) link.
- **Move or cancel from the email:** a signed link opens a self-service page where the customer picks a new time or cancels, up to 24 hours before. The shop gets an email and an order note for every change.
- Branded booking emails ("Your drop-off is booked: ...") with the address, what to bring and the move or cancel link.
- Stripe and PayPal plugins are installed and only need keys (see below).

### Owner admin and Elementor editing
- Every page is built in free Elementor on a Hello Elementor child theme, so the owner edits text and photos in the visual editor.
- **Prices come from WooCommerce:** change a price once and the wall, the price list, the service pages and the SEO titles all follow.
- **Bookings by day** in WooCommerce, with Today, Next 7 days and All views.
- **Booking settings:** repair stands per slot, weekly opening and drop-off hours, closed days and the change cutoff, all without touching code. Opening hours stay in sync with the local SEO data.

### Performance and SEO
- Lighthouse, mobile, home page: Performance 96 (median of 3 runs: 95, 96, 98), Accessibility 100, Best Practices 100, SEO 100, LCP 2.3 s, CLS 0. Desktop: Performance 100 (runs 100, 100, 99), Accessibility 100, Best Practices 100, SEO 100, LCP 0.5 to 0.8 s, CLS 0 (fresh headless Chrome runs on the local Docker site, Lighthouse 13.7.0, 9 December 2026).
- Self-hosted fonts that never swap after first paint, WebP images in 360 and 540 px sizes for the wall, inlined CSS, no Elementor or jQuery scripts for visitors, and page caching with Cache Enabler (live booking pages are never cached).
- Rank Math with a local business (BikeStore) schema, opening hours, specific titles and descriptions per service, and an XML sitemap.

### Security
- Security headers on every response: Content-Security-Policy (frame-ancestors, base-uri, object-src, form-action), X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy and Cross-Origin-Opener-Policy.
- XML-RPC turned off, the REST user list and author scans blocked, a generic login error, Limit Login Attempts Reloaded, file editing turned off in `wp-config`, and no PHP execution in uploads.
- Booking changes are checked with a nonce, the order key and a slot lock, so a tampered link or a double click cannot move someone else's booking or overbook a stand.

## Screenshots

<table>
<tr><td width="50%"><a href="docs/demo/shots/01-hero-1440.webp"><img src="docs/demo/shots/01-hero-1440.webp" alt="Home at 1440 px: the hero above the hook wall"></a><br><sub>Home at 1440 px: the hero above the hook wall</sub></td><td width="50%"><a href="docs/demo/shots/02-hook-wall-1440.webp"><img src="docs/demo/shots/02-hook-wall-1440.webp" alt="The hook wall turning, caption with job and price"></a><br><sub>The hook wall turning, caption with job and price</sub></td></tr>
<tr><td width="50%"><a href="docs/demo/shots/03-list-view-1440.webp"><img src="docs/demo/shots/03-list-view-1440.webp" alt="List view of the same jobs"></a><br><sub>List view of the same jobs</sub></td><td width="50%"><a href="docs/demo/shots/04-service-page-1440.webp"><img src="docs/demo/shots/04-service-page-1440.webp" alt="Service page with the WooCommerce price"></a><br><sub>Service page with the WooCommerce price</sub></td></tr>
<tr><td width="50%"><a href="docs/demo/shots/05-booking-slot-picker-1440.webp"><img src="docs/demo/shots/05-booking-slot-picker-1440.webp" alt="Booking: drop-off day and half-hour slot"></a><br><sub>Booking: drop-off day and half-hour slot</sub></td><td width="50%"><a href="docs/demo/shots/06-checkout-1440.webp"><img src="docs/demo/shots/06-checkout-1440.webp" alt="Checkout with pay at the counter"></a><br><sub>Checkout with pay at the counter</sub></td></tr>
<tr><td width="50%"><a href="docs/demo/shots/07-booking-confirmed-1440.webp"><img src="docs/demo/shots/07-booking-confirmed-1440.webp" alt="Confirmation with Add to my calendar"></a><br><sub>Confirmation with Add to my calendar</sub></td><td width="50%"><a href="docs/demo/shots/08-move-or-cancel-1440.webp"><img src="docs/demo/shots/08-move-or-cancel-1440.webp" alt="Move or cancel page from the email link"></a><br><sub>Move or cancel page from the email link</sub></td></tr>
<tr><td width="50%"><a href="docs/demo/shots/09-quote-postcard-1440.webp"><img src="docs/demo/shots/09-quote-postcard-1440.webp" alt="Postcard quote form"></a><br><sub>Postcard quote form</sub></td><td width="50%"><a href="docs/demo/shots/10-404-1440.webp"><img src="docs/demo/shots/10-404-1440.webp" alt="Branded 404 page"></a><br><sub>Branded 404 page</sub></td></tr>
<tr><td width="50%"><a href="docs/demo/shots/11-phone-390.webp"><img src="docs/demo/shots/11-phone-390.webp" alt="Phone at 390 px: home, wall, list and booking"></a><br><sub>Phone at 390 px: home, wall, list and booking</sub></td><td width="50%"><a href="docs/demo/shots/12-lighthouse.webp"><img src="docs/demo/shots/12-lighthouse.webp" alt="Lighthouse 13.7.0, home page, mobile and desktop"></a><br><sub>Lighthouse 13.7.0, home page, mobile and desktop</sub></td></tr>
<tr><td width="50%"><a href="docs/demo/shots/13-schema-and-seo.webp"><img src="docs/demo/shots/13-schema-and-seo.webp" alt="BikeStore JSON-LD in the Schema.org validator (0 errors, 0 warnings), Rank Math meta and sitemap"></a><br><sub>BikeStore JSON-LD in the Schema.org validator (0 errors, 0 warnings), Rank Math meta and sitemap</sub></td><td width="50%"><a href="docs/demo/shots/14-owner-admin.webp"><img src="docs/demo/shots/14-owner-admin.webp" alt="Owner admin: bookings by day, Booking settings, Elementor editing"></a><br><sub>Owner admin: bookings by day, Booking settings, Elementor editing</sub></td></tr>
<tr><td width="50%"><a href="docs/demo/shots/15-security-headers.webp"><img src="docs/demo/shots/15-security-headers.webp" alt="Security headers and hardening checks"></a><br><sub>Security headers and hardening checks</sub></td><td width="50%"><a href="docs/demo/shots/16-booking-email.webp"><img src="docs/demo/shots/16-booking-email.webp" alt="Branded booking email"></a><br><sub>Branded booking email</sub></td></tr>
</table>

## Stack

WordPress 7.1 on PHP 8.3 and Apache, MariaDB 11, Docker Compose, Mailpit for outgoing mail. Free plugins only: Elementor, WooCommerce, WooCommerce Stripe Gateway, WooCommerce PayPal Payments, Contact Form 7, Rank Math, Limit Login Attempts Reloaded and Cache Enabler. The theme, the booking plugin and the must-use plugins are custom.

## Run it locally

You need Docker, a POSIX shell (Git Bash works on Windows) and Node 22 for the media and screenshot scripts.

```sh
cp .env.example .env     # then set your own passwords
sh scripts/setup.sh      # builds the image, installs WordPress, plugins, content and pages
```

| What | Where |
| --- | --- |
| Site | http://localhost:8095 |
| Admin | http://localhost:8095/wp-admin (user and password from `.env`) |
| Mailpit (every email the site sends) | http://localhost:8096 |
| Bookings | WooCommerce → Bookings and WooCommerce → Booking settings |

`setup.sh` can be run again: every `scripts/setup-*.php` step updates content in place. `node scripts/fetch-media.mjs` downloads the photos again from Wikimedia Commons into `media-src/`, and `node scripts/shots.mjs` saves page screenshots in `docs/shots/`.

### Payments that need keys

Pay at the counter (WooCommerce's cash on delivery, renamed) covers the whole flow today. **Stripe** is installed in test mode with empty keys, so checkout hides it: add a test publishable key, secret key and webhook signing secret in WooCommerce → Settings → Payments → Stripe, and point a webhook at `/?wc-api=wc_stripe`. **PayPal Payments** stays off until a sandbox account is connected. Live keys and HSTS need HTTPS.

## Structure

```
docker/                 PHP 8.3 + Apache image, security headers, caching rules
theme/loosenut/         child theme: header, footer, 404, design tokens, fonts, hook wall script
plugins/loosenut-booking/
  includes/             slots, cart and checkout checks, emails, move or cancel page, admin screens
  assets/               booking form script and styles
mu-plugins/             mail to Mailpit, hardening, performance settings
scripts/                one PHP file per build step, every page built as Elementor data
media-src/              source photos and credits.json
docs/demo/              walkthrough video, GIF and screenshots
docs/review-2026-12-08.md  UX review, fixes and measured results
```

## Photo credits

All photos are open-licence images from Wikimedia Commons, also credited on the site's `/credits/` page and in `media-src/credits.json`:

- [Bike workshop - bicycle repair shop](https://commons.wikimedia.org/wiki/File:Bike_workshop_-_bicycle_repair_shop.jpg) by Alextredz, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0)
- [Bicycle wheel truing stand](https://commons.wikimedia.org/wiki/File:Bicycle_wheel_truing_stand.jpg) by Foxtod, [CC0](http://creativecommons.org/publicdomain/zero/1.0/deed.en)
- [Fixed flat](https://commons.wikimedia.org/wiki/File:Fixed_flat.JPG) by Schumi4ever, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0)
- [Close up seven speed gear](https://commons.wikimedia.org/wiki/File:Close_up_seven_speed_gear.jpg) by NonNerd, [CC0](http://creativecommons.org/publicdomain/zero/1.0/deed.en)
- [LACMTA Bike Share electric bicycle - drive side](https://commons.wikimedia.org/wiki/File:LACMTA_Bike_Share_electric_bicycle_-_drive_side.jpg) by Facewizard, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0)
- [Shimano Ultegra bicycle disc brake (2015) - 02](https://commons.wikimedia.org/wiki/File:Shimano_Ultegra_bicycle_disc_brake_%282015%29_-_02.jpg) by Glory Cycles, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0)
- [Ride a Stearns and be content, bicycle advertising poster, 1896](https://commons.wikimedia.org/wiki/File:Ride_a_Stearns_and_be_content,_bicycle_advertising_poster,_1896.jpg) by Edward Penfield, Public domain
- [Falcon, The Franco-American Bicycle Co. poster](https://commons.wikimedia.org/wiki/File:Falcon._The_Franco-American_bicycle_C%C2%B0_affiche_%28Autre_mod%C3%A8le%29,_Pal.jpg) by Pal, Public domain
- [Outing, special bicycle number. June LCCN2015645780](https://commons.wikimedia.org/wiki/File:Outing,_special_bicycle_number._June_LCCN2015645780.jpg) by Artist Posters, Public domain
- [Bicycles, UC Davis](https://commons.wikimedia.org/wiki/File:Bicycles,_UC_Davis.jpg) by Shea, [CC BY 2.0](https://creativecommons.org/licenses/by/2.0)
- [Davis Bike Rack](https://commons.wikimedia.org/wiki/File:Davis_Bike_Rack.jpg) by TransportObserver, [CC BY 3.0](https://creativecommons.org/licenses/by/3.0)
- [Zweiradmechanikerwerkstatt - Deutsches Museum Verkehrszentrum](https://commons.wikimedia.org/wiki/File:Zweiradmechanikerwerkstatt_-_Deutsches_Museum_Verkehrszentrum.JPG) by Mattes, Public domain
- [Bicycle repair shop - bike parts on work bench](https://commons.wikimedia.org/wiki/File:Bicycle_repair_shop_-_bike_parts_on_work_bench.jpg) by Alextredz, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0)
- [Mostly built wheel on a truing stand](https://commons.wikimedia.org/wiki/File:Mostly_built_wheel_on_a_truing_stand.jpg) by Seth Vidal, [CC BY-SA 2.0](https://creativecommons.org/licenses/by-sa/2.0)

## About this demo

Loosenut Bike Clinic is a fictional business made for a portfolio. The shop, its address, phone number, people (Rosa Ibarra, Dev Okafor), prices and reviews are invented, and the reviews are labelled as samples on the site. Names and emails in the screenshots and the video are made up.
