# Loosenut Bike Clinic

A WordPress demo site for a fictional bike repair shop in Davis, CA. It is built with free Elementor on a Hello Elementor child theme. Customers book a half-hour drop-off slot through WooCommerce and pay a deposit or the full price.

## Run it

You need Docker, Git Bash or another POSIX shell, and Node 22 (Node is only used for the media and screenshot scripts).

```sh
cp .env.example .env        # then set the passwords
sh scripts/setup.sh         # builds the image, installs WordPress, plugins, content and pages
```

| What | Where |
| --- | --- |
| Site | http://localhost:8095 |
| Admin | http://localhost:8095/wp-admin (user and password from `.env`) |
| Mailpit (all outgoing mail) | http://localhost:8096 |
| Bookings list | WooCommerce → Bookings |

`setup.sh` can be run again: every `scripts/setup-*.php` step updates content in place. `node scripts/fetch-media.mjs` downloads the pictures again from Wikimedia Commons into `media-src/`. `node scripts/shots.mjs` saves the screenshots in `docs/shots/`.

## How it is put together

- **docker/**: `wordpress:php8.3-apache` with Apache `headers` and `expires` turned on, plus security headers, caching rules and no PHP in uploads.
- **theme/loosenut/**: the child theme. It holds the header and footer, the design tokens, the self-hosted fonts, and `assets/js/loosenut.js`. That file runs the effects: the hook wall, reveals, the repair tag, the tyre-track trail and the boot sequence, with no animation library. Reveals use IntersectionObserver and CSS transitions, the photo and review drift use CSS scroll-driven animations, and the wall turns in one requestAnimationFrame loop that only runs while it is on screen.
- **plugins/loosenut-booking/**: slot booking on WooCommerce. The shortcode is `[ln_booking service=slug]`. Bookings are stored in the `wp_ln_bookings` table, with two repair stands per 30-minute slot, and are checked again at checkout. A deposit price can replace the full price, and the bookings list is in admin.
- **mu-plugins/**: mail goes to Mailpit over SMTP. Hardening adds CSP frame-ancestors and Permissions-Policy, turns off XML-RPC, blocks user enumeration and shows a generic login error. Performance settings make WebP sub-sizes, remove the emoji script, keep jQuery in the footer, skip shop CSS outside the shop, drop Elementor's frontend scripts for visitors (the theme opens the accordions itself), inline the stylesheets, defer Contact Form 7 and cache the theme's page template list.
- **scripts/**: one PHP file per build step. Every page is built as Elementor data. The kit holds the global colours (ground, ink, wall, hivis, grease, dim) and the fonts.

Plugins (all free): Elementor, WooCommerce, WooCommerce Stripe Gateway, WooCommerce PayPal Payments, Contact Form 7, Rank Math (local SEO with a BikeStore schema), Limit Login Attempts Reloaded and Cache Enabler. File editing is turned off in `wp-config`.

## Payments: what needs keys

Customers can pay at the counter now. This is WooCommerce's cash-on-delivery method, renamed. It covers the whole flow: slot, order, emails and the booking record.

- **Stripe** is installed, turned on and set to test mode with empty keys, so checkout hides it. To use it, add a test publishable key, a test secret key and a webhook signing secret in WooCommerce → Settings → Payments → Stripe. Point a webhook at `/?wc-api=wc_stripe`.
- **PayPal Payments**: the plugin is active, but its gateway stays off until an account is connected. Connect a PayPal sandbox account in WooCommerce → Settings → Payments → PayPal (onboarding signs you in with PayPal), then turn the gateway on.
- Live keys and HSTS need the site served over HTTPS.

## Sample content

The business, its people (Rosa Ibarra, Dev Okafor), address, phone, prices, service area and the four reviews are invented for this demo. The reviews are labelled as samples on the page. The pictures are open-licence images from Wikimedia Commons, credited on `/credits/`.
